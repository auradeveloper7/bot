<?php

namespace App\Models;

use App\Enums\TelegramBotConnectionStatus;
use Database\Factories\TelegramBotFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TelegramBot extends Model
{
    /** @use HasFactory<TelegramBotFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'store_id',
        'telegram_bot_id',
        'username',
        'display_name',
        'connection_status',
        'verified_at',
        'last_checked_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'bot_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bot_token' => 'encrypted',
            'connection_status' => TelegramBotConnectionStatus::class,
            'verified_at' => 'datetime',
            'last_checked_at' => 'datetime',
            'telegram_bot_id' => 'integer',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * Safe public metadata — never includes the token.
     *
     * @return array<string, mixed>
     */
    public function safeStatus(): array
    {
        return [
            'store_id' => $this->store_id,
            'telegram_bot_id' => $this->telegram_bot_id,
            'username' => $this->username,
            'display_name' => $this->display_name,
            'connection_status' => $this->connection_status?->value,
            'verified_at' => $this->verified_at?->toIso8601String(),
            'last_checked_at' => $this->last_checked_at?->toIso8601String(),
            'has_token' => $this->hasStoredToken(),
        ];
    }

    public function hasStoredToken(): bool
    {
        $raw = $this->attributes['bot_token'] ?? null;

        return is_string($raw) && $raw !== '';
    }

    /**
     * Internal use only (trusted Telegram client). Not for serialization.
     */
    public function plaintextToken(): ?string
    {
        return $this->bot_token;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function setRawToken(?string $token): void
    {
        $this->bot_token = $token;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $array = parent::toArray();
        unset($array['bot_token']);

        return $array;
    }
}
