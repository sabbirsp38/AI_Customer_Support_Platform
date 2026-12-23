<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Bots\StoreBotRequest;
use App\Http\Requests\Bots\UpdateBotRequest;
use App\Http\Resources\BotResource;
use App\Models\Bot;
use App\Models\Organization;
use App\Services\Audit\AuditLogger;
use App\Services\Support\UsageLimiter;
use App\Support\ApiResponse;
use App\Support\CurrentOrganization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BotController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $organization = $this->organization($request);
        Gate::authorize('viewAny', [Bot::class, $organization]);

        $bots = Bot::query()
            ->where('organization_id', $organization->id)
            ->withCount('sources')
            ->orderBy('name')
            ->orderBy('id')
            ->cursorPaginate(ApiResponse::perPage());

        return ApiResponse::paginated($bots, BotResource::class);
    }

    public function store(StoreBotRequest $request, UsageLimiter $usage, AuditLogger $audit): JsonResponse
    {
        $organization = $this->organization($request);
        Gate::authorize('create', [Bot::class, $organization]);
        $usage->ensureCanCreateBot($organization);

        $settings = array_merge(Bot::defaultSettings(), array_filter([
            'tone' => $request->validated('tone'),
            'language' => $request->validated('language'),
            'welcome_message' => $request->validated('welcome_message'),
            'instructions' => $request->validated('instructions'),
        ], fn ($value) => $value !== null));

        $bot = Bot::query()->create([
            'organization_id' => $organization->id,
            'name' => $request->validated('name'),
            'settings' => $settings,
            'allowed_domains' => $request->validated('allowed_domains') ?: ['localhost', '127.0.0.1'],
            'embedding_model' => config('ai.embedding_model'),
            'embedding_dim' => config('ai.embedding_dim'),
            'created_by' => $request->user()?->id,
        ]);

        $audit->record('bot.created', $bot, $organization->id, ['name' => $bot->name]);

        return ApiResponse::data(new BotResource($bot), [], 201);
    }

    public function show(Request $request, string $bot): JsonResponse
    {
        $model = $this->bot($request, $bot);
        Gate::authorize('view', $model);

        return ApiResponse::data(new BotResource($model->loadCount('sources')));
    }

    public function update(UpdateBotRequest $request, string $bot, AuditLogger $audit): JsonResponse
    {
        $model = $this->bot($request, $bot);
        Gate::authorize('update', $model);

        $settings = $model->settings ?? Bot::defaultSettings();
        foreach (['tone', 'language', 'welcome_message', 'instructions', 'color', 'logo_url', 'position'] as $key) {
            if ($request->exists($key)) {
                $settings[$key] = $request->validated($key);
            }
        }

        $model->fill([
            'name' => $request->validated('name', $model->name),
            'settings' => $settings,
            'allowed_domains' => $request->validated('allowed_domains', $model->allowed_domains),
        ])->save();

        $audit->record('bot.updated', $model, $model->organization_id, ['fields' => array_keys($request->validated())]);

        return ApiResponse::data(new BotResource($model));
    }

    public function destroy(Request $request, string $bot, AuditLogger $audit): JsonResponse
    {
        $model = $this->bot($request, $bot);
        Gate::authorize('delete', $model);
        $model->delete();
        $audit->record('bot.deleted', null, $model->organization_id, ['bot_id' => $model->id, 'name' => $model->name]);

        return ApiResponse::data(['deleted' => true]);
    }

    private function organization(Request $request): Organization
    {
        return $request->attributes->get('organization') ?? CurrentOrganization::resolve($request);
    }

    private function bot(Request $request, string $id): Bot
    {
        $organization = $this->organization($request);
        $bot = Bot::query()->where('organization_id', $organization->id)->where('id', $id)->first();
        if ($bot === null) {
            $bot = Bot::query()->where('id', $id)->first();
            if ($bot === null || $bot->organization?->roleFor($request->user()) === null) {
                throw ApiException::notFound();
            }
            if ($request->attributes->get('organization') && $bot->organization_id !== $organization->id) {
                throw ApiException::notFound();
            }
            $request->attributes->set('organization', $bot->organization);
        }

        return $bot;
    }
}
