<?php

namespace App\Enums;

/**
 * V1 identity roles (M01).
 */
enum Role: string
{
    case PlatformAdmin = 'platform_admin';
    case StoreOwner = 'store_owner';
    case StoreAdmin = 'store_admin';
    case Customer = 'customer';

    /**
     * Roles that will be scoped to a shop once Tenancy (M02) exists.
     */
    public function requiresShopScope(): bool
    {
        return match ($this) {
            self::StoreOwner, self::StoreAdmin => true,
            default => false,
        };
    }
}
