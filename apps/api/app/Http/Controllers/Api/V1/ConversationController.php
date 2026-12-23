<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\ConversationUpdated;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\ConversationResource;
use App\Models\Conversation;
use App\Models\Organization;
use App\Support\ApiResponse;
use App\Support\CurrentOrganization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ConversationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $organization = $this->organization($request);
        Gate::authorize('viewAny', [Conversation::class, $organization]);

        $request->validate([
            'status' => ['nullable', Rule::in(Conversation::STATUSES)],
            'bot_id' => ['nullable', 'string'],
        ]);

        $query = Conversation::query()
            ->where('organization_id', $organization->id)
            ->with('assignee:id,name');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($botId = $request->query('bot_id')) {
            $query->where('bot_id', $botId);
        }

        $paginator = $query->orderByDesc('last_message_at')->orderByDesc('id')->cursorPaginate(ApiResponse::perPage());

        return ApiResponse::paginated($paginator, ConversationResource::class);
    }

    public function show(Request $request, string $conversation): JsonResponse
    {
        $model = $this->conversation($request, $conversation);
        Gate::authorize('view', $model);

        return ApiResponse::data(new ConversationResource($model->load(['messages.citations', 'notes', 'assignee:id,name'])));
    }

    public function update(Request $request, string $conversation): JsonResponse
    {
        $model = $this->conversation($request, $conversation);
        Gate::authorize('assign', $model);

        $validated = $request->validate([
            'status' => ['sometimes', Rule::in(Conversation::STATUSES)],
            'assigned_to' => ['sometimes', 'nullable', 'string'],
            'takeover' => ['sometimes', 'boolean'],
        ]);

        if (($validated['takeover'] ?? false) === true) {
            $validated['assigned_to'] = $request->user()->id;
            $validated['status'] = 'pending';
            $model->handoff_reason = $model->handoff_reason ?: 'agent_takeover';
            $model->messages()->create([
                'role' => 'system',
                'content' => $request->user()->name.' took over the conversation. The AI will stop replying.',
            ]);
        }

        $model->fill(collect($validated)->only(['status', 'assigned_to'])->all())->save();
        event(new ConversationUpdated($model->fresh()));

        return ApiResponse::data(new ConversationResource($model->fresh(['assignee:id,name'])));
    }

    public function reply(Request $request, string $conversation): JsonResponse
    {
        $model = $this->conversation($request, $conversation);
        Gate::authorize('reply', $model);

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:8000'],
        ]);

        if ($model->assigned_to === null) {
            $model->update([
                'assigned_to' => $request->user()->id,
                'handoff_reason' => $model->handoff_reason ?: 'agent_reply',
                'status' => 'pending',
            ]);
        }

        $message = $model->messages()->create([
            'role' => 'agent',
            'content' => $validated['content'],
        ]);
        $model->update(['last_message_at' => now()]);
        event(new ConversationUpdated($model->fresh()));

        return ApiResponse::data([
            'id' => $message->id,
            'role' => $message->role,
            'content' => $message->content,
            'created_at' => $message->created_at?->toIso8601String(),
        ], [], 201);
    }

    public function note(Request $request, string $conversation): JsonResponse
    {
        $model = $this->conversation($request, $conversation);
        Gate::authorize('reply', $model);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:4000'],
        ]);

        $note = $model->notes()->create([
            'user_id' => $request->user()->id,
            'body' => $validated['body'],
        ]);

        return ApiResponse::data([
            'id' => $note->id,
            'body' => $note->body,
            'created_at' => $note->created_at?->toIso8601String(),
        ], [], 201);
    }

    private function organization(Request $request): Organization
    {
        return $request->attributes->get('organization') ?? CurrentOrganization::resolve($request);
    }

    private function conversation(Request $request, string $id): Conversation
    {
        $organization = $this->organization($request);
        $conversation = Conversation::query()
            ->where('organization_id', $organization->id)
            ->where('id', $id)
            ->first();

        if ($conversation === null) {
            throw ApiException::notFound();
        }

        return $conversation;
    }
}
