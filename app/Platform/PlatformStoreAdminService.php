<?php

namespace App\Platform;

use App\Enums\EntitlementType;
use App\Enums\StoreStatus;
use App\Entitlements\StoreEntitlementService;
use App\Models\Feature;
use App\Models\Store;
use App\Models\StoreEntitlement;
use App\Models\StoreSubscription;
use App\Models\StoreTrial;
use App\Models\User;
use App\Billing\StoreSubscriptionService;
use App\Billing\StoreTrialService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Platform store management: list/status/trial reset/gift/activate subscription via trusted services.
 */
final class PlatformStoreAdminService
{
    public function __construct(
        private readonly StoreEntitlementService $entitlements,
        private readonly StoreTrialService $trials,
        private readonly StoreSubscriptionService $subscriptions,
    ) {}

    /**
     * @return Collection<int, Store>
     */
    public function listStores(User $actor): Collection
    {
        PlatformAdminGate::assert($actor);

        return Store::query()
            ->with('owner')
            ->orderByDesc('id')
            ->get();
    }

    public function findStore(User $actor, int $storeId): Store
    {
        PlatformAdminGate::assert($actor);

        $store = Store::query()->with('owner')->find($storeId);
        if ($store === null) {
            throw ValidationException::withMessages([
                'store' => 'Store not found.',
            ]);
        }

        return $store;
    }

    public function setStatus(User $actor, Store $store, StoreStatus $status): Store
    {
        PlatformAdminGate::assert($actor);

        return DB::transaction(function () use ($store, $status): Store {
            $locked = Store::query()->whereKey($store->id)->lockForUpdate()->firstOrFail();
            $locked->status = $status;
            $locked->save();

            return $locked->refresh()->load('owner');
        });
    }

    public function resetTrialEligibility(User $actor, Store $store): void
    {
        PlatformAdminGate::assert($actor);
        $this->trials->resetEligibility($actor, $store);
    }

    /**
     * Gift a feature entitlement (unlimited unless endsAt provided). Uses StoreEntitlementService only.
     */
    public function giftFeatureEntitlement(
        User $actor,
        Store $store,
        Feature $feature,
        ?\Illuminate\Support\Carbon $endsAt = null,
    ): StoreEntitlement {
        PlatformAdminGate::assert($actor);

        return $this->entitlements->grant(
            actor: $actor,
            store: $store,
            entitlementKey: $feature->key,
            type: EntitlementType::Gifted,
            feature: $feature,
            startsAt: now(),
            endsAt: $endsAt,
            source: 'platform_gift',
            meta: ['gifted_by_user_id' => $actor->id],
        );
    }

    public function activatePendingSubscription(User $actor, StoreSubscription $subscription): StoreSubscription
    {
        PlatformAdminGate::assert($actor);

        return $this->subscriptions->activate(
            $actor,
            $subscription,
            StoreSubscriptionService::SOURCE_PLATFORM_ADMIN,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function storeDetailPayload(User $actor, Store $store): array
    {
        PlatformAdminGate::assert($actor);

        $subscriptions = StoreSubscription::query()
            ->with('plan')
            ->where('store_id', $store->id)
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map->toPayload()
            ->values()
            ->all();

        $trials = StoreTrial::query()
            ->with('plan')
            ->where('store_id', $store->id)
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map->toPayload()
            ->values()
            ->all();

        $entitlements = StoreEntitlement::query()
            ->with('feature')
            ->where('store_id', $store->id)
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map->toPayload()
            ->values()
            ->all();

        return [
            'store' => [
                'id' => $store->id,
                'name' => $store->name,
                'slug' => $store->slug,
                'status' => $store->status?->value,
                'owner' => $store->owner ? [
                    'id' => $store->owner->id,
                    'name' => $store->owner->name,
                    'email' => $store->owner->email,
                ] : null,
            ],
            'subscriptions' => $subscriptions,
            'trials' => $trials,
            'entitlements' => $entitlements,
            'statuses' => array_map(fn (StoreStatus $s) => $s->value, StoreStatus::cases()),
        ];
    }
}
