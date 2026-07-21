<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\CustomerReward;
use App\Models\User;

class CustomerRewardPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->hasRole(Role::PlatformAdmin) && $user->hasPermission(Permission::PlatformAccess)) {
            return true;
        }

        return null;
    }

    /** Customer may view only their own store-scoped reward. */
    public function view(User $user, CustomerReward $reward): bool
    {
        return (int) $reward->user_id === (int) $user->id;
    }
}
