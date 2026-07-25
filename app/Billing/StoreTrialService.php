<?php

namespace App\Billing;

use App\Entitlements\StoreEntitlementService;
use App\Enums\EntitlementStatus;
use App\Enums\EntitlementType;
use App\Enums\PlanStatus;
use App\Enums\Role;
use App\Enums\SubscriptionStatus;
use App\Enums\TrialStatus;
use App\Models\Feature;
use App\Models\Store;
use App\Models\StoreEntitlement;
use App\Models\StoreSubscription;
use App\Models\StoreTrial;
use App\Models\StoreTrialEligibility;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\NotificationDispatcher;
use App\Rules\BusinessRuleEngine;
use App\Rules\EvaluationContext;
use App\Telegram\TelegramOperationalEventPublisher;
use App\Tenancy\CurrentStoreResolver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Store trial lifecycle. Grants trial entitlements. No payment.
 */
final class StoreTrialService
{
    public function __construct(
        private readonly CurrentStoreResolver $stores,
        private readonly BusinessRuleEngine $rules,
        private readonly StoreEntitlementService $entitlements,
        private readonly NotificationDispatcher $notifications,
        private readonly TelegramOperationalEventPublisher $telegramEvents,
    ) {}

    public function resolveCurrentStore(User $actor): Store
    {
        $store = $this->stores->resolve($actor);

        if ($store === null || ! Gate::forUser($actor)->allows('viewTrial', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $store;
    }

    public function currentForActor(User $actor): ?StoreTrial
    {
        $store = $this->resolveCurrentStore($actor);
        $this->syncExpiredForStore($store);

        return StoreTrial::query()
            ->with('plan')
            ->where('store_id', $store->id)
            ->where('status', TrialStatus::Active)
            ->orderByDesc('id')
            ->first();
    }

    public function start(User $actor, ?SubscriptionPlan $plan = null): StoreTrial
    {
        $store = $this->resolveCurrentStore($actor);
        if (! Gate::forUser($actor)->allows('startTrial', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $enabled = $this->rules->evaluate(
            'trial.enabled',
            new EvaluationContext(storeId: $store->id),
        );
        if ($enabled->denied()) {
            throw ValidationException::withMessages([
                'trial' => 'Trials are disabled by platform policy.',
            ]);
        }

        return DB::transaction(function () use ($actor, $store, $plan): StoreTrial {
            Store::query()->whereKey($store->id)->lockForUpdate()->firstOrFail();
            $this->syncExpiredForStore($store);
            $this->assertEligible($store);
            $this->assertNoBlockingSubscription($store);

            if (StoreTrial::query()->where('store_id', $store->id)->where('status', TrialStatus::Active)->exists()) {
                throw ValidationException::withMessages([
                    'trial' => 'Store already has an active trial.',
                ]);
            }

            if ($plan !== null) {
                if ($plan->status !== PlanStatus::Published) {
                    throw ValidationException::withMessages([
                        'plan' => 'Only published plans can back a trial.',
                    ]);
                }
            }

            $duration = (int) $this->rules->effectiveValue(
                'trial.duration_days',
                new EvaluationContext(storeId: $store->id),
            );
            if ($plan !== null && $plan->trial_days > 0) {
                $duration = (int) $plan->trial_days;
            }
            if ($duration < 1) {
                throw ValidationException::withMessages([
                    'trial' => 'Trial duration must be at least 1 day.',
                ]);
            }

            $starts = now();
            $ends = $starts->copy()->addDays($duration);

            $trial = StoreTrial::query()->create([
                'store_id' => $store->id,
                'subscription_plan_id' => $plan?->id,
                'status' => TrialStatus::Active,
                'starts_at' => $starts,
                'ends_at' => $ends,
                'started_by_user_id' => $actor->id,
                'meta' => null,
            ]);

            $this->markTrialConsumed($store);

            [$featureKeys, $ruleKeys] = $this->resolveTrialKeys($store, $plan);

            $this->entitlements->grantBillingBundle(
                actor: $actor,
                store: $store,
                featureKeys: $featureKeys,
                ruleKeys: $ruleKeys,
                type: EntitlementType::Trial,
                source: 'trial_start',
                startsAt: $starts,
                endsAt: $ends,
                meta: ['trial_id' => $trial->id, 'plan_id' => $plan?->id],
            );

            $started = $trial->refresh()->load('plan');
            $this->notifications->notifyTrialEvent($started, 'started');

            return $started;
        });
    }

    public function cancel(User $actor, StoreTrial $trial): StoreTrial
    {
        $store = $this->resolveCurrentStore($actor);
        if (! Gate::forUser($actor)->allows('startTrial', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        if ((int) $trial->store_id !== (int) $store->id) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return DB::transaction(function () use ($actor, $store, $trial): StoreTrial {
            $row = StoreTrial::query()->whereKey($trial->id)->lockForUpdate()->firstOrFail();
            if ($row->status === null || ! $row->status->canTransitionTo(TrialStatus::Cancelled)) {
                throw ValidationException::withMessages([
                    'status' => 'Cannot cancel this trial.',
                ]);
            }

            $row->status = TrialStatus::Cancelled;
            $row->cancelled_at = now();
            $row->save();

            $this->entitlements->transitionLinkedByMeta(
                $actor,
                $store,
                'trial_id',
                (int) $row->id,
                EntitlementStatus::Cancelled,
            );

            $cancelled = $row->refresh()->load('plan');
            $this->notifications->notifyTrialEvent($cancelled, 'cancelled');
            $this->telegramEvents->publishTrialWarning($cancelled, 'cancelled');

            return $cancelled;
        });
    }

    /**
     * Platform Admin trusted reset so a store may start another trial.
     */
    public function resetEligibility(User $actor, Store $store): StoreTrialEligibility
    {
        if (! $actor->hasRole(Role::PlatformAdmin)
            || ! Gate::forUser($actor)->allows('view', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return StoreTrialEligibility::query()->updateOrCreate(
            ['store_id' => $store->id],
            [
                'can_start_trial' => true,
                'reset_at' => now(),
                'reset_by_user_id' => $actor->id,
            ],
        );
    }

    public function syncExpiredForStore(Store $store): int
    {
        $due = StoreTrial::query()
            ->where('store_id', $store->id)
            ->where('status', TrialStatus::Active)
            ->where('ends_at', '<=', now())
            ->get();

        $count = 0;
        foreach ($due as $row) {
            $actor = $store->owner;
            if ($actor === null) {
                continue;
            }

            DB::transaction(function () use ($actor, $store, $row): void {
                $locked = StoreTrial::query()->whereKey($row->id)->lockForUpdate()->first();
                if ($locked === null || $locked->status !== TrialStatus::Active) {
                    return;
                }
                if ($locked->ends_at !== null && $locked->ends_at->gt(now())) {
                    return;
                }

                $locked->status = TrialStatus::Expired;
                $locked->save();

                $this->entitlements->transitionLinkedByMeta(
                    $actor,
                    $store,
                    'trial_id',
                    (int) $locked->id,
                    EntitlementStatus::Expired,
                );

                $this->notifications->notifyTrialEvent($locked->refresh(), 'expired');
                $this->telegramEvents->publishTrialWarning($locked, 'expired');
            });
            $count++;
        }

        return $count;
    }

    /**
     * Expire all due active trials across stores. Reuses syncExpiredForStore.
     */
    public function syncAllExpired(): int
    {
        $storeIds = StoreTrial::query()
            ->where('status', TrialStatus::Active)
            ->where('ends_at', '<=', now())
            ->distinct()
            ->pluck('store_id');

        $count = 0;
        foreach ($storeIds as $storeId) {
            $store = Store::query()->find($storeId);
            if ($store === null) {
                continue;
            }
            $count += $this->syncExpiredForStore($store);
        }

        return $count;
    }

    private function assertNoBlockingSubscription(Store $store): void
    {
        if (StoreSubscription::query()
            ->where('store_id', $store->id)
            ->where('status', SubscriptionStatus::Active)
            ->exists()) {
            throw ValidationException::withMessages([
                'trial' => 'Cannot start a trial while the store has an active subscription.',
            ]);
        }

        $suspendedSubscriptionIds = StoreSubscription::query()
            ->where('store_id', $store->id)
            ->where('status', SubscriptionStatus::Suspended)
            ->pluck('id');

        if ($suspendedSubscriptionIds->isEmpty()) {
            return;
        }

        $hasSuspendedLinkedEntitlements = StoreEntitlement::query()
            ->where('store_id', $store->id)
            ->where('status', EntitlementStatus::Suspended)
            ->get()
            ->contains(function (StoreEntitlement $row) use ($suspendedSubscriptionIds): bool {
                $meta = is_array($row->meta) ? $row->meta : [];

                return isset($meta['subscription_id'])
                    && $suspendedSubscriptionIds->contains((int) $meta['subscription_id']);
            });

        if ($hasSuspendedLinkedEntitlements) {
            throw ValidationException::withMessages([
                'trial' => 'Cannot start a trial while the store has a suspended subscription with linked entitlements.',
            ]);
        }
    }

    private function assertEligible(Store $store): void
    {
        $onePer = (bool) $this->rules->effectiveValue(
            'trial.one_per_seller',
            new EvaluationContext(storeId: $store->id),
        );

        if (! $onePer) {
            return;
        }

        $eligibility = StoreTrialEligibility::query()->where('store_id', $store->id)->first();
        if ($eligibility !== null && $eligibility->can_start_trial) {
            return;
        }

        $used = StoreTrial::query()->where('store_id', $store->id)->exists();
        if ($used) {
            throw ValidationException::withMessages([
                'trial' => 'This store has already used its trial. Platform Admin must reset eligibility.',
            ]);
        }
    }

    private function markTrialConsumed(Store $store): void
    {
        StoreTrialEligibility::query()->updateOrCreate(
            ['store_id' => $store->id],
            [
                'can_start_trial' => false,
                'reset_at' => null,
                'reset_by_user_id' => null,
            ],
        );
    }

    /**
     * @return array{0: list<string>, 1: list<string>}
     */
    private function resolveTrialKeys(Store $store, ?SubscriptionPlan $plan): array
    {
        if ($plan !== null) {
            $config = PlanConfiguration::fromArray(
                is_array($plan->configuration) ? $plan->configuration : [],
                $this->rules,
            );

            return [$config->featureKeys, $config->ruleKeys];
        }

        $pack = $this->rules->effectiveValue(
            'trial.capability_pack',
            new EvaluationContext(storeId: $store->id),
        );
        $keys = is_array($pack) ? $pack : [];
        $featureKeys = [];
        foreach ($keys as $key) {
            if (! is_string($key) || $key === '') {
                continue;
            }
            if (Feature::query()->where('key', $key)->exists()) {
                $featureKeys[] = $key;
            }
        }

        return [array_values(array_unique($featureKeys)), []];
    }
}
