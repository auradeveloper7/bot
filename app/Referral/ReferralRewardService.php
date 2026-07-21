<?php

namespace App\Referral;

use App\CustomerRewards\CustomerRewardService;
use App\Enums\EntitlementType;
use App\Enums\ReferralRewardAudience;
use App\Enums\ReferralRewardSide;
use App\Enums\ReferralRewardTarget;
use App\Enums\ReferralStatus;
use App\Models\Feature;
use App\Models\Referral;
use App\Models\ReferralReward;
use App\Models\Store;
use App\Models\User;
use App\Entitlements\StoreEntitlementService;
use App\Notifications\NotificationDispatcher;
use App\Rules\BusinessRuleEngine;
use App\Rules\EvaluationContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Routes referral rewards: store-side → StoreEntitlementService; customer-side → CustomerRewardService.
 */
final class ReferralRewardService
{
    public const SOURCE = 'referral_reward';

    public function __construct(
        private readonly StoreEntitlementService $entitlements,
        private readonly CustomerRewardService $customerRewards,
        private readonly BusinessRuleEngine $rules,
        private readonly NotificationDispatcher $notifications,
    ) {}

    /**
     * Complete reward grants for a completed referral. Idempotent.
     *
     * @return list<ReferralReward>
     */
    public function grantForReferral(Referral $referral): array
    {
        return DB::transaction(function () use ($referral): array {
            $locked = Referral::query()->whereKey($referral->id)->lockForUpdate()->firstOrFail();
            $store = Store::query()->whereKey($locked->store_id)->lockForUpdate()->firstOrFail();

            if ($locked->status === ReferralStatus::Rewarded) {
                return $locked->rewards()->get()->all();
            }

            if ($locked->status === ReferralStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'referral' => 'Cannot reward a cancelled referral.',
                ]);
            }

            if ($locked->status === ReferralStatus::Pending) {
                throw ValidationException::withMessages([
                    'referral' => 'Referral must be completed before rewards are granted.',
                ]);
            }

            $program = $store->referralProgram;
            if ($program === null) {
                throw ValidationException::withMessages([
                    'referral' => 'Referral program is not configured.',
                ]);
            }

            $grantActor = User::query()->findOrFail($store->owner_user_id);
            $granted = [];

            $referrerConfig = ReferralRewardConfiguration::fromArray(
                $program->reward_referrer,
                ReferralRewardAudience::Store,
                $this->rules,
            );
            $referredConfig = ReferralRewardConfiguration::fromArray(
                $program->reward_referred_customer,
                ReferralRewardAudience::Customer,
                $this->rules,
            );

            $bothSides = (bool) $this->rules->effectiveValue(
                'referral.both_sides',
                new EvaluationContext(storeId: $store->id),
            );
            if ($bothSides && ($referrerConfig === null || $referredConfig === null)) {
                throw ValidationException::withMessages([
                    'reward' => 'Both referrer and referred rewards must be configured.',
                ]);
            }

            if ($referrerConfig !== null) {
                $granted[] = $this->grantSide(
                    $locked,
                    $store,
                    $grantActor,
                    ReferralRewardSide::Referrer,
                    (int) $locked->referrer_user_id,
                    $referrerConfig,
                );
            }

            if ($referredConfig !== null) {
                $granted[] = $this->grantSide(
                    $locked,
                    $store,
                    $grantActor,
                    ReferralRewardSide::Referred,
                    (int) $locked->referred_user_id,
                    $referredConfig,
                );
            }

            if ($granted === []) {
                throw ValidationException::withMessages([
                    'reward' => 'No reward configuration is set for this program.',
                ]);
            }

            $locked->status = ReferralStatus::Rewarded;
            $locked->rewarded_at = now();
            $locked->save();

            $this->notifications->notifyReferralRewarded($locked->refresh());

            return $granted;
        });
    }

    private function grantSide(
        Referral $referral,
        Store $store,
        User $grantActor,
        ReferralRewardSide $side,
        int $beneficiaryUserId,
        ReferralRewardConfiguration $config,
    ): ReferralReward {
        $existing = ReferralReward::query()
            ->where('referral_id', $referral->id)
            ->where('side', $side->value)
            ->lockForUpdate()
            ->first();

        if ($existing !== null && $existing->status === 'granted' && $existing->hasGrantTarget()) {
            return $existing;
        }

        if ($side === ReferralRewardSide::Referrer) {
            $this->assertWithinMaxRewards($store, $beneficiaryUserId);
        }

        $reward = $existing ?? ReferralReward::query()->create([
            'store_id' => $store->id,
            'referral_id' => $referral->id,
            'beneficiary_user_id' => $beneficiaryUserId,
            'side' => $side,
            'target' => $config->target,
            'target_key' => $config->key,
            'duration_days' => $config->durationDays,
            'status' => 'pending',
            'meta' => null,
        ]);

        if ($existing !== null) {
            $reward->target = $config->target;
            $reward->target_key = $config->key;
            $reward->duration_days = $config->durationDays;
            $reward->beneficiary_user_id = $beneficiaryUserId;
            $reward->save();
        }

        if ($config->audience === ReferralRewardAudience::Store) {
            $entitlement = $this->grantStoreEntitlement($grantActor, $store, $referral, $reward, $config);
            $reward->store_entitlement_id = $entitlement->id;
            $reward->customer_reward_id = null;
        } else {
            $customerReward = $this->grantCustomerReward($store, $referral, $reward, $config, $beneficiaryUserId);
            $reward->customer_reward_id = $customerReward->id;
            $reward->store_entitlement_id = null;
        }

        $reward->status = 'granted';
        $reward->granted_at = now();
        $reward->meta = [
            'referral_id' => $referral->id,
            'side' => $side->value,
            'audience' => $config->audience->value,
        ];
        $reward->save();

        return $reward->refresh();
    }

    private function grantStoreEntitlement(
        User $grantActor,
        Store $store,
        Referral $referral,
        ReferralReward $reward,
        ReferralRewardConfiguration $config,
    ) {
        $startsAt = now();
        $endsAt = $config->durationDays !== null
            ? $startsAt->copy()->addDays($config->durationDays)
            : null;

        // Audit only — never used as AuthZ source of truth.
        $meta = [
            'referral_id' => $referral->id,
            'referral_reward_id' => $reward->id,
            'side' => $reward->side?->value,
        ];

        $target = $config->storeTarget();

        return match ($target) {
            ReferralRewardTarget::FeatureEntitlement => (function () use ($grantActor, $store, $config, $startsAt, $endsAt, $meta) {
                $feature = Feature::query()->where('key', $config->key)->firstOrFail();

                return $this->entitlements->grant(
                    actor: $grantActor,
                    store: $store,
                    entitlementKey: $feature->key,
                    type: EntitlementType::Promotional,
                    feature: $feature,
                    startsAt: $startsAt,
                    endsAt: $endsAt,
                    source: self::SOURCE,
                    meta: $meta,
                );
            })(),
            ReferralRewardTarget::TemplateEntitlement => $this->entitlements->grant(
                actor: $grantActor,
                store: $store,
                entitlementKey: 'template:'.$config->key,
                type: EntitlementType::Promotional,
                startsAt: $startsAt,
                endsAt: $endsAt,
                source: self::SOURCE,
                meta: array_merge($meta, ['template_slug' => $config->key]),
            ),
            ReferralRewardTarget::RuleEntitlement => $this->entitlements->grant(
                actor: $grantActor,
                store: $store,
                entitlementKey: 'rule:'.$config->key,
                type: EntitlementType::Promotional,
                ruleKey: $config->key,
                startsAt: $startsAt,
                endsAt: $endsAt,
                source: self::SOURCE,
                meta: $meta,
            ),
            ReferralRewardTarget::TrialExtensionEntitlement => $this->entitlements->grant(
                actor: $grantActor,
                store: $store,
                entitlementKey: 'trial.extension',
                type: EntitlementType::Promotional,
                startsAt: $startsAt,
                endsAt: $endsAt,
                source: self::SOURCE,
                meta: array_merge($meta, ['duration_days' => $config->durationDays]),
            ),
        };
    }

    private function grantCustomerReward(
        Store $store,
        Referral $referral,
        ReferralReward $reward,
        ReferralRewardConfiguration $config,
        int $beneficiaryUserId,
    ) {
        $beneficiary = User::query()->findOrFail($beneficiaryUserId);
        $startsAt = now();
        $endsAt = $config->durationDays !== null
            ? $startsAt->copy()->addDays($config->durationDays)
            : null;

        return $this->customerRewards->grant(
            store: $store,
            user: $beneficiary,
            rewardKey: $config->key,
            type: $config->customerType(),
            sourceType: CustomerRewardService::SOURCE_REFERRAL_REWARD,
            sourceId: (int) $reward->id,
            startsAt: $startsAt,
            endsAt: $endsAt,
            metadata: [
                'referral_id' => $referral->id,
                'referral_reward_id' => $reward->id,
                'side' => $reward->side?->value,
                'duration_days' => $config->durationDays,
            ],
        );
    }

    private function assertWithinMaxRewards(Store $store, int $referrerUserId): void
    {
        $max = (int) $this->rules->effectiveValue(
            'referral.max_rewards_per_seller',
            new EvaluationContext(storeId: $store->id),
        );

        $count = ReferralReward::query()
            ->where('store_id', $store->id)
            ->where('beneficiary_user_id', $referrerUserId)
            ->where('side', ReferralRewardSide::Referrer->value)
            ->where('status', 'granted')
            ->count();

        if ($count >= $max) {
            throw ValidationException::withMessages([
                'reward' => 'Referral reward limit reached for this referrer.',
            ]);
        }
    }
}
