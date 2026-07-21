<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\Role;
use App\Enums\StoreMembershipStatus;
use App\Enums\StoreStatus;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;

class OrderPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->hasRole(Role::PlatformAdmin) && $user->hasPermission(Permission::PlatformAccess)) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user, Store $store): bool
    {
        return $this->canAccessStore($user, $store);
    }

    public function view(User $user, Order $order): bool
    {
        if ($this->canAccessStore($user, $order->store)) {
            return true;
        }

        return $user->hasRole(Role::Customer)
            && (int) $order->customer_user_id === (int) $user->id;
    }

    public function checkout(User $user, Store $store): bool
    {
        if (! $user->hasRole(Role::Customer) || ! $user->hasPermission(Permission::CustomerPurchase)) {
            return false;
        }

        return in_array($store->status, [StoreStatus::Active, StoreStatus::Suspended], true);
    }

    public function updateStatus(User $user, Order $order): bool
    {
        return $this->isOwner($user, $order->store);
    }

    private function canAccessStore(User $user, ?Store $store): bool
    {
        if ($store === null) {
            return false;
        }

        return $this->isOwner($user, $store) || $this->isActiveMember($user, $store);
    }

    private function isOwner(User $user, Store $store): bool
    {
        return $user->hasRole(Role::StoreOwner)
            && (int) $store->owner_user_id === (int) $user->id;
    }

    private function isActiveMember(User $user, Store $store): bool
    {
        if (! $user->hasRole(Role::StoreAdmin)) {
            return false;
        }

        return $store->memberships()
            ->where('user_id', $user->id)
            ->where('status', StoreMembershipStatus::Active)
            ->exists();
    }
}
