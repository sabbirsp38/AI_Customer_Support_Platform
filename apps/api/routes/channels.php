<?php

use App\Models\Conversation;
use App\Models\Organization;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('organization.{organizationId}.inbox', function ($user, string $organizationId) {
    $organization = Organization::query()->find($organizationId);

    return $organization !== null && $organization->roleFor($user) !== null;
});

Broadcast::channel('conversation.{conversationId}', function ($user, string $conversationId) {
    $conversation = Conversation::query()->find($conversationId);

    return $conversation !== null && $conversation->organization?->roleFor($user) !== null;
});
