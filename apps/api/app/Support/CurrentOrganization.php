<?php

namespace App\Support;

use App\Exceptions\ApiException;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\Request;

class CurrentOrganization
{
    public static function resolve(Request $request): Organization
    {
        /** @var User|null $user */
        $user = $request->user();
        if ($user === null) {
            throw ApiException::make('unauthenticated', 'Authentication is required.', 401);
        }

        $identifier = (string) ($request->header('X-Organization') ?: $request->query('organization') ?: $request->input('organization'));

        $query = $user->organizations();
        if ($identifier !== '') {
            $query->where(function ($inner) use ($identifier) {
                $inner->where('organizations.slug', $identifier)->orWhere('organizations.id', $identifier);
            });
        }

        $organization = $query->orderBy('organizations.name')->first();
        if ($organization === null) {
            throw ApiException::notFound();
        }

        $request->attributes->set('organization', $organization);
        $request->attributes->set('organization_role', $organization->pivot->role ?? $organization->roleFor($user));

        return $organization;
    }
}
