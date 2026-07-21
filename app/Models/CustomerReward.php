<?php

namespace App\Models;

use App\Enums\CustomerRewardStatus;
use App\Enums\CustomerRewardType;
use Database\Factories\CustomerRewardFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class CustomerReward extends Model
{
    /** @use HasFactory<CustomerRewardFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'store_id',
        'user_id',
        'reward_key',
        'reward_type',
        'status',
        'starts_at',
        'ends_at',
        'metadata',
        'source_type',
        'source_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reward_type' => CustomerRewardType::class,
            'status' => CustomerRewardStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'metadata' => 'array',
            'source_id' => 'integer',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isEffectivelyActive(?Carbon $at = null): bool
    {
        if ($this->status !== CustomerRewardStatus::Active) {
            return false;
        }

        $at ??= now();

        if ($this->starts_at->gt($at)) {
            return false;
        }

        if ($this->ends_at !== null && $this->ends_at->lte($at)) {
            return false;
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function toPayload(): array
    {
        return [
            'id' => $this->id,
            'store_id' => $this->store_id,
            'reward_key' => $this->reward_key,
            'reward_type' => $this->reward_type?->value,
            'status' => $this->status?->value,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'metadata' => $this->metadata,
            'source_type' => $this->source_type,
        ];
    }
}
