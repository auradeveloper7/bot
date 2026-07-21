<?php

namespace App\Referral;

use App\Enums\ReferralRewardAudience;
use App\Enums\ReferralStatus;
use App\Models\Referral;
use App\Models\ReferralCode;
use App\Models\ReferralProgram;
use App\Models\Store;
use App\Models\User;
use App\Rules\BusinessRuleEngine;
use App\Rules\EvaluationContext;
use App\Tenancy\CurrentStoreResolver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Trusted referral program, codes, and attribution (store-scoped).
 */
final class ReferralService
{
    public function __construct(
        private readonly CurrentStoreResolver $stores,
        private readonly BusinessRuleEngine $rules,
        private readonly ReferralRewardService $rewards,
    ) {}

    public function resolveCurrentStore(User $actor): Store
    {
        $store = $this->stores->resolve($actor);
        if ($store === null || ! Gate::forUser($actor)->allows('viewReferrals', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $store;
    }

    public function programForStore(Store $store): ?ReferralProgram
    {
        return ReferralProgram::query()->where('store_id', $store->id)->first();
    }

    public function ensureProgram(Store $store): ReferralProgram
    {
        $existing = $this->programForStore($store);
        if ($existing !== null) {
            return $existing;
        }

        return ReferralProgram::query()->create([
            'store_id' => $store->id,
            'enabled' => false,
            'reward_referrer' => null,
            'reward_referred_customer' => null,
            'allow_self_referral' => false,
            'description' => null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function updateProgramForActor(User $actor, array $input): ReferralProgram
    {
        $store = $this->stores->resolve($actor);
        if ($store === null || ! Gate::forUser($actor)->allows('manageReferrals', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $this->updateProgram($store, $input);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function updateProgram(Store $store, array $input): ReferralProgram
    {
        return DB::transaction(function () use ($store, $input): ReferralProgram {
            Store::query()->whereKey($store->id)->lockForUpdate()->firstOrFail();
            $program = $this->ensureProgram($store);
            $program = ReferralProgram::query()->whereKey($program->id)->lockForUpdate()->firstOrFail();

            if (array_key_exists('enabled', $input)) {
                $program->enabled = (bool) $input['enabled'];
            }

            if (array_key_exists('allow_self_referral', $input)) {
                $program->allow_self_referral = (bool) $input['allow_self_referral'];
            }

            if (array_key_exists('description', $input)) {
                $raw = $input['description'];
                $program->description = $raw === null || $raw === ''
                    ? null
                    : mb_substr(trim((string) $raw), 0, 2000);
            }

            if (array_key_exists('reward_referrer', $input)) {
                $program->reward_referrer = $this->normalizeRewardConfig(
                    $input['reward_referrer'],
                    ReferralRewardAudience::Store,
                );
            }

            if (array_key_exists('reward_referred_customer', $input)) {
                $program->reward_referred_customer = $this->normalizeRewardConfig(
                    $input['reward_referred_customer'],
                    ReferralRewardAudience::Customer,
                );
            }

            $program->save();

            return $program->refresh();
        });
    }

    /**
     * One store-scoped code per customer (idempotent).
     */
    public function ensureCodeForCustomer(Store $store, User $customer): ReferralCode
    {
        return DB::transaction(function () use ($store, $customer): ReferralCode {
            Store::query()->whereKey($store->id)->lockForUpdate()->firstOrFail();

            $existing = ReferralCode::query()
                ->where('store_id', $store->id)
                ->where('customer_user_id', $customer->id)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            return ReferralCode::query()->create([
                'store_id' => $store->id,
                'customer_user_id' => $customer->id,
                'code' => $this->generateUniqueCode($store),
            ]);
        });
    }

    /**
     * Customer submits a store-scoped referral code once. Completes and rewards in one transaction.
     */
    public function applyCode(User $referred, Store $store, string $rawCode): Referral
    {
        $codeValue = strtoupper(trim($rawCode));
        if ($codeValue === '' || mb_strlen($codeValue) > 32) {
            throw ValidationException::withMessages([
                'code' => 'A valid referral code is required.',
            ]);
        }

        if (! (bool) $this->rules->effectiveValue(
            'referral.enabled',
            new EvaluationContext(storeId: $store->id),
        )) {
            throw ValidationException::withMessages([
                'referral' => 'Referral is disabled.',
            ]);
        }

        return DB::transaction(function () use ($referred, $store, $codeValue): Referral {
            Store::query()->whereKey($store->id)->lockForUpdate()->firstOrFail();

            $program = $this->programForStore($store);
            if ($program === null || ! $program->enabled) {
                throw ValidationException::withMessages([
                    'referral' => 'Referral program is not enabled for this store.',
                ]);
            }

            $existing = Referral::query()
                ->where('store_id', $store->id)
                ->where('referred_user_id', $referred->id)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                if ($existing->status === ReferralStatus::Rewarded) {
                    return $existing->load(['code', 'rewards']);
                }
                if ($existing->status === ReferralStatus::Completed) {
                    $this->rewards->grantForReferral($existing);

                    return $existing->refresh()->load(['code', 'rewards']);
                }
                throw ValidationException::withMessages([
                    'code' => 'You have already submitted a referral for this store.',
                ]);
            }

            $code = ReferralCode::query()
                ->where('store_id', $store->id)
                ->where('code', $codeValue)
                ->lockForUpdate()
                ->first();

            if ($code === null) {
                throw ValidationException::withMessages([
                    'code' => 'Referral code was not found for this store.',
                ]);
            }

            $referrerId = (int) $code->customer_user_id;
            if ($referrerId === (int) $referred->id) {
                $this->assertSelfReferralAllowed($store, $program);
            }

            $referral = Referral::query()->create([
                'store_id' => $store->id,
                'referral_code_id' => $code->id,
                'referrer_user_id' => $referrerId,
                'referred_user_id' => $referred->id,
                'status' => ReferralStatus::Pending,
                'meta' => null,
            ]);

            $referral->status = ReferralStatus::Completed;
            $referral->completed_at = now();
            $referral->save();

            $this->rewards->grantForReferral($referral);

            return $referral->refresh()->load(['code', 'rewards']);
        });
    }

    public function cancelForActor(User $actor, Referral $referral): Referral
    {
        $store = $this->stores->resolve($actor);
        if ($store === null || ! Gate::forUser($actor)->allows('manageReferrals', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        if ((int) $referral->store_id !== (int) $store->id) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return DB::transaction(function () use ($referral): Referral {
            $locked = Referral::query()->whereKey($referral->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === null || ! $locked->status->canTransitionTo(ReferralStatus::Cancelled)) {
                throw ValidationException::withMessages([
                    'status' => 'This referral cannot be cancelled.',
                ]);
            }

            $locked->status = ReferralStatus::Cancelled;
            $locked->cancelled_at = now();
            $locked->save();

            return $locked->refresh();
        });
    }

    /**
     * @return list<Referral>
     */
    public function historyForActor(User $actor, int $limit = 100): array
    {
        $store = $this->resolveCurrentStore($actor);

        return Referral::query()
            ->where('store_id', $store->id)
            ->with(['code', 'rewards'])
            ->orderByDesc('id')
            ->limit(max(1, min(200, $limit)))
            ->get()
            ->all();
    }

    /**
     * @param  mixed  $raw
     * @return array<string, mixed>|null
     */
    private function normalizeRewardConfig(mixed $raw, ReferralRewardAudience $audience): ?array
    {
        if ($raw === null || $raw === '' || $raw === []) {
            return null;
        }

        if (! is_array($raw)) {
            throw ValidationException::withMessages([
                'reward' => 'Reward configuration must be an object.',
            ]);
        }

        return ReferralRewardConfiguration::validateAndNormalize($raw, $audience, $this->rules);
    }

    private function assertSelfReferralAllowed(Store $store, ReferralProgram $program): void
    {
        $blockedByRule = (bool) $this->rules->effectiveValue(
            'referral.self_referral_blocked',
            new EvaluationContext(storeId: $store->id),
        );

        if ($blockedByRule || ! $program->allow_self_referral) {
            throw ValidationException::withMessages([
                'code' => 'Self-referral is not allowed.',
            ]);
        }
    }

    private function generateUniqueCode(Store $store): string
    {
        for ($i = 0; $i < 12; $i++) {
            $candidate = strtoupper(Str::random(8));
            $exists = ReferralCode::query()
                ->where('store_id', $store->id)
                ->where('code', $candidate)
                ->exists();
            if (! $exists) {
                return $candidate;
            }
        }

        throw ValidationException::withMessages([
            'code' => 'Unable to allocate a referral code.',
        ]);
    }
}
