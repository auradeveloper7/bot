<?php

namespace App\Enums;

/**
 * V1 reusable permissions (M01). Keep minimal; expand only with V1 modules.
 */
enum Permission: string
{
    case PlatformAccess = 'platform.access';
    case PlatformManageUsers = 'platform.manage_users';
    case PlatformManageRules = 'platform.manage_rules';

    /** Eligibility to own a shop (V1: at most one). */
    case StoreOwn = 'store.own';

    /** Operate a shop (owner or store_admin). Shop binding comes from Tenancy. */
    case StoreAdminister = 'store.administer';

    /** Customer shopping identity (Mini App / checkout later). */
    case CustomerPurchase = 'customer.purchase';
}
