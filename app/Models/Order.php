<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'store_id',
        'customer_user_id',
        'order_number',
        'status',
        'currency',
        'subtotal_amount',
        'shipping_amount_minor',
        'shipping_method',
        'shipping_currency',
        'shipping_description',
        'shipping_required',
        'shipping_address',
        'total_amount',
        'notes',
        'placed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'subtotal_amount' => 'integer',
            'shipping_amount_minor' => 'integer',
            'shipping_required' => 'boolean',
            'shipping_address' => 'array',
            'total_amount' => 'integer',
            'placed_at' => 'datetime',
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

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    /**
     * @return array<string, mixed>
     */
    public function toPayload(): array
    {
        return [
            'id' => $this->id,
            'store_id' => $this->store_id,
            'customer_user_id' => $this->customer_user_id,
            'order_number' => $this->order_number,
            'status' => $this->status?->value,
            'currency' => $this->currency,
            'subtotal_amount' => $this->subtotal_amount,
            'shipping_amount_minor' => $this->shipping_amount_minor,
            'shipping_method' => $this->shipping_method,
            'shipping_currency' => $this->shipping_currency,
            'shipping_description' => $this->shipping_description,
            'shipping_required' => (bool) $this->shipping_required,
            'shipping_address' => $this->shipping_address,
            'total_amount' => $this->total_amount,
            'notes' => $this->notes,
            'placed_at' => $this->placed_at?->toIso8601String(),
            'items' => $this->relationLoaded('items')
                ? $this->items->map(fn (OrderItem $item) => $item->toPayload())->values()->all()
                : [],
        ];
    }
}
