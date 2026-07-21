<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\SubscriptionPlan;
use App\Models\User;

class SubscriptionPlanPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->hasRole(Role::PlatformAdmin) && $user->hasPermission(Permission::PlatformAccess)) {
            return true;
        }

        return null;
    }

    public function manage(User $user): bool
    {
        return $user->hasRole(Role::PlatformAdmin)
            && $user->hasPermission(Permission::PlatformAccess);
    }

    public function view(User $user, SubscriptionPlan $plan): bool
    {
        return $this->manage($user) || $plan->isSelectable();
    }
}
