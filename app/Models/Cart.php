<?php

namespace App\Models;

use Database\Factories\CartFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cart extends Model
{
    /** @use HasFactory<CartFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'store_id',
        'customer_user_id',
        'currency',
    ];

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
        return $this->hasMany(CartItem::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function toPayload(): array
    {
        $items = $this->relationLoaded('items')
        ? $this->items
        : $this->items()->with(['product', 'variant'])->get();

        $subtotal = $items->sum(fn (CartItem $item) => $item->unit_price * $item->quantity);

        return [
            'id' => $this->id,
            'store_id' => $this->store_id,
            'customer_user_id' => $this->customer_user_id,
            'currency' => $this->currency,
            'subtotal_amount' => (int) $subtotal,
            'item_count' => $items->sum('quantity'),
            'items' => $items->map(fn (CartItem $item) => $item->toPayload())->values()->all(),
        ];
    }
}
