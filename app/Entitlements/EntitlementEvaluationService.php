<?php

namespace App\Entitlements;

use App\Enums\EntitlementStatus;
use App\Models\Store;
use App\Models\StoreEntitlement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Read-side entitlement evaluation. Lazy-expires time windows. Never trusts client store_id alone.
 */
final class EntitlementEvaluationService
{
    public function isActive(Store $store, string $entitlementKey, ?Carbon $at = null): bool
    {
        return $this->resolveActive($store, $entitlementKey, $at) !== null;
    }

    public function resolveActive(Store $store, string $entitlementKey, ?Carbon $at = null): ?StoreEntitlement
    {
        $at ??= now();
        $this->syncExpiredForStore($store, $at);

        return StoreEntitlement::query()
            ->where('store_id', $store->id)
            ->where('entitlement_key', $entitlementKey)
            ->where('status', EntitlementStatus::Active)
            ->where('starts_at', '<=', $at)
            ->where(function ($q) use ($at): void {
                $q->whereNull('ends_at')->orWhere('ends_at', '>', $at);
            })
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Active entitlement keys for a store (effectively active).
     *
     * @return list<string>
     */
    public function activeKeys(Store $store, ?Carbon $at = null): array
    {
        return $this->listEffectivelyActive($store, $at)
            ->pluck('entitlement_key')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, StoreEntitlement>
     */
    public function listEffectivelyActive(Store $store, ?Carbon $at = null): Collection
    {
        $at ??= now();
        $this->syncExpiredForStore($store, $at);

        return StoreEntitlement::query()
            ->with('feature')
            ->where('store_id', $store->id)
            ->where('status', EntitlementStatus::Active)
            ->where('starts_at', '<=', $at)
            ->where(function ($q) use ($at): void {
                $q->whereNull('ends_at')->orWhere('ends_at', '>', $at);
            })
            ->orderByDesc('starts_at')
            ->get();
    }

    public function countEffectivelyActive(Store $store, ?Carbon $at = null): int
    {
        return $this->listEffectivelyActive($store, $at)->count();
    }

    /**
     * Persist expired status for due active entitlements (Never invent parallel clocks).
     */
    public function syncExpiredForStore(Store $store, ?Carbon $at = null): int
    {
        $at ??= now();

        return DB::transaction(function () use ($store, $at): int {
            $due = StoreEntitlement::query()
                ->where('store_id', $store->id)
                ->where('status', EntitlementStatus::Active)
                ->whereNotNull('ends_at')
                ->where('ends_at', '<=', $at)
                ->lockForUpdate()
                ->get();

            foreach ($due as $row) {
                $row->status = EntitlementStatus::Expired;
                $row->save();

                if ($row->feature_id !== null) {
                    DB::table('store_features')
                        ->where('store_id', $store->id)
                        ->where('feature_id', $row->feature_id)
                        ->update(['is_active' => false, 'updated_at' => now()]);
                }
            }

            return $due->count();
        });
    }

    /**
     * Expire due active entitlements across stores that have any past ends_at.
     * Reuses syncExpiredForStore only — no alternate expire logic.
     */
    public function syncAllExpired(?Carbon $at = null): int
    {
        $at ??= now();

        $storeIds = StoreEntitlement::query()
            ->where('status', EntitlementStatus::Active)
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', $at)
            ->distinct()
            ->pluck('store_id');

        $count = 0;
        foreach ($storeIds as $storeId) {
            $store = Store::query()->find($storeId);
            if ($store === null) {
                continue;
            }
            $count += $this->syncExpiredForStore($store, $at);
        }

        return $count;
    }
}
