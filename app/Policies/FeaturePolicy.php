<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Feature;
use App\Models\User;

class FeaturePolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->hasRole(Role::PlatformAdmin) && $user->hasPermission(Permission::PlatformAccess)) {
            return true;
        }

        return null;
    }

    public function managePlatformFeatures(User $user): bool
    {
        return $user->hasRole(Role::PlatformAdmin)
            && $user->hasPermission(Permission::PlatformAccess);
    }

    public function view(User $user, Feature $feature): bool
    {
        return $feature->isCatalogVisible()
            || $this->managePlatformFeatures($user);
    }
}
