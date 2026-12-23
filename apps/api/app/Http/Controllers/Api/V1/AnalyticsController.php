<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Feedback;
use App\Models\Message;
use App\Services\Support\UsageLimiter;
use App\Support\ApiResponse;
use App\Support\CurrentOrganization;
use App\Support\Permissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AnalyticsController extends Controller
{
    public function show(Request $request, UsageLimiter $usage): JsonResponse
    {
        $organization = $request->attributes->get('organization') ?? CurrentOrganization::resolve($request);
        Gate::authorize('view', $organization);
        abort_unless(Permissions::roleHas($organization->roleFor($request->user()), 'analytics.view'), 403);

        $from = $request->date('from')?->startOfDay() ?? now()->subDays(30)->startOfDay();
        $to = $request->date('to')?->endOfDay() ?? now()->endOfDay();

        $conversations = Conversation::query()
            ->where('organization_id', $organization->id)
            ->whereBetween('created_at', [$from, $to]);

        $total = (clone $conversations)->count();
        $resolved = (clone $conversations)->where('status', 'resolved')->count();
        $handoffs = (clone $conversations)->whereNotNull('handoff_reason')->count();

        $messages = Message::query()
            ->whereHas('conversation', fn ($query) => $query->where('organization_id', $organization->id))
            ->whereBetween('created_at', [$from, $to]);

        $aiMessages = (clone $messages)->where('role', 'ai');
        $unanswered = (clone $aiMessages)->where('metadata->escalate', true)->count();
        $inputTokens = (int) (clone $aiMessages)->sum('input_tokens');
        $outputTokens = (int) (clone $aiMessages)->sum('output_tokens');

        $feedback = Feedback::query()
            ->whereHas('message.conversation', fn ($query) => $query->where('organization_id', $organization->id))
            ->whereBetween('created_at', [$from, $to]);

        $up = (clone $feedback)->where('rating', 1)->count();
        $down = (clone $feedback)->where('rating', -1)->count();

        $unansweredQuestions = Message::query()
            ->where('role', 'visitor')
            ->whereHas('conversation', function ($query) use ($organization, $from, $to) {
                $query->where('organization_id', $organization->id)
                    ->whereBetween('created_at', [$from, $to])
                    ->whereNotNull('handoff_reason');
            })
            ->latest()
            ->limit(20)
            ->pluck('content');

        return ApiResponse::data([
            'from' => $from->toIso8601String(),
            'to' => $to->toIso8601String(),
            'volume' => $total,
            'resolution_rate' => $total > 0 ? round($resolved / $total, 4) : 0,
            'handoff_rate' => $total > 0 ? round($handoffs / $total, 4) : 0,
            'feedback' => ['up' => $up, 'down' => $down],
            'unanswered_questions' => $unansweredQuestions,
            'unanswered_count' => $unanswered,
            'tokens' => [
                'input' => $inputTokens,
                'output' => $outputTokens,
                'cost' => round(($inputTokens * (float) config('ai.input_token_cost')) + ($outputTokens * (float) config('ai.output_token_cost')), 6),
            ],
            'usage' => $usage->snapshot($organization),
        ]);
    }
}
