<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TelegramNotificationPreference extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'store_id',
        'user_id',
        'order_new',
        'order_status',
        'payment_outcome',
        'billing_warning',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order_new' => 'boolean',
            'order_status' => 'boolean',
            'payment_outcome' => 'boolean',
            'billing_warning' => 'boolean',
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
}
