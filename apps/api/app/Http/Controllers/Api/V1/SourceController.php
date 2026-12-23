<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\SourceResource;
use App\Jobs\IngestSourceJob;
use App\Models\Bot;
use App\Models\Source;
use App\Services\Ingestion\DocumentParser;
use App\Services\Ingestion\IngestionService;
use App\Services\Ingestion\SsrfGuard;
use App\Services\Support\UsageLimiter;
use App\Support\ApiResponse;
use App\Support\CurrentOrganization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SourceController extends Controller
{
    public function index(Request $request, string $bot): JsonResponse
    {
        $model = $this->bot($request, $bot);
        Gate::authorize('manageKnowledge', $model);

        $sources = Source::query()
            ->where('organization_id', $model->organization_id)
            ->where('bot_id', $model->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->cursorPaginate(ApiResponse::perPage());

        return ApiResponse::paginated($sources, SourceResource::class);
    }

    public function store(Request $request, string $bot, DocumentParser $parser, SsrfGuard $ssrf, UsageLimiter $usage): JsonResponse
    {
        $model = $this->bot($request, $bot);
        Gate::authorize('manageKnowledge', $model);

        $validated = $request->validate([
            'type' => ['required', Rule::in(Source::TYPES)],
            'name' => ['nullable', 'string', 'max:180'],
            'url' => ['nullable', 'url', 'max:2000'],
            'question' => ['nullable', 'string', 'max:500'],
            'answer' => ['nullable', 'string', 'max:8000'],
            'file' => ['nullable', 'file', 'max:20480'],
        ]);

        $source = match ($validated['type']) {
            'upload' => $this->storeUpload($request, $model, $parser, $usage),
            'faq' => $this->storeFaq($model, $validated),
            default => $this->storeUrl($model, $validated, $ssrf),
        };

        IngestSourceJob::dispatch($source->id);

        return ApiResponse::data(new SourceResource($source->fresh()), [], 201);
    }

    public function resync(Request $request, string $bot, string $source): JsonResponse
    {
        $model = $this->bot($request, $bot);
        Gate::authorize('manageKnowledge', $model);
        $record = $this->source($model, $source);
        $record->update(['status' => 'queued', 'error' => null, 'content_hash' => null]);
        IngestSourceJob::dispatch($record->id);

        return ApiResponse::data(new SourceResource($record->fresh()));
    }

    public function destroy(Request $request, string $bot, string $source, IngestionService $ingestion): JsonResponse
    {
        $model = $this->bot($request, $bot);
        Gate::authorize('manageKnowledge', $model);
        $record = $this->source($model, $source);
        $ingestion->deleteSource($record);

        return ApiResponse::data(['deleted' => true]);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function storeFaq(Bot $bot, array $validated): Source
    {
        if (blank($validated['question'] ?? null) || blank($validated['answer'] ?? null)) {
            throw ApiException::make('validation_failed', 'FAQ question and answer are required.', 422);
        }

        return Source::query()->create([
            'organization_id' => $bot->organization_id,
            'bot_id' => $bot->id,
            'type' => 'faq',
            'name' => ($validated['name'] ?? null) ?: $validated['question'],
            'status' => 'queued',
            'metadata' => [
                'question' => $validated['question'],
                'answer' => $validated['answer'],
            ],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function storeUrl(Bot $bot, array $validated, SsrfGuard $ssrf): Source
    {
        $url = (string) ($validated['url'] ?? '');
        $ssrf->assertSafeUrl($url);

        return Source::query()->create([
            'organization_id' => $bot->organization_id,
            'bot_id' => $bot->id,
            'type' => $validated['type'],
            'name' => ($validated['name'] ?? null) ?: $url,
            'uri' => $url,
            'status' => 'queued',
        ]);
    }

    private function storeUpload(Request $request, Bot $bot, DocumentParser $parser, UsageLimiter $usage): Source
    {
        $file = $request->file('file');
        if ($file === null) {
            throw ApiException::make('validation_failed', 'A file is required.', 422, ['file' => ['A file is required.']]);
        }

        $detected = $parser->detect($file->getRealPath(), $file->getClientOriginalName());
        if ($bot->organization === null) {
            throw ApiException::notFound();
        }
        $usage->ensureStorage($bot->organization, (int) $file->getSize());

        $path = 'sources/'.$bot->organization_id.'/'.$bot->id.'/'.Str::ulid().'.'.$detected['type'];
        Storage::disk(config('filesystems.default'))->put($path, file_get_contents($file->getRealPath()));
        $usage->addStorage($bot->organization, (int) $file->getSize());

        return Source::query()->create([
            'organization_id' => $bot->organization_id,
            'bot_id' => $bot->id,
            'type' => 'upload',
            'name' => $request->input('name') ?: $file->getClientOriginalName(),
            'uri' => $path,
            'status' => 'queued',
            'byte_size' => $file->getSize(),
            'metadata' => ['detected_type' => $detected['type'], 'mime' => $detected['mime']],
        ]);
    }

    private function bot(Request $request, string $id): Bot
    {
        $organization = $request->attributes->get('organization') ?? CurrentOrganization::resolve($request);
        $bot = Bot::query()->where('organization_id', $organization->id)->where('id', $id)->first();
        if ($bot === null) {
            throw ApiException::notFound();
        }

        return $bot;
    }

    private function source(Bot $bot, string $id): Source
    {
        $source = Source::query()
            ->where('organization_id', $bot->organization_id)
            ->where('bot_id', $bot->id)
            ->where('id', $id)
            ->first();

        if ($source === null) {
            throw ApiException::notFound();
        }

        return $source;
    }
}
