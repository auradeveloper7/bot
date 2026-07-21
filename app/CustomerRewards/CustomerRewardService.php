<?php

namespace App\CustomerRewards;

use App\Enums\CustomerRewardStatus;
use App\Enums\CustomerRewardType;
use App\Models\CustomerReward;
use App\Models\Store;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Trusted customer-scoped reward writer. Never creates StoreEntitlement or StoreFeature.
 */
final class CustomerRewardService
{
    public const SOURCE_REFERRAL_REWARD = 'referral_reward';

    /** @var list<string> */
    private const METADATA_KEYS = [
        'referral_id',
        'referral_reward_id',
        'side',
        'duration_days',
        'label',
        'message',
        'note',
    ];

    /**
     * Idempotent grant keyed by source_type + source_id.
     *
     * @param  array<string, mixed>|null  $metadata
     */
    public function grant(
        Store $store,
        User $user,
        string $rewardKey,
        CustomerRewardType $type,
        string $sourceType,
        int $sourceId,
        ?Carbon $startsAt = null,
        ?Carbon $endsAt = null,
        ?array $metadata = null,
    ): CustomerReward {
        $rewardKey = trim($rewardKey);
        if ($rewardKey === '' || mb_strlen($rewardKey) > 128) {
            throw ValidationException::withMessages([
                'reward_key' => 'Customer reward key is required.',
            ]);
        }

        $startsAt ??= now();
        if ($endsAt !== null && $endsAt->lte($startsAt)) {
            throw ValidationException::withMessages([
                'ends_at' => 'Customer reward end must be after start, or null.',
            ]);
        }

        $normalizedMeta = $this->normalizeMetadata($metadata);

        return DB::transaction(function () use (
            $store,
            $user,
            $rewardKey,
            $type,
            $sourceType,
            $sourceId,
            $startsAt,
            $endsAt,
            $normalizedMeta,
        ): CustomerReward {
            Store::query()->whereKey($store->id)->lockForUpdate()->firstOrFail();

            $existing = CustomerReward::query()
                ->where('source_type', $sourceType)
                ->where('source_id', $sourceId)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                if ((int) $existing->store_id !== (int) $store->id
                    || (int) $existing->user_id !== (int) $user->id) {
                    throw ValidationException::withMessages([
                        'reward' => 'Customer reward source is already bound to another grant.',
                    ]);
                }

                return $existing;
            }

            return CustomerReward::query()->create([
                'store_id' => $store->id,
                'user_id' => $user->id,
                'reward_key' => $rewardKey,
                'reward_type' => $type,
                'status' => CustomerRewardStatus::Active,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'metadata' => $normalizedMeta,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
            ]);
        });
    }

    public function expire(CustomerReward $reward): CustomerReward
    {
        return $this->transition($reward, CustomerRewardStatus::Expired);
    }

    public function consume(CustomerReward $reward): CustomerReward
    {
        return $this->transition($reward, CustomerRewardStatus::Consumed);
    }

    public function cancel(CustomerReward $reward): CustomerReward
    {
        return $this->transition($reward, CustomerRewardStatus::Cancelled);
    }

    /**
     * List rewards for the authenticated customer in the current store only.
     *
     * @return Collection<int, CustomerReward>
     */
    public function listForAuthenticatedCustomer(User $actor, Store $store): Collection
    {
        $this->syncExpiredForCustomer($store, $actor);

        return CustomerReward::query()
            ->where('store_id', $store->id)
            ->where('user_id', $actor->id)
            ->orderByDesc('id')
            ->get();
    }

    public function findForAuthenticatedCustomer(User $actor, Store $store, int $rewardId): CustomerReward
    {
        $this->syncExpiredForCustomer($store, $actor);

        $reward = CustomerReward::query()
            ->where('store_id', $store->id)
            ->where('user_id', $actor->id)
            ->whereKey($rewardId)
            ->first();

        if ($reward === null || ! Gate::forUser($actor)->allows('view', $reward)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $reward;
    }

    public function syncExpiredForCustomer(Store $store, User $user): void
    {
        CustomerReward::query()
            ->where('store_id', $store->id)
            ->where('user_id', $user->id)
            ->where('status', CustomerRewardStatus::Active)
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', now())
            ->update(['status' => CustomerRewardStatus::Expired->value]);
    }

    private function transition(CustomerReward $reward, CustomerRewardStatus $to): CustomerReward
    {
        return DB::transaction(function () use ($reward, $to): CustomerReward {
            $locked = CustomerReward::query()->whereKey($reward->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if ($from === null || ! $from->canTransitionTo($to)) {
                throw ValidationException::withMessages([
                    'status' => "Cannot transition customer reward from {$from?->value} to {$to->value}.",
                ]);
            }

            $locked->status = $to;
            $locked->save();

            return $locked->refresh();
        });
    }

    /**
     * @param  array<string, mixed>|null  $metadata
     * @return array<string, scalar|null>|null
     */
    private function normalizeMetadata(?array $metadata): ?array
    {
        if ($metadata === null || $metadata === []) {
            return null;
        }

        $out = [];
        foreach ($metadata as $key => $value) {
            if (! is_string($key) || ! in_array($key, self::METADATA_KEYS, true)) {
                throw ValidationException::withMessages([
                    'metadata' => 'Customer reward metadata contains disallowed keys.',
                ]);
            }

            if ($value !== null && ! is_scalar($value)) {
                throw ValidationException::withMessages([
                    'metadata' => 'Customer reward metadata values must be scalar.',
                ]);
            }

            $out[$key] = $value;
        }

        return $out;
    }
}
