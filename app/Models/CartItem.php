<?php

namespace App\Models;

use Database\Factories\CartItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    /** @use HasFactory<CartItemFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'cart_id',
        'product_id',
        'variant_id',
        'quantity',
        'unit_price',
        'currency',
        'product_name',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'integer',
        ];
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function lineTotal(): int
    {
        return $this->unit_price * $this->quantity;
    }

    /**
     * @return array<string, mixed>
     */
    public function toPayload(): array
    {
        $variant = $this->relationLoaded('variant') ? $this->variant : null;
        $variantOptions = [];

        if ($variant !== null) {
            $variant->loadMissing('optionValues.option');
            $variantOptions = $variant->optionValues
                ->sortBy(fn ($value) => [(int) $value->product_option_id, (int) $value->id])
                ->map(fn ($value) => [
                    'name' => (string) ($value->option?->name ?? ''),
                    'value' => (string) $value->value,
                ])
                ->values()
                ->all();
        }

        return [
            'id' => $this->id,
            'cart_id' => $this->cart_id,
            'product_id' => $this->product_id,
            'variant_id' => $this->variant_id,
            'product_name' => $this->product_name,
            'product_slug' => $this->relationLoaded('product')
                ? $this->product?->slug
                : null,
            'variant_sku' => $variant?->sku,
            'variant_options' => $variantOptions,
            'quantity' => $this->quantity,
            'unit_price' => $this->unit_price,
            'line_total' => $this->lineTotal(),
            'currency' => $this->currency,
        ];
    }
}
