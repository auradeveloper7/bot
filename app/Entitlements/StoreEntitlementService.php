<?php

namespace App\Entitlements;

use App\Enums\EntitlementStatus;
use App\Enums\EntitlementType;
use App\Enums\FeatureStatus;
use App\Models\Feature;
use App\Models\Store;
use App\Models\StoreEntitlement;
use App\Models\StoreFeature;
use App\Models\User;
use App\Rules\BusinessRuleEngine;
use App\Rules\EvaluationContext;
use App\Tenancy\CurrentStoreResolver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Trusted store entitlement writer. Entitlements are SSoT for store capabilities. No payments.
 */
final class StoreEntitlementService
{
    public function __construct(
        private readonly CurrentStoreResolver $stores,
        private readonly BusinessRuleEngine $rules,
        private readonly EntitlementEvaluationService $evaluator,
    ) {}

    public function resolveCurrentStore(User $actor): Store
    {
        $store = $this->stores->resolve($actor);

        if ($store === null || ! Gate::forUser($actor)->allows('viewEntitlements', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $store;
    }

    /**
     * @return Collection<int, StoreEntitlement>
     */
    public function listActiveForActor(User $actor): Collection
    {
        $store = $this->resolveCurrentStore($actor);
        $this->evaluator->syncExpiredForStore($store);

        return StoreEntitlement::query()
            ->with('feature')
            ->where('store_id', $store->id)
            ->where('status', EntitlementStatus::Active)
            ->where('starts_at', '<=', now())
            ->where(function ($q): void {
                $q->whereNull('ends_at')->orWhere('ends_at', '>', now());
            })
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->get();
    }

    public function findForActor(User $actor, int $entitlementId): StoreEntitlement
    {
        $store = $this->resolveCurrentStore($actor);
        $this->evaluator->syncExpiredForStore($store);

        $entitlement = StoreEntitlement::query()
            ->with('feature')
            ->where('store_id', $store->id)
            ->whereKey($entitlementId)
            ->first();

        if ($entitlement === null || ! Gate::forUser($actor)->allows('view', $entitlement)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $entitlement;
    }

    /**
     * Grant or refresh a feature-backed entitlement (used by FeatureAssignmentService).
     *
     * @param  array<string, mixed>  $options
     */
    public function grantForFeature(
        User $actor,
        Store $store,
        Feature $feature,
        ?EntitlementType $type = null,
        ?Carbon $startsAt = null,
        ?Carbon $endsAt = null,
        string $source = 'feature_activation',
        array $options = [],
    ): StoreEntitlement {
        if (! Gate::forUser($actor)->allows('manageEntitlements', $store)
            && ! Gate::forUser($actor)->allows('activateFeature', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $resolvedType = $type ?? $this->typeFromFeatureStatus($feature->status);
        $ruleKey = isset($options['rule_key']) && is_string($options['rule_key'])
            ? $options['rule_key']
            : null;

        return $this->grant(
            actor: $actor,
            store: $store,
            entitlementKey: $feature->key,
            type: $resolvedType,
            feature: $feature,
            ruleKey: $ruleKey,
            startsAt: $startsAt,
            endsAt: $endsAt,
            source: $source,
            meta: isset($options['meta']) && is_array($options['meta']) ? $options['meta'] : null,
        );
    }

    /**
     * @param  array<string, mixed>|null  $meta
     */
    public function grant(
        User $actor,
        Store $store,
        string $entitlementKey,
        EntitlementType $type,
        ?Feature $feature = null,
        ?string $ruleKey = null,
        ?Carbon $startsAt = null,
        ?Carbon $endsAt = null,
        string $source = 'manual',
        ?array $meta = null,
    ): StoreEntitlement {
        if (! Gate::forUser($actor)->allows('manageEntitlements', $store)
            && ! Gate::forUser($actor)->allows('activateFeature', $store)
            && ! Gate::forUser($actor)->allows('selectSubscription', $store)
            && ! Gate::forUser($actor)->allows('startTrial', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $entitlementKey = trim($entitlementKey);
        if ($entitlementKey === '') {
            throw ValidationException::withMessages([
                'entitlement_key' => 'Entitlement key is required.',
            ]);
        }

        if ($feature !== null && (string) $feature->key !== $entitlementKey) {
            throw ValidationException::withMessages([
                'feature' => 'Feature key must match entitlement key.',
            ]);
        }

        if ($ruleKey !== null && $ruleKey !== '') {
            $this->assertRuleKeyKnown($ruleKey);
        }

        $startsAt ??= now();
        if ($endsAt !== null && $endsAt->lte($startsAt)) {
            throw ValidationException::withMessages([
                'ends_at' => 'Entitlement end must be after start, or null for unlimited.',
            ]);
        }

        return DB::transaction(function () use (
            $actor,
            $store,
            $entitlementKey,
            $type,
            $feature,
            $ruleKey,
            $startsAt,
            $endsAt,
            $source,
            $meta,
        ): StoreEntitlement {
            Store::query()->whereKey($store->id)->lockForUpdate()->firstOrFail();
            $this->evaluator->syncExpiredForStore($store);

            $active = StoreEntitlement::query()
                ->where('store_id', $store->id)
                ->where('entitlement_key', $entitlementKey)
                ->where('status', EntitlementStatus::Active)
                ->lockForUpdate()
                ->first();

            if ($active !== null) {
                $existingType = $active->type ?? EntitlementType::Free;

                if ($this->shouldPreserveExistingEntitlement($active, $type, $existingType)) {
                    return $active->refresh()->load('feature');
                }

                if ($active->isEffectivelyActive()) {
                    // Refresh window / metadata on existing active entitlement (no duplicate).
                    $active->type = $type;
                    $active->feature_id = $feature?->id ?? $active->feature_id;
                    $active->rule_key = $ruleKey ?? $active->rule_key;
                    $active->starts_at = $startsAt;
                    $active->ends_at = $endsAt;
                    $active->source = $source;
                    $active->granted_by_user_id = $actor->id;
                    if ($meta !== null) {
                        $active->meta = $meta;
                    }
                    $active->save();

                    $this->syncStoreFeatureProjection($store, $feature, $actor, true);

                    return $active->refresh()->load('feature');
                }

                $active->status = EntitlementStatus::Expired;
                $active->save();
            }

            $this->assertWithinActiveLimit($store);

            $row = StoreEntitlement::query()->create([
                'store_id' => $store->id,
                'feature_id' => $feature?->id,
                'entitlement_key' => $entitlementKey,
                'rule_key' => $ruleKey !== '' ? $ruleKey : null,
                'type' => $type,
                'status' => EntitlementStatus::Active,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'source' => $source,
                'granted_by_user_id' => $actor->id,
                'meta' => $meta,
            ]);

            $this->syncStoreFeatureProjection($store, $feature, $actor, true);

            return $row->load('feature');
        });
    }

    public function transition(
        User $actor,
        StoreEntitlement $entitlement,
        EntitlementStatus $to,
    ): StoreEntitlement {
        $store = $this->resolveAccessibleStore($actor, (int) $entitlement->store_id);

        if (! Gate::forUser($actor)->allows('manageEntitlements', $store)
            && ! Gate::forUser($actor)->allows('activateFeature', $store)
            && ! Gate::forUser($actor)->allows('selectSubscription', $store)
            && ! Gate::forUser($actor)->allows('startTrial', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        if ((int) $entitlement->store_id !== (int) $store->id) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $from = $entitlement->status;
        if ($from === null || ! $from->canTransitionTo($to)) {
            throw ValidationException::withMessages([
                'status' => "Cannot transition entitlement from {$from?->value} to {$to->value}.",
            ]);
        }

        $entitlement->status = $to;
        $entitlement->save();

        if ($entitlement->feature_id !== null) {
            $feature = Feature::query()->find($entitlement->feature_id);
            $active = $to === EntitlementStatus::Active && $entitlement->isEffectivelyActive();
            $this->syncStoreFeatureProjection($store, $feature, $actor, $active);
        }

        return $entitlement->refresh()->load('feature');
    }

    public function cancelForFeature(User $actor, Store $store, Feature $feature): ?StoreEntitlement
    {
        if (! Gate::forUser($actor)->allows('manageEntitlements', $store)
            && ! Gate::forUser($actor)->allows('activateFeature', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return DB::transaction(function () use ($actor, $store, $feature): ?StoreEntitlement {
            $entitlement = StoreEntitlement::query()
                ->where('store_id', $store->id)
                ->where('entitlement_key', $feature->key)
                ->where('status', EntitlementStatus::Active)
                ->lockForUpdate()
                ->first();

            if ($entitlement === null) {
                $this->syncStoreFeatureProjection($store, $feature, $actor, false);

                return null;
            }

            $updated = $this->transition($actor, $entitlement, EntitlementStatus::Cancelled);
            $this->syncStoreFeatureProjection($store, $feature, $actor, false);

            return $updated;
        });
    }

    /**
     * Grant plan/trial feature + rule entitlements. Does not write StoreFeature except via grant().
     *
     * @param  list<string>  $featureKeys
     * @param  list<string>  $ruleKeys
     * @param  array<string, mixed>  $meta
     * @return list<StoreEntitlement>
     */
    public function grantBillingBundle(
        User $actor,
        Store $store,
        array $featureKeys,
        array $ruleKeys,
        EntitlementType $type,
        string $source,
        ?Carbon $startsAt = null,
        ?Carbon $endsAt = null,
        array $meta = [],
    ): array {
        if (! Gate::forUser($actor)->allows('manageEntitlements', $store)
            && ! Gate::forUser($actor)->allows('selectSubscription', $store)
            && ! Gate::forUser($actor)->allows('startTrial', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $granted = [];
        $startsAt ??= now();

        foreach ($featureKeys as $key) {
            $feature = Feature::query()->where('key', $key)->first();
            if ($feature === null) {
                throw ValidationException::withMessages([
                    'configuration' => "Unknown feature key [{$key}].",
                ]);
            }

            $granted[] = $this->grant(
                actor: $actor,
                store: $store,
                entitlementKey: $feature->key,
                type: $type,
                feature: $feature,
                startsAt: $startsAt,
                endsAt: $endsAt,
                source: $source,
                meta: $meta,
            );
        }

        foreach ($ruleKeys as $ruleKey) {
            $granted[] = $this->grant(
                actor: $actor,
                store: $store,
                entitlementKey: $ruleKey,
                type: $type,
                feature: null,
                ruleKey: $ruleKey,
                startsAt: $startsAt,
                endsAt: $endsAt,
                source: $source,
                meta: $meta,
            );
        }

        return $granted;
    }

    /**
     * Transition entitlements linked by meta key (subscription_id / trial_id).
     *
     * @return int Number transitioned
     */
    public function transitionLinkedByMeta(
        User $actor,
        Store $store,
        string $metaKey,
        int $metaValue,
        EntitlementStatus $to,
    ): int {
        if (! Gate::forUser($actor)->allows('manageEntitlements', $store)
            && ! Gate::forUser($actor)->allows('selectSubscription', $store)
            && ! Gate::forUser($actor)->allows('startTrial', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $rows = StoreEntitlement::query()
            ->where('store_id', $store->id)
            ->whereIn('status', [
                EntitlementStatus::Active->value,
                EntitlementStatus::Suspended->value,
            ])
            ->get()
            ->filter(function (StoreEntitlement $row) use ($metaKey, $metaValue): bool {
                $meta = is_array($row->meta) ? $row->meta : [];

                return isset($meta[$metaKey]) && (int) $meta[$metaKey] === $metaValue;
            });

        $count = 0;
        foreach ($rows as $row) {
            if ($row->status === $to) {
                continue;
            }
            if ($row->status !== null && $row->status->canTransitionTo($to)) {
                $this->transition($actor, $row, $to);
                $count++;
            }
        }

        return $count;
    }

    private function resolveAccessibleStore(User $actor, int $storeId): Store
    {
        $resolved = $this->stores->resolve($actor, $storeId);
        if ($resolved !== null) {
            return $resolved;
        }

        // Platform admin path via Gate on store view.
        $store = Store::query()->find($storeId);
        if ($store === null || ! Gate::forUser($actor)->allows('view', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $store;
    }

    private function assertWithinActiveLimit(Store $store): void
    {
        $activeCount = $this->evaluator->countEffectivelyActive($store);
        $decision = $this->rules->evaluate(
            'mkt.max_active_entitlements',
            new EvaluationContext(storeId: $store->id, proposedUsage: $activeCount + 1),
        );

        if ($decision->denied()) {
            throw ValidationException::withMessages([
                'feature' => 'Maximum active features reached for this store.',
                'entitlement' => 'Maximum active entitlements reached for this store.',
            ]);
        }
    }

    private function assertRuleKeyKnown(string $ruleKey): void
    {
        try {
            $this->rules->effectiveValue($ruleKey, new EvaluationContext);
        } catch (\RuntimeException) {
            throw ValidationException::withMessages([
                'rule_key' => 'Unknown business rule key.',
            ]);
        }
    }

    private function shouldPreserveExistingEntitlement(
        StoreEntitlement $existing,
        EntitlementType $incomingType,
        EntitlementType $existingType,
    ): bool {
        if (! in_array($existing->status, [EntitlementStatus::Active, EntitlementStatus::Suspended], true)) {
            return false;
        }

        return $this->entitlementTypeTier($incomingType) < $this->entitlementTypeTier($existingType);
    }

    private function entitlementTypeTier(EntitlementType $type): int
    {
        return match ($type) {
            EntitlementType::Lifetime,
            EntitlementType::Paid,
            EntitlementType::Subscription,
            EntitlementType::Gifted => 2,
            EntitlementType::Trial,
            EntitlementType::Promotional,
            EntitlementType::Free => 1,
        };
    }

    private function typeFromFeatureStatus(FeatureStatus $status): EntitlementType
    {
        return match ($status) {
            FeatureStatus::Free => EntitlementType::Free,
            FeatureStatus::Paid => EntitlementType::Paid,
            FeatureStatus::Subscription => EntitlementType::Subscription,
            FeatureStatus::Lifetime => EntitlementType::Lifetime,
            FeatureStatus::Gifted => EntitlementType::Gifted,
            FeatureStatus::Disabled => throw ValidationException::withMessages([
                'feature' => 'Disabled features cannot grant entitlements.',
            ]),
        };
    }

    private function syncStoreFeatureProjection(
        Store $store,
        ?Feature $feature,
        User $actor,
        bool $active,
    ): void {
        if ($feature === null) {
            return;
        }

        $existing = StoreFeature::query()
            ->where('store_id', $store->id)
            ->where('feature_id', $feature->id)
            ->lockForUpdate()
            ->first();

        if ($existing !== null) {
            $existing->is_active = $active;
            $existing->source_status = $feature->status->value;
            $existing->assigned_by_user_id = $actor->id;
            if ($active) {
                $existing->activated_at = now();
            }
            $existing->save();

            return;
        }

        if (! $active) {
            return;
        }

        StoreFeature::query()->create([
            'store_id' => $store->id,
            'feature_id' => $feature->id,
            'assigned_by_user_id' => $actor->id,
            'source_status' => $feature->status->value,
            'is_active' => true,
            'configuration_override' => null,
            'activated_at' => now(),
        ]);
    }
}
