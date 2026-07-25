<?php

namespace App\Platform;

use App\Enums\FeatureStatus;
use App\Enums\Role;
use App\Enums\StoreStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\TemplateStatus;
use App\Enums\TrialStatus;
use App\Models\Feature;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreSubscription;
use App\Models\StoreTrial;
use App\Models\Template;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Platform overview counters and recent stores. Read-only aggregation — no capability mutations.
 */
final class PlatformOverviewService
{
    public const RECENT_STORES_LIMIT = 8;

    /**
     * @return array{
     *   total_stores: int,
     *   active_stores: int,
     *   suspended_stores: int,
     *   active_subscriptions: int,
     *   active_trials: int,
     *   total_products: int,
     *   total_orders: int,
     *   total_customers: int,
     *   active_templates: int,
     *   active_features: int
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
            'active_templates' => Template::query()
                ->where('status', TemplateStatus::Published)
                ->count(),
            'active_features' => Feature::query()
                ->where('status', '!=', FeatureStatus::Disabled)
                ->count(),
        ];
    }

    /**
     * Newest stores for the platform dashboard (real DB rows only).
     *
     * @return list<array{
     *   id: int,
     *   name: string,
     *   slug: string,
     *   status: string|null,
     *   owner_name: string|null,
     *   owner_email: string|null,
     *   created_at: string|null
     * }>
     */
    public function recentStores(User $actor, int $limit = self::RECENT_STORES_LIMIT): array
    {
        PlatformAdminGate::assert($actor);

        /** @var Collection<int, Store> $stores */
        $stores = Store::query()
            ->with('owner:id,name,email')
            ->orderByDesc('id')
            ->limit(max(1, min($limit, 20)))
            ->get();

        return $stores
            ->map(static fn (Store $store): array => [
                'id' => $store->id,
                'name' => $store->name,
                'slug' => $store->slug,
                'status' => $store->status?->value,
                'owner_name' => $store->owner?->name,
                'owner_email' => $store->owner?->email,
                'created_at' => $store->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();
    }
}
