<?php

namespace App\Identity;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Single gate for Platform Admin console access (Identity foundation).
 */
final class PlatformAdminGate
{
    public static function assert(User $actor): void
    {
        if (! self::allows($actor)) {
            throw new AuthorizationException('This action is unauthorized.');
        }
    }

    public static function allows(User $actor): bool
    {
        return $actor->hasRole(Role::PlatformAdmin)
            && $actor->hasPermission(Permission::PlatformAccess);
    }
}
