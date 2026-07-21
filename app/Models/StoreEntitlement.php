<?php

namespace App\Models;

use App\Enums\EntitlementStatus;
use App\Enums\EntitlementType;
use Database\Factories\StoreEntitlementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class StoreEntitlement extends Model
{
    /** @use HasFactory<StoreEntitlementFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'store_id',
        'feature_id',
        'entitlement_key',
        'rule_key',
        'type',
        'status',
        'starts_at',
        'ends_at',
        'source',
        'granted_by_user_id',
        'meta',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => EntitlementType::class,
            'status' => EntitlementStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function feature(): BelongsTo
    {
        return $this->belongsTo(Feature::class);
    }

    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by_user_id');
    }

    public function isUnlimitedDuration(): bool
    {
        return $this->ends_at === null;
    }

    public function hasEnded(?Carbon $at = null): bool
    {
        if ($this->ends_at === null) {
            return false;
        }

        return $this->ends_at->lte($at ?? now());
    }

    public function hasStarted(?Carbon $at = null): bool
    {
        return $this->starts_at->lte($at ?? now());
    }

    /**
     * Effective activity ignoring stale DB status when time window ended.
     */
    public function isEffectivelyActive(?Carbon $at = null): bool
    {
        if ($this->status !== EntitlementStatus::Active) {
            return false;
        }

        $at ??= now();

        return $this->hasStarted($at) && ! $this->hasEnded($at);
    }

    /**
     * @return array<string, mixed>
     */
    public function toPayload(): array
    {
        return [
            'id' => $this->id,
            'store_id' => $this->store_id,
            'feature_id' => $this->feature_id,
            'entitlement_key' => $this->entitlement_key,
            'rule_key' => $this->rule_key,
            'type' => $this->type?->value,
            'status' => $this->status?->value,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'is_unlimited' => $this->isUnlimitedDuration(),
            'is_effectively_active' => $this->isEffectivelyActive(),
            'source' => $this->source,
            'granted_by_user_id' => $this->granted_by_user_id,
            'meta' => $this->meta,
            'feature' => $this->relationLoaded('feature') && $this->feature !== null
                ? [
                    'id' => $this->feature->id,
                    'name' => $this->feature->name,
                    'slug' => $this->feature->slug,
                    'key' => $this->feature->key,
                    'status' => $this->feature->status?->value,
                ]
                : null,
        ];
    }
}
