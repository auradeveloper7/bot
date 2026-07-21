<?php

namespace App\Identity;

use App\Enums\Permission;
use App\Enums\Role;

/**
 * Static V1 role → permission map. Single place for Identity foundations.
 */
final class RolePermissionMap
{
    /**
     * @return list<Permission>
     */
    public static function permissionsFor(Role $role): array
    {
        return match ($role) {
            Role::PlatformAdmin => [
                Permission::PlatformAccess,
                Permission::PlatformManageUsers,
                Permission::PlatformManageRules,
            ],
            Role::StoreOwner => [
                Permission::StoreOwn,
                Permission::StoreAdminister,
            ],
            Role::StoreAdmin => [
                Permission::StoreAdminister,
            ],
            Role::Customer => [
                Permission::CustomerPurchase,
            ],
        };
    }

    public static function roleHas(Role $role, Permission $permission): bool
    {
        return in_array($permission, self::permissionsFor($role), true);
    }
}
