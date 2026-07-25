<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\Role;
use App\Enums\StoreMembershipStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Store;
use App\Models\StoreSubscription;
use App\Models\User;

class PaymentPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->hasRole(Role::PlatformAdmin) && $user->hasPermission(Permission::PlatformAccess)) {
            return true;
        }

        return null;
    }

    public function view(User $user, Payment $payment): bool
    {
        return (int) $payment->payer_user_id === (int) $user->id;
    }

    public function viewStorePayment(User $user, Payment $payment): bool
    {
        return $this->isOwner($user, $payment->store)
            || $this->isActiveMember($user, $payment->store);
    }

    public function pay(User $user, Payment $payment): bool
    {
        return (int) $payment->payer_user_id === (int) $user->id;
    }

    public function payOrder(User $user, Order $order): bool
    {
        if (! $user->hasRole(Role::Customer) || ! $user->hasPermission(Permission::CustomerPurchase)) {
            return false;
        }

        return (int) $order->customer_user_id === (int) $user->id;
    }

    public function paySubscription(User $user, StoreSubscription $subscription): bool
    {
        $store = $subscription->store;

        return $store !== null && $this->isOwner($user, $store);
    }

    public function submitEvidence(User $user, Payment $payment): bool
    {
        return (int) $payment->payer_user_id === (int) $user->id;
    }

    public function cancel(User $user, Payment $payment): bool
    {
        return (int) $payment->payer_user_id === (int) $user->id;
    }

    public function applyGatewayResult(User $user, Payment $payment): bool
    {
        return (int) $payment->payer_user_id === (int) $user->id;
    }

    public function review(User $user, Payment $payment): bool
    {
        // Store owners/admins may review card-to-card payments for their own store.
        return $this->viewStorePayment($user, $payment);
    }

    public function reviewAny(User $user, mixed $_ = null): bool
    {
        return false;
    }

    private function isOwner(User $user, ?Store $store): bool
    {
        if ($store === null) {
            return false;
        }

        return $user->hasRole(Role::StoreOwner)
            && (int) $store->owner_user_id === (int) $user->id;
    }

    private function isActiveMember(User $user, ?Store $store): bool
    {
        if ($store === null || ! $user->hasRole(Role::StoreAdmin)) {
            return false;
        }

        return $store->memberships()
            ->where('user_id', $user->id)
            ->where('status', StoreMembershipStatus::Active)
            ->exists();
    }
}
