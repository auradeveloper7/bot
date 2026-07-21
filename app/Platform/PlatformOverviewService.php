<?php

namespace App\Platform;

use App\Enums\Role;
use App\Enums\StoreStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\TrialStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreSubscription;
use App\Models\StoreTrial;
use App\Models\User;

/**
 * Platform overview counters. Read-only aggregation — no capability mutations.
 */
final class PlatformOverviewService
{
    /**
     * @return array{
     *   total_stores: int,
     *   active_stores: int,
     *   suspended_stores: int,
     *   active_subscriptions: int,
     *   active_trials: int,
     *   total_products: int,
     *   total_orders: int,
     *   total_customers: int
     * }
     */
    public function counts(User $actor): array
    {
        PlatformAdminGate::assert($actor);

        return [
            'total_stores' => Store::query()->count(),
            'active_stores' => Store::query()->where('status', StoreStatus::Active)->count(),
            'suspended_stores' => Store::query()->where('status', StoreStatus::Suspended)->count(),
            'active_subscriptions' => StoreSubscription::query()
                ->where('status', SubscriptionStatus::Active)
                ->count(),
            'active_trials' => StoreTrial::query()
                ->where('status', TrialStatus::Active)
                ->where('ends_at', '>', now())
                ->count(),
            'total_products' => Product::query()->count(),
            'total_orders' => Order::query()->count(),
            'total_customers' => User::query()->where('role', Role::Customer)->count(),
        ];
    }
}
