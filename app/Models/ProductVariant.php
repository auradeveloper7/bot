<?php

namespace App\Models;

use App\Enums\StockMode;
use App\Enums\VariantStatus;
use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'store_id',
        'product_id',
        'sku',
        'price',
        'compare_at_price',
        'currency',
        'stock_mode',
        'stock_quantity',
        'status',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'compare_at_price' => 'integer',
            'stock_mode' => StockMode::class,
            'stock_quantity' => 'integer',
            'status' => VariantStatus::class,
            'sort_order' => 'integer',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function optionValues(): BelongsToMany
    {
        return $this->belongsToMany(ProductOptionValue::class, 'product_variant_option_values')
            ->withTimestamps();
    }

    public function isActive(): bool
    {
        return $this->status === VariantStatus::Active;
    }

    /**
     * @return array<string, mixed>
     */
    public function toPayload(): array
    {
        $optionValues = $this->relationLoaded('optionValues')
            ? $this->optionValues
            : collect();

        $options = $optionValues->map(function (ProductOptionValue $value) {
            $option = $value->relationLoaded('option') ? $value->option : $value->option()->first();

            return [
                'option_id' => $value->product_option_id,
                'option_name' => $option?->name,
                'value_id' => $value->id,
                'value' => $value->value,
            ];
        })->values()->all();

        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'sku' => $this->sku,
            'price' => $this->price,
            'compare_at_price' => $this->compare_at_price,
            'currency' => $this->currency,
            'stock_mode' => $this->stock_mode?->value,
            'stock_quantity' => $this->stock_quantity,
            'status' => $this->status?->value,
            'sort_order' => $this->sort_order,
            'option_value_ids' => $optionValues->pluck('id')->values()->all(),
            'options' => $options,
        ];
    }
}
