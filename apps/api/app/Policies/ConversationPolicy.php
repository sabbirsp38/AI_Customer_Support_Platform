<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\Organization;
use App\Models\User;
use App\Support\Permissions;

class ConversationPolicy
{
    public function viewAny(User $user, Organization $organization): bool
    {
        return Permissions::roleHas($organization->roleFor($user), 'conversations.view');
    }

    public function view(User $user, Conversation $conversation): bool
    {
        return $conversation->organization !== null && $this->viewAny($user, $conversation->organization);
    }

    public function reply(User $user, Conversation $conversation): bool
    {
        return $conversation->organization !== null
            && Permissions::roleHas($conversation->organization->roleFor($user), 'conversations.reply');
    }

    public function assign(User $user, Conversation $conversation): bool
    {
        return $conversation->organization !== null
            && Permissions::roleHas($conversation->organization->roleFor($user), 'conversations.assign');
    }
}
