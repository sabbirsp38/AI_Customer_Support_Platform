<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\Bot;
use App\Services\Chat\RagChatService;
use App\Support\ApiResponse;
use App\Support\CurrentOrganization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PlaygroundController extends Controller
{
    public function store(Request $request, string $bot, RagChatService $rag): JsonResponse
    {
        $organization = $request->attributes->get('organization') ?? CurrentOrganization::resolve($request);
        $model = Bot::query()->where('organization_id', $organization->id)->where('id', $bot)->first();
        if ($model === null) {
            throw ApiException::notFound();
        }
        Gate::authorize('update', $model);

        $validated = $request->validate([
            'question' => ['required', 'string', 'max:4000'],
        ]);

        $result = $rag->answer($model, $validated['question']);

        return ApiResponse::data([
            'answer' => $result['answer'],
            'citations' => $result['citations'],
            'sources' => $result['sources'],
            'confidence' => $result['confidence'],
            'escalate' => $result['escalate'],
            'rewritten_query' => $result['rewritten_query'],
            'model' => $result['model'],
            'latency_ms' => $result['latency_ms'],
        ]);
    }
}
