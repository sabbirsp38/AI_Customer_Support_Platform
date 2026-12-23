<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Support\ApiResponse;
use App\Support\CurrentOrganization;
use App\Support\Permissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DataSettingsController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $organization = $request->attributes->get('organization') ?? CurrentOrganization::resolve($request);
        abort_unless(Permissions::roleHas($organization->roleFor($request->user()), 'settings.manage'), 403);

        return ApiResponse::data([
            'retention_days' => (int) ($organization->getAttribute('retention_days') ?? config('ai.retention_days', 90)),
        ]);
    }

    public function export(Request $request): JsonResponse
    {
        $organization = $request->attributes->get('organization') ?? CurrentOrganization::resolve($request);
        abort_unless(Permissions::roleHas($organization->roleFor($request->user()), 'settings.manage'), 403);

        $conversations = Conversation::query()
            ->where('organization_id', $organization->id)
            ->with('messages')
            ->orderBy('created_at')
            ->limit(500)
            ->get()
            ->map(fn (Conversation $conversation) => [
                'id' => $conversation->id,
                'status' => $conversation->status,
                'messages' => $conversation->messages->map(fn (Message $message) => [
                    'role' => $message->role,
                    'content' => $message->content,
                    'created_at' => $message->created_at?->toIso8601String(),
                ]),
            ]);

        return ApiResponse::data(['conversations' => $conversations]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $organization = $request->attributes->get('organization') ?? CurrentOrganization::resolve($request);
        abort_unless(Permissions::roleHas($organization->roleFor($request->user()), 'settings.manage'), 403);

        Conversation::query()->where('organization_id', $organization->id)->delete();

        return ApiResponse::data(['deleted' => true]);
    }
}
