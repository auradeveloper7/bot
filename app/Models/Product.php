<?php

namespace App\Models;

use App\Enums\ProductStatus;
use App\Enums\ProductStructure;
use App\Enums\ProductType;
use App\Enums\StockMode;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'store_id',
        'category_id',
        'name',
        'slug',
        'short_description',
        'description',
        'product_type',
        'product_structure',
        'status',
        'base_price',
        'compare_at_price',
        'currency',
        'sku',
        'stock_mode',
        'stock_quantity',
        'requires_shipping',
        'sort_order',
        'published_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'product_type' => ProductType::class,
            'product_structure' => ProductStructure::class,
            'status' => ProductStatus::class,
            'stock_mode' => StockMode::class,
            'base_price' => 'integer',
            'compare_at_price' => 'integer',
            'stock_quantity' => 'integer',
            'sort_order' => 'integer',
            'requires_shipping' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function digitalFiles(): HasMany
    {
        return $this->hasMany(DigitalProductFile::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(ProductOption::class)->orderBy('sort_order')->orderBy('id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order')->orderBy('id');
    }

    public function isArchived(): bool
    {
        return $this->status === ProductStatus::Archived;
    }

    public function isVariable(): bool
    {
        return $this->product_structure === ProductStructure::Variable;
    }

    /**
     * @return array<string, mixed>
     */
    public function toPayload(): array
    {
        $images = $this->relationLoaded('images')
            ? $this->images->map->toSafePayload()->values()->all()
            : [];

        $primary = collect($images)->firstWhere('is_primary', true)
            ?? ($images[0] ?? null);

        return [
            'id' => $this->id,
            'store_id' => $this->store_id,
            'category_id' => $this->category_id,
            'category' => $this->category?->toPayload(),
            'name' => $this->name,
            'slug' => $this->slug,
            'short_description' => $this->short_description,
            'description' => $this->description,
            'product_type' => $this->product_type?->value,
            'product_structure' => $this->product_structure?->value,
            'status' => $this->status?->value,
            'base_price' => $this->base_price,
            'compare_at_price' => $this->compare_at_price,
            'currency' => $this->currency,
            'sku' => $this->sku,
            'stock_mode' => $this->stock_mode?->value,
            'stock_quantity' => $this->stock_quantity,
            'requires_shipping' => (bool) $this->requires_shipping,
            'sort_order' => $this->sort_order,
            'published_at' => $this->published_at?->toIso8601String(),
            'primary_image_url' => is_array($primary) ? ($primary['url'] ?? null) : null,
            'images' => $images,
        ];
    }
}
