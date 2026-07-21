<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\Role;
use App\Enums\StoreStatus;
use App\Models\Cart;
use App\Models\Store;
use App\Models\User;

class CartPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->hasRole(Role::PlatformAdmin) && $user->hasPermission(Permission::PlatformAccess)) {
            return true;
        }

        return null;
    }

    /** Customer may shop an active or suspended store; checkout block enforced in services via M16. */
    public function shop(User $user, Store $store): bool
    {
        if (! $user->hasRole(Role::Customer) || ! $user->hasPermission(Permission::CustomerPurchase)) {
            return false;
        }

        return in_array($store->status, [StoreStatus::Active, StoreStatus::Suspended], true);
    }

    public function view(User $user, Cart $cart): bool
    {
        return $user->hasRole(Role::Customer)
            && (int) $cart->customer_user_id === (int) $user->id
            && $this->shop($user, $cart->store);
    }

    public function update(User $user, Cart $cart): bool
    {
        return $this->view($user, $cart);
    }
}
