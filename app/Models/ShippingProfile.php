<?php

namespace App\Models;

use App\Enums\ShippingMethod;
use Database\Factories\ShippingProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShippingProfile extends Model
{
    /** @use HasFactory<ShippingProfileFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'store_id',
        'method',
        'fixed_amount_minor',
        'currency',
        'requires_customer_address',
        'description',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'method' => ShippingMethod::class,
            'fixed_amount_minor' => 'integer',
            'requires_customer_address' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function toPayload(): array
    {
        return [
            'id' => $this->id,
            'store_id' => $this->store_id,
            'method' => $this->method?->value,
            'fixed_amount_minor' => $this->fixed_amount_minor,
            'currency' => $this->currency,
            'requires_customer_address' => $this->requires_customer_address,
            'description' => $this->description,
            'is_active' => $this->is_active,
        ];
    }
}
