<?php

namespace App\Models;

use Database\Factories\TelegramMiniAppSessionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TelegramMiniAppSession extends Model
{
    /** @use HasFactory<TelegramMiniAppSessionFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'store_id',
        'customer_user_id',
        'telegram_user_id',
        'telegram_username',
        'first_name',
        'last_name',
        'language_code',
        'is_premium',
        'auth_date',
        'query_id',
        'opened_at',
        'expires_at',
        'last_seen_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'telegram_user_id' => 'integer',
            'customer_user_id' => 'integer',
            'auth_date' => 'integer',
            'is_premium' => 'boolean',
            'opened_at' => 'datetime',
            'expires_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_user_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at === null || $this->expires_at->isPast();
    }

    /**
     * Safe payload for later Mini App APIs — never includes bot tokens.
     *
     * @return array<string, mixed>
     */
    public function safeSummary(): array
    {
        return [
            'id' => $this->id,
            'store_id' => $this->store_id,
            'telegram_user_id' => $this->telegram_user_id,
            'telegram_username' => $this->telegram_username,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'language_code' => $this->language_code,
            'is_premium' => $this->is_premium,
            'auth_date' => $this->auth_date,
            'opened_at' => $this->opened_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'last_seen_at' => $this->last_seen_at?->toIso8601String(),
            'has_customer' => $this->customer_user_id !== null,
        ];
    }
}
