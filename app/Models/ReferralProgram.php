<?php

namespace App\Models;

use Database\Factories\ReferralProgramFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReferralProgram extends Model
{
    /** @use HasFactory<ReferralProgramFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'store_id',
        'enabled',
        'reward_referrer',
        'reward_referred_customer',
        'allow_self_referral',
        'description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'allow_self_referral' => 'boolean',
            'reward_referrer' => 'array',
            'reward_referred_customer' => 'array',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function codes(): HasMany
    {
        return $this->hasMany(ReferralCode::class, 'store_id', 'store_id');
    }

    /**
     * @return array<string, mixed>
     */
    public function toPayload(): array
    {
        return [
            'id' => $this->id,
            'store_id' => $this->store_id,
            'enabled' => $this->enabled,
            'reward_referrer' => $this->reward_referrer,
            'reward_referred_customer' => $this->reward_referred_customer,
            'allow_self_referral' => $this->allow_self_referral,
            'description' => $this->description,
        ];
    }
}
