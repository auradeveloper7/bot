<?php

namespace App\Billing;

use App\Entitlements\StoreEntitlementService;
use App\Enums\EntitlementStatus;
use App\Enums\EntitlementType;
use App\Enums\PlanStatus;
use App\Enums\Role;
use App\Enums\SubscriptionStatus;
use App\Models\Store;
use App\Models\StoreSubscription;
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
 * Store subscription lifecycle. Activation is trusted-only (platform admin or PaymentService).
 */
final class StoreSubscriptionService
{
    public const SOURCE_PLATFORM_ADMIN = 'platform_admin';

    public const SOURCE_PAYMENT_SERVICE = 'payment_service';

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

        if ($store === null || ! Gate::forUser($actor)->allows('viewSubscription', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $store;
    }

    public function currentForActor(User $actor): ?StoreSubscription
    {
        $store = $this->resolveCurrentStore($actor);
        $this->syncExpiredForStore($store);

        return StoreSubscription::query()
            ->with('plan')
            ->where('store_id', $store->id)
            ->whereIn('status', [
                SubscriptionStatus::Pending->value,
                SubscriptionStatus::Active->value,
                SubscriptionStatus::Suspended->value,
            ])
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Create or replace a pending subscription. Never grants entitlements. Never activates.
     */
    public function selectPlan(User $actor, SubscriptionPlan $plan): StoreSubscription
    {
        $store = $this->resolveCurrentStore($actor);
        if (! Gate::forUser($actor)->allows('selectSubscription', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $this->assertPlanSelectable($store, $plan);

        return DB::transaction(function () use ($actor, $store, $plan): StoreSubscription {
            Store::query()->whereKey($store->id)->lockForUpdate()->firstOrFail();

            $blocking = StoreSubscription::query()
                ->where('store_id', $store->id)
                ->whereIn('status', [
                    SubscriptionStatus::Active->value,
                    SubscriptionStatus::Suspended->value,
                ])
                ->lockForUpdate()
                ->first();

            if ($blocking !== null) {
                throw ValidationException::withMessages([
                    'subscription' => 'Store already has an active or suspended subscription.',
                ]);
            }

            $pending = StoreSubscription::query()
                ->where('store_id', $store->id)
                ->where('status', SubscriptionStatus::Pending)
                ->lockForUpdate()
                ->first();

            if ($pending !== null) {
                $pending->status = SubscriptionStatus::Cancelled;
                $pending->cancelled_at = now();
                $pending->save();
            }

            return StoreSubscription::query()->create([
                'store_id' => $store->id,
                'subscription_plan_id' => $plan->id,
                'status' => SubscriptionStatus::Pending,
                'starts_at' => null,
                'ends_at' => null,
                'activated_by_user_id' => null,
                'meta' => [
                    'selected_by_user_id' => $actor->id,
                ],
            ])->load('plan');
        });
    }

    /**
     * Trusted activation only. Grants plan entitlements after status becomes active.
     * $trustedSource must be an explicit server-side constant — never from request input.
     */
    public function activate(
        User $actor,
        StoreSubscription $subscription,
        string $trustedSource,
    ): StoreSubscription {
        $this->assertTrustedActivationSource($trustedSource);
        $this->assertTrustedActivator($actor, $trustedSource);

        $store = Store::query()->find($subscription->store_id);
        if ($store === null) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        // PaymentService is the trust boundary for SOURCE_PAYMENT_SERVICE (not HTTP).
        if ($trustedSource === self::SOURCE_PLATFORM_ADMIN
            && ! Gate::forUser($actor)->allows('activateSubscription', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        if ((int) $subscription->store_id !== (int) $store->id) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return DB::transaction(function () use ($actor, $store, $subscription, $trustedSource): StoreSubscription {
            Store::query()->whereKey($store->id)->lockForUpdate()->firstOrFail();
            $this->syncExpiredForStore($store);

            $subscription = StoreSubscription::query()
                ->whereKey($subscription->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $subscription->store_id !== (int) $store->id) {
                throw new AuthorizationException('This action is unauthorized.');
            }

            // Idempotent: already active with entitlements granted.
            if ($subscription->status === SubscriptionStatus::Active) {
                return $subscription->refresh()->load('plan');
            }

            if ($subscription->status !== SubscriptionStatus::Pending
                && $subscription->status !== SubscriptionStatus::Suspended) {
                throw ValidationException::withMessages([
                    'subscription' => 'Only pending or suspended subscriptions can be activated.',
                ]);
            }

            $plan = $subscription->plan
                ?? SubscriptionPlan::query()->findOrFail($subscription->subscription_plan_id);

            $this->assertPlanSelectable($store, $plan);

            $starts = now();
            $ends = $starts->copy()->addDays($plan->billing_period->days());

            if ($subscription->status === SubscriptionStatus::Suspended) {
                if (! $subscription->status->canTransitionTo(SubscriptionStatus::Active)) {
                    throw ValidationException::withMessages([
                        'status' => 'Cannot activate this subscription.',
                    ]);
                }
                $subscription->status = SubscriptionStatus::Active;
                $subscription->suspended_at = null;
                $subscription->starts_at = $subscription->starts_at ?? $starts;
                $subscription->ends_at = $ends;
                $subscription->activated_by_user_id = $actor->id;
                $meta = is_array($subscription->meta) ? $subscription->meta : [];
                $meta['activation_source'] = $trustedSource;
                $subscription->meta = $meta;
                $subscription->save();

                $this->entitlements->transitionLinkedByMeta(
                    $actor,
                    $store,
                    'subscription_id',
                    (int) $subscription->id,
                    EntitlementStatus::Active,
                );

                $activated = $subscription->refresh()->load('plan');
                $this->notifications->notifySubscriptionEvent($activated, 'activated');

                return $activated;
            }

            $this->assertNoActiveSubscription($store, ignoreId: (int) $subscription->id);

            $subscription->status = SubscriptionStatus::Active;
            $subscription->starts_at = $starts;
            $subscription->ends_at = $ends;
            $subscription->activated_by_user_id = $actor->id;
            $meta = is_array($subscription->meta) ? $subscription->meta : [];
            $meta['activation_source'] = $trustedSource;
            $subscription->meta = $meta;
            $subscription->save();

            $config = PlanConfiguration::fromArray(
                is_array($plan->configuration) ? $plan->configuration : [],
                $this->rules,
            );

            $this->entitlements->grantBillingBundle(
                actor: $actor,
                store: $store,
                featureKeys: $config->featureKeys,
                ruleKeys: $config->ruleKeys,
                type: EntitlementType::Subscription,
                source: 'subscription_activation',
                startsAt: $starts,
                endsAt: $ends,
                meta: [
                    'subscription_id' => $subscription->id,
                    'plan_id' => $plan->id,
                    'activation_source' => $trustedSource,
                ],
            );

            $activated = $subscription->refresh()->load('plan');
            $this->notifications->notifySubscriptionEvent($activated, 'activated');

            return $activated;
        });
    }

    public function suspend(User $actor, StoreSubscription $subscription): StoreSubscription
    {
        return $this->transition($actor, $subscription, SubscriptionStatus::Suspended, function (StoreSubscription $row) {
            $row->suspended_at = now();
        }, EntitlementStatus::Suspended);
    }

    public function cancel(User $actor, StoreSubscription $subscription): StoreSubscription
    {
        return $this->transition($actor, $subscription, SubscriptionStatus::Cancelled, function (StoreSubscription $row) {
            $row->cancelled_at = now();
        }, EntitlementStatus::Cancelled);
    }

    public function expire(User $actor, StoreSubscription $subscription): StoreSubscription
    {
        return $this->transition($actor, $subscription, SubscriptionStatus::Expired, null, EntitlementStatus::Expired);
    }

    public function syncExpiredForStore(Store $store): int
    {
        $due = StoreSubscription::query()
            ->where('store_id', $store->id)
            ->where('status', SubscriptionStatus::Active)
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', now())
            ->get();

        $count = 0;
        foreach ($due as $row) {
            $owner = $store->owner;
            if ($owner === null) {
                continue;
            }
            $this->expire($owner, $row);
            $count++;
        }

        return $count;
    }

    private function assertTrustedActivationSource(string $trustedSource): void
    {
        if (! in_array($trustedSource, [self::SOURCE_PLATFORM_ADMIN, self::SOURCE_PAYMENT_SERVICE], true)) {
            throw new AuthorizationException('This action is unauthorized.');
        }
    }

    private function assertTrustedActivator(User $actor, string $trustedSource): void
    {
        if ($trustedSource === self::SOURCE_PLATFORM_ADMIN) {
            if (! $actor->hasRole(Role::PlatformAdmin)) {
                throw new AuthorizationException('This action is unauthorized.');
            }

            return;
        }

        if ($trustedSource === self::SOURCE_PAYMENT_SERVICE) {
            // Actor is the payer or reviewing platform admin; PaymentService already authorized.
            if ($actor->hasRole(Role::PlatformAdmin)
                || $actor->hasRole(Role::StoreOwner)
                || $actor->hasRole(Role::Customer)) {
                return;
            }
        }

        throw new AuthorizationException('This action is unauthorized.');
    }

    /**
     * @param  callable(StoreSubscription):void|null  $mutate
     */
    private function transition(
        User $actor,
        StoreSubscription $subscription,
        SubscriptionStatus $to,
        ?callable $mutate,
        EntitlementStatus $entitlementTo,
    ): StoreSubscription {
        $store = $this->resolveCurrentStore($actor);
        if (! Gate::forUser($actor)->allows('selectSubscription', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        if ((int) $subscription->store_id !== (int) $store->id) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return DB::transaction(function () use ($actor, $store, $subscription, $to, $mutate, $entitlementTo): StoreSubscription {
            $row = StoreSubscription::query()->whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            if ($row->status === null || ! $row->status->canTransitionTo($to)) {
                throw ValidationException::withMessages([
                    'status' => "Cannot transition subscription from {$row->status?->value} to {$to->value}.",
                ]);
            }

            $row->status = $to;
            if ($mutate !== null) {
                $mutate($row);
            }
            $row->save();

            $this->entitlements->transitionLinkedByMeta(
                $actor,
                $store,
                'subscription_id',
                (int) $row->id,
                $entitlementTo,
            );

            $updated = $row->refresh()->load('plan');
            $event = match ($to) {
                SubscriptionStatus::Suspended => 'suspended',
                SubscriptionStatus::Cancelled => 'cancelled',
                SubscriptionStatus::Expired => 'expired',
                default => null,
            };
            if ($event !== null) {
                $this->notifications->notifySubscriptionEvent($updated, $event);
                $this->telegramEvents->publishSubscriptionWarning($updated, $event);
            }

            return $updated;
        });
    }

    private function assertPlanSelectable(Store $store, SubscriptionPlan $plan): void
    {
        if ($plan->status !== PlanStatus::Published) {
            throw ValidationException::withMessages([
                'plan' => 'Only published plans can be selected.',
            ]);
        }

        $decision = $this->rules->evaluate(
            'subscription.plans_enabled',
            new EvaluationContext(storeId: $store->id, candidate: $plan->slug),
        );
        if ($decision->denied()) {
            throw ValidationException::withMessages([
                'plan' => 'This plan is not enabled for the store.',
            ]);
        }
    }

    private function assertNoActiveSubscription(Store $store, ?int $ignoreId = null): void
    {
        $q = StoreSubscription::query()
            ->where('store_id', $store->id)
            ->where('status', SubscriptionStatus::Active);
        if ($ignoreId !== null) {
            $q->whereKeyNot($ignoreId);
        }
        if ($q->exists()) {
            throw ValidationException::withMessages([
                'subscription' => 'Store already has an active subscription.',
            ]);
        }
    }
}
