<?php

namespace App\Policies;

use App\Models\Bot;
use App\Models\Organization;
use App\Models\User;
use App\Support\Permissions;

class BotPolicy
{
    public function viewAny(User $user, Organization $organization): bool
    {
        return Permissions::roleHas($organization->roleFor($user), 'bots.view')
            || Permissions::roleHas($organization->roleFor($user), 'bots.manage');
    }

    public function view(User $user, Bot $bot): bool
    {
        return $bot->organization !== null && $this->viewAny($user, $bot->organization);
    }

    public function create(User $user, Organization $organization): bool
    {
        return Permissions::roleHas($organization->roleFor($user), 'bots.manage');
    }

    public function update(User $user, Bot $bot): bool
    {
        return $bot->organization !== null && Permissions::roleHas($bot->organization->roleFor($user), 'bots.manage');
    }

    public function delete(User $user, Bot $bot): bool
    {
        return $this->update($user, $bot);
    }

    public function manageKnowledge(User $user, Bot $bot): bool
    {
        return $bot->organization !== null && Permissions::roleHas($bot->organization->roleFor($user), 'knowledge.manage');
    }
}
