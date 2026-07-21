<?php

namespace App\Identity;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;

/**
 * V1 hard tenancy boundary from Identity side (Business Rules: tenancy.shops_per_seller = 1).
 * Shop persistence belongs to Tenancy (M02); callers pass the current shop count.
 */
final class SellerStoreConstraint
{
    public const MAX_SHOPS_PER_SELLER = 1;

    public static function isEligibleOwner(User $user): bool
    {
        return $user->hasRole(Role::StoreOwner)
            && $user->hasPermission(Permission::StoreOwn);
    }

    public static function canCreateShop(User $user, int $existingShopCount): bool
    {
        return self::isEligibleOwner($user)
            && $existingShopCount < self::MAX_SHOPS_PER_SELLER;
    }
}
