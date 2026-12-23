<?php

namespace App\Http\Controllers\Widget;

use App\Events\ConversationUpdated;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\Bot;
use App\Models\Citation;
use App\Models\Conversation;
use App\Models\Feedback;
use App\Models\Message;
use App\Notifications\AppNotification;
use App\Services\Chat\RagChatService;
use App\Services\Support\UsageLimiter;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WidgetController extends Controller
{
    public function config(Request $request, string $publicKey): JsonResponse
    {
        $bot = $this->bot($publicKey);
        $this->assertDomain($request, $bot);

        return ApiResponse::data([
            'name' => $bot->name,
            'public_key' => $bot->public_key,
            'welcome_message' => $bot->setting('welcome_message'),
            'color' => $bot->setting('color', '#2563eb'),
            'logo_url' => $bot->setting('logo_url'),
            'position' => $bot->setting('position', 'right'),
            'language' => $bot->setting('language', 'en'),
            'disclosure' => 'You are chatting with an AI assistant. A human can take over if needed.',
        ]);
    }

    public function start(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'public_key' => ['required', 'string'],
            'visitor_id' => ['nullable', 'string', 'max:64'],
            'parent_origin' => ['nullable', 'string', 'max:255'],
        ]);

        $bot = $this->bot($validated['public_key']);
        $this->assertDomain($request, $bot, $validated['parent_origin'] ?? null);

        $token = Str::random(48);
        $conversation = Conversation::query()->create([
            'organization_id' => $bot->organization_id,
            'bot_id' => $bot->id,
            'visitor_id' => ($validated['visitor_id'] ?? null) ?: (string) Str::ulid(),
            'visitor_token_hash' => hash('sha256', $token),
            'status' => 'open',
            'parent_origin' => $validated['parent_origin'] ?? $request->headers->get('Origin'),
            'last_message_at' => now(),
        ]);

        $conversation->messages()->create([
            'role' => 'system',
            'content' => (string) $bot->setting('welcome_message'),
        ]);

        return ApiResponse::data([
            'conversation_id' => $conversation->id,
            'visitor_id' => $conversation->visitor_id,
            'token' => $token,
            'expires_in' => 60 * 60 * 12,
        ], [], 201);
    }

    public function history(Request $request, string $conversation): JsonResponse
    {
        $model = $this->conversation($request, $conversation);
        $after = $request->query('after');

        $messages = $model->messages()
            ->with('citations')
            ->when($after, fn ($query) => $query->where('id', '>', $after))
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->map(fn (Message $message) => $this->serializeMessage($message));

        return ApiResponse::data([
            'conversation_id' => $model->id,
            'status' => $model->status,
            'handoff_reason' => $model->handoff_reason,
            'messages' => $messages,
        ]);
    }

    public function message(Request $request, string $conversation, RagChatService $rag, UsageLimiter $usage): StreamedResponse|JsonResponse
    {
        $model = $this->conversation($request, $conversation);
        $validated = $request->validate([
            'content' => ['required', 'string', 'max:4000'],
            'client_message_id' => ['nullable', 'string', 'max:64'],
        ]);

        if ($model->organization === null) {
            throw ApiException::notFound();
        }
        $usage->ensureCanMessage($model->organization);

        $existing = null;
        if (! empty($validated['client_message_id'])) {
            $existing = $model->messages()
                ->where('role', 'visitor')
                ->where('metadata->client_message_id', $validated['client_message_id'])
                ->first();
        }

        if ($existing === null) {
            $existing = $model->messages()->create([
                'role' => 'visitor',
                'content' => $validated['content'],
                'metadata' => ['client_message_id' => $validated['client_message_id'] ?? null],
            ]);
        }

        $model->update(['last_message_at' => now()]);

        if ($model->assigned_to || $model->handoff_reason) {
            event(new ConversationUpdated($model->fresh()));

            return ApiResponse::data([
                'visitor_message' => $this->serializeMessage($existing),
                'ai_stopped' => true,
            ]);
        }

        return response()->stream(function () use ($model, $existing, $validated, $rag) {
            $this->sse('visitor', $this->serializeMessage($existing));

            $assistant = $model->messages()
                ->where('role', 'ai')
                ->where('created_at', '>=', $existing->created_at)
                ->latest()
                ->first();

            if ($assistant !== null && $requestClient = data_get($existing->metadata, 'client_message_id')) {
                $this->sse('done', $this->serializeMessage($assistant->load('citations')));
                $this->sse('end', ['ok' => true]);

                return;
            }

            $buffer = '';
            if ($model->bot === null) {
                $this->sse('error', ['message' => 'Bot not found']);
                $this->sse('end', ['ok' => false]);

                return;
            }

            $result = $rag->answer($model->bot, $validated['content'], $model, function (string $delta) use (&$buffer) {
                $buffer .= $delta;
                $this->sse('token', ['delta' => $delta]);
            });

            $message = $rag->persistAiMessage($model, $result);
            $this->sse('done', $this->serializeMessage($message));

            if ($result['escalate']) {
                $model->increment('failure_count');
                if ($model->failure_count >= 2) {
                    $model->update(['handoff_reason' => 'repeated_failure', 'status' => 'pending']);
                    $system = $model->messages()->create([
                        'role' => 'system',
                        'content' => 'A human agent has been requested because the assistant could not answer confidently.',
                    ]);
                    $this->sse('handoff', $this->serializeMessage($system));
                    $this->notifyTeam($model, 'Repeated assistant failure');
                }
            } else {
                $model->update(['failure_count' => 0]);
            }

            event(new ConversationUpdated($model->fresh()));
            $this->sse('end', ['ok' => true]);
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-transform',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    public function handoff(Request $request, string $conversation): JsonResponse
    {
        $model = $this->conversation($request, $conversation);
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:255'],
            'consent' => ['sometimes', 'boolean'],
        ]);

        if (! empty($validated['email']) && ! ($validated['consent'] ?? false)) {
            throw ApiException::make('consent_required', 'Email consent is required for offline handoff.', 422);
        }

        $model->update([
            'handoff_reason' => $validated['reason'] ?? 'visitor_request',
            'status' => 'pending',
            'visitor_email' => $validated['email'] ?? $model->visitor_email,
            'email_consent' => (bool) ($validated['consent'] ?? $model->email_consent),
        ]);

        $system = $model->messages()->create([
            'role' => 'system',
            'content' => 'A human agent has been requested.',
        ]);

        $this->notifyTeam($model, 'Visitor requested a human agent');
        event(new ConversationUpdated($model->fresh()));

        return ApiResponse::data([
            'handoff' => true,
            'message' => $this->serializeMessage($system),
        ]);
    }

    public function feedback(Request $request, string $message): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'rating' => ['required', 'in:1,-1,up,down'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        $record = Message::query()->with('conversation')->find($message);
        if ($record === null || $record->conversation === null) {
            throw ApiException::notFound();
        }
        if (! hash_equals((string) $record->conversation->visitor_token_hash, hash('sha256', $validated['token']))) {
            throw ApiException::notFound();
        }

        $rating = in_array($validated['rating'], [1, '1', 'up'], true) ? 1 : -1;
        $feedback = Feedback::query()->updateOrCreate(
            ['message_id' => $record->id],
            ['rating' => $rating, 'comment' => $validated['comment'] ?? null],
        );

        return ApiResponse::data(['id' => $feedback->id, 'rating' => $feedback->rating]);
    }

    private function bot(string $publicKey): Bot
    {
        $bot = Bot::query()->where('public_key', $publicKey)->first();
        if ($bot === null) {
            throw ApiException::notFound();
        }

        return $bot;
    }

    private function conversation(Request $request, string $id): Conversation
    {
        $token = (string) ($request->bearerToken() ?: $request->header('X-Visitor-Token') ?: $request->input('token') ?: $request->query('token'));
        $conversation = Conversation::query()->with(['bot', 'organization'])->find($id);
        if ($conversation === null || $token === '' || ! hash_equals((string) $conversation->visitor_token_hash, hash('sha256', $token))) {
            throw ApiException::notFound();
        }

        if ($conversation->bot === null) {
            throw ApiException::notFound();
        }

        $this->assertDomain($request, $conversation->bot, $conversation->parent_origin);

        return $conversation;
    }

    private function assertDomain(Request $request, Bot $bot, ?string $parentOrigin = null): void
    {
        $origin = $parentOrigin ?: $request->headers->get('X-Parent-Origin') ?: $request->headers->get('Origin') ?: $request->headers->get('Referer');
        if (! $origin) {
            return;
        }

        $host = strtolower((string) parse_url($origin, PHP_URL_HOST) ?: $origin);
        $allowed = array_map('strtolower', $bot->allowed_domains ?? []);
        $frontend = strtolower((string) parse_url((string) config('app.frontend_url'), PHP_URL_HOST));

        if (in_array($host, ['localhost', '127.0.0.1', $frontend], true)) {
            return;
        }

        foreach ($allowed as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return;
            }
        }

        throw ApiException::make('domain_not_allowed', 'This domain is not allowed to use the widget.', 403);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeMessage(Message $message): array
    {
        return [
            'id' => $message->id,
            'role' => $message->role,
            'content' => $message->content,
            'confidence' => $message->confidence,
            'created_at' => $message->created_at?->toIso8601String(),
            'citations' => $message->relationLoaded('citations')
                ? $message->citations->map(fn (Citation $citation) => [
                    'chunk_id' => $citation->chunk_id,
                    'rank' => $citation->rank,
                    'score' => $citation->score,
                ])->values()
                : [],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function sse(string $event, array $payload): void
    {
        echo 'event: '.$event."\n";
        echo 'data: '.json_encode($payload)."\n\n";
        if (function_exists('ob_flush')) {
            @ob_flush();
        }
        flush();
    }

    private function notifyTeam(Conversation $conversation, string $title): void
    {
        $organization = $conversation->organization;
        if ($organization === null) {
            return;
        }
        foreach ($organization->members as $member) {
            $member->notify(new AppNotification(
                category: 'inbox',
                title: $title,
                message: 'A conversation needs attention in '.$organization->name.'.',
                url: rtrim((string) config('app.frontend_url'), '/').'/'.$organization->slug.'/inbox/'.$conversation->id,
                organizationId: $organization->id,
            ));
        }
    }
}
