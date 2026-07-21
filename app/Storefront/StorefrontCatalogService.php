<?php

namespace App\Storefront;

use App\Enums\ProductStatus;
use App\Enums\ProductStructure;
use App\Enums\ProductType;
use App\Entitlements\EntitlementEvaluationService;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Published storefront catalog — safe fields only, no private digital file paths.
 */
final class StorefrontCatalogService
{
    public function __construct(
        private readonly EntitlementEvaluationService $entitlements,
    ) {}

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function listPublished(Store $store): Collection
    {
        return Product::query()
            ->with('images')
            ->where('store_id', $store->id)
            ->where('status', ProductStatus::Published)
            ->where('product_structure', ProductStructure::Simple)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->filter(fn (Product $product) => $this->isVisible($store, $product))
            ->map(fn (Product $product) => $this->toSafePayload($product))
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    public function findPublished(Store $store, string $productSlug): array
    {
        $product = Product::query()
            ->with('images')
            ->where('store_id', $store->id)
            ->where('slug', $productSlug)
            ->where('status', ProductStatus::Published)
            ->where('product_structure', ProductStructure::Simple)
            ->first();

        if ($product === null || ! $this->isVisible($store, $product)) {
            throw ValidationException::withMessages([
                'product' => 'Product not found.',
            ]);
        }

        return $this->toSafePayload($product);
    }

    public function assertPurchasable(Store $store, int $productId): Product
    {
        $product = Product::query()
            ->where('store_id', $store->id)
            ->whereKey($productId)
            ->where('status', ProductStatus::Published)
            ->where('product_structure', ProductStructure::Simple)
            ->first();

        if ($product === null || ! $this->isVisible($store, $product)) {
            throw ValidationException::withMessages([
                'product_id' => 'Product is not available.',
            ]);
        }

        return $product;
    }

    private function isVisible(Store $store, Product $product): bool
    {
        if ($product->product_type === ProductType::Digital) {
            return $this->entitlements->isActive($store, 'digital_delivery');
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    private function toSafePayload(Product $product): array
    {
        $images = $product->relationLoaded('images')
            ? $product->images->map->toSafePayload()->values()->all()
            : [];

        $primary = collect($images)->firstWhere('is_primary', true)
            ?? ($images[0] ?? null);

        return [
            'slug' => $product->slug,
            'name' => $product->name,
            'short_description' => $product->short_description,
            'description' => $product->description,
            'product_type' => $product->product_type?->value,
            'base_price' => $product->base_price,
            'compare_at_price' => $product->compare_at_price,
            'currency' => $product->currency,
            'stock_mode' => $product->stock_mode?->value,
            'in_stock' => $product->stock_mode?->value === 'unlimited'
                || ((int) ($product->stock_quantity ?? 0) > 0),
            'product_id' => $product->id,
            'primary_image_url' => is_array($primary) ? ($primary['url'] ?? null) : null,
            'images' => $images,
        ];
    }
}
