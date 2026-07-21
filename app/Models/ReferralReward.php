<?php

namespace App\Models;

use App\Enums\ReferralRewardSide;
use Database\Factories\ReferralRewardFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralReward extends Model
{
    /** @use HasFactory<ReferralRewardFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'store_id',
        'referral_id',
        'beneficiary_user_id',
        'side',
        'target',
        'target_key',
        'duration_days',
        'store_entitlement_id',
        'customer_reward_id',
        'status',
        'granted_at',
        'meta',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'side' => ReferralRewardSide::class,
            'duration_days' => 'integer',
            'granted_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function referral(): BelongsTo
    {
        return $this->belongsTo(Referral::class);
    }

    public function beneficiary(): BelongsTo
    {
        return $this->belongsTo(User::class, 'beneficiary_user_id');
    }

    public function entitlement(): BelongsTo
    {
        return $this->belongsTo(StoreEntitlement::class, 'store_entitlement_id');
    }

    public function customerReward(): BelongsTo
    {
        return $this->belongsTo(CustomerReward::class, 'customer_reward_id');
    }

    public function hasGrantTarget(): bool
    {
        return $this->store_entitlement_id !== null || $this->customer_reward_id !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toPayload(): array
    {
        return [
            'id' => $this->id,
            'referral_id' => $this->referral_id,
            'side' => $this->side?->value,
            'target' => $this->target,
            'target_key' => $this->target_key,
            'duration_days' => $this->duration_days,
            'status' => $this->status,
            'store_entitlement_id' => $this->store_entitlement_id,
            'customer_reward_id' => $this->customer_reward_id,
            'granted_at' => $this->granted_at?->toIso8601String(),
        ];
    }
}
