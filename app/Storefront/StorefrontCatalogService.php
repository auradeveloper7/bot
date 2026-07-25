<?php

namespace App\Storefront;

use App\Entitlements\EntitlementEvaluationService;
use App\Enums\ProductStatus;
use App\Enums\ProductStructure;
use App\Enums\ProductType;
use App\Enums\StockMode;
use App\Enums\VariantStatus;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\Store;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Published storefront catalog — safe fields only, no private digital file paths.
 */
final class StorefrontCatalogService
{
    public const MAX_LINE_QUANTITY = 99;

    public const DEFAULT_PER_PAGE = 12;

    public const ALLOWED_SORTS = [
        'newest',
        'name',
        'price_asc',
        'price_desc',
        'default',
    ];

    public function __construct(
        private readonly EntitlementEvaluationService $entitlements,
    ) {}

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function listPublished(Store $store): Collection
    {
        return $this->basePublishedQuery($store)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Product $product) => $this->toSafePayload($product, detail: false))
            ->values();
    }

    /**
     * Browse published catalog with search, category, sort, and simple page pagination.
     *
     * @param  array{q?: string|null, category?: string|null, sort?: string|null, page?: int|null, per_page?: int|null}  $input
     * @return array{
     *     products: list<array<string, mixed>>,
     *     categories: list<array<string, mixed>>,
     *     filters: array{q: string, category: string|null, sort: string},
     *     pagination: array{page: int, per_page: int, total: int, last_page: int, has_more: bool}
     * }
     */
    public function browse(Store $store, array $input = []): array
    {
        $q = isset($input['q']) ? trim((string) $input['q']) : '';
        $q = mb_substr($q, 0, 120);

        $sort = isset($input['sort']) ? (string) $input['sort'] : 'default';
        if (! in_array($sort, self::ALLOWED_SORTS, true)) {
            $sort = 'default';
        }

        $categorySlug = isset($input['category']) ? trim((string) $input['category']) : '';
        $categorySlug = $categorySlug !== '' ? mb_substr($categorySlug, 0, 120) : null;
        $resolvedCategory = null;

        if ($categorySlug !== null) {
            $resolvedCategory = ProductCategory::query()
                ->where('store_id', $store->id)
                ->where('slug', $categorySlug)
                ->first();

            if ($resolvedCategory === null) {
                $categorySlug = null;
            }
        }

        $perPage = isset($input['per_page']) ? (int) $input['per_page'] : self::DEFAULT_PER_PAGE;
        $perPage = max(1, min(48, $perPage));
        $page = isset($input['page']) ? (int) $input['page'] : 1;
        $page = max(1, $page);

        $query = $this->basePublishedQuery($store);

        if ($resolvedCategory !== null) {
            $query->where('category_id', $resolvedCategory->id);
        }

        if ($q !== '') {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(function (Builder $inner) use ($like): void {
                $inner->where('name', 'like', $like)
                    ->orWhere('short_description', 'like', $like);
            });
        }

        $this->applySort($query, $sort);

        $paginator = $query->paginate($perPage, ['*'], 'page', $page);

        return [
            'products' => collect($paginator->items())
                ->map(fn (Product $product) => $this->toSafePayload($product, detail: false))
                ->values()
                ->all(),
            'categories' => $this->listCategories($store)->all(),
            'filters' => [
                'q' => $q,
                'category' => $categorySlug,
                'sort' => $sort,
            ],
            'pagination' => [
                'page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'has_more' => $paginator->hasMorePages(),
            ],
        ];
    }

    /**
     * Categories that belong to the store and have at least one published storefront product.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function listCategories(Store $store): Collection
    {
        $digitalOk = $this->entitlements->isActive($store, 'digital_delivery');

        return ProductCategory::query()
            ->where('store_id', $store->id)
            ->whereHas('products', function (Builder $products) use ($store, $digitalOk): void {
                $products->where('store_id', $store->id)
                    ->where('status', ProductStatus::Published)
                    ->where(function (Builder $structure) {
                        $structure->where('product_structure', ProductStructure::Simple)
                            ->orWhere(function (Builder $variable) {
                                $variable->where('product_structure', ProductStructure::Variable)
                                    ->whereHas('variants', function (Builder $variants): void {
                                        $variants->where('status', VariantStatus::Active);
                                    });
                            });
                    });

                if (! $digitalOk) {
                    $products->where('product_type', '!=', ProductType::Digital);
                }
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (ProductCategory $category) => $category->toPayload())
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    public function findPublished(Store $store, string $productSlug): array
    {
        $product = $this->basePublishedQuery($store, detail: true)
            ->where('slug', $productSlug)
            ->first();

        if ($product === null) {
            throw ValidationException::withMessages([
                'product' => 'Product not found.',
            ]);
        }

        return $this->toSafePayload($product, detail: true);
    }

    public function assertPurchasable(Store $store, int $productId, ?int $variantId = null): Product
    {
        $product = Product::query()
            ->where('store_id', $store->id)
            ->whereKey($productId)
            ->where('status', ProductStatus::Published)
            ->whereIn('product_structure', [
                ProductStructure::Simple->value,
                ProductStructure::Variable->value,
            ])
            ->first();

        if ($product === null || ! $this->isVisible($store, $product)) {
            throw ValidationException::withMessages([
                'product_id' => 'Product is not available.',
            ]);
        }

        if ($product->product_structure === ProductStructure::Simple) {
            if ($variantId !== null) {
                throw ValidationException::withMessages([
                    'variant_id' => 'Simple products cannot be purchased with a variant.',
                ]);
            }

            return $product;
        }

        if ($variantId === null) {
            throw ValidationException::withMessages([
                'variant_id' => 'A variant is required for variable products.',
            ]);
        }

        $variant = ProductVariant::query()
            ->where('store_id', $store->id)
            ->where('product_id', $product->id)
            ->whereKey($variantId)
            ->where('status', VariantStatus::Active)
            ->first();

        if ($variant === null) {
            throw ValidationException::withMessages([
                'variant_id' => 'Variant is not available.',
            ]);
        }

        return $product;
    }

    public function resolveMaxQuantity(Product $product): int
    {
        if ($product->stock_mode === StockMode::Unlimited) {
            return self::MAX_LINE_QUANTITY;
        }

        // Finite and manual: backend still validates against stock_quantity.
        $stock = (int) ($product->stock_quantity ?? 0);

        return max(0, min(self::MAX_LINE_QUANTITY, $stock));
    }

    public function resolveVariantMaxQuantity(ProductVariant $variant): int
    {
        if ($variant->stock_mode === StockMode::Unlimited) {
            return self::MAX_LINE_QUANTITY;
        }

        $stock = (int) ($variant->stock_quantity ?? 0);

        return max(0, min(self::MAX_LINE_QUANTITY, $stock));
    }

    /**
     * @return Builder<Product>
     */
    private function basePublishedQuery(Store $store, bool $detail = false): Builder
    {
        $with = ['images', 'category'];
        if ($detail) {
            $with[] = 'options.values';
            $with['variants'] = function ($query): void {
                $query->where('status', VariantStatus::Active)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->with(['optionValues.option']);
            };
        } else {
            $with['variants'] = function ($query): void {
                $query->where('status', VariantStatus::Active)
                    ->orderBy('sort_order')
                    ->orderBy('id');
            };
        }

        $query = Product::query()
            ->with($with)
            ->where('store_id', $store->id)
            ->where('status', ProductStatus::Published)
            ->where(function (Builder $structure) {
                $structure->where('product_structure', ProductStructure::Simple)
                    ->orWhere(function (Builder $variable) {
                        $variable->where('product_structure', ProductStructure::Variable)
                            ->whereHas('variants', function (Builder $variants): void {
                                $variants->where('status', VariantStatus::Active);
                            });
                    });
            });

        if (! $this->entitlements->isActive($store, 'digital_delivery')) {
            $query->where('product_type', '!=', ProductType::Digital);
        }

        return $query;
    }

    /**
     * @param  Builder<Product>  $query
     */
    private function applySort(Builder $query, string $sort): void
    {
        match ($sort) {
            'newest' => $query->orderByDesc('id'),
            'name' => $query->orderBy('name')->orderBy('id'),
            'price_asc' => $query->orderBy('base_price')->orderBy('id'),
            'price_desc' => $query->orderByDesc('base_price')->orderBy('id'),
            default => $query->orderBy('sort_order')->orderBy('id'),
        };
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
    private function toSafePayload(Product $product, bool $detail = false): array
    {
        $images = $product->relationLoaded('images')
            ? $product->images->map->toSafePayload()->values()->all()
            : [];

        $primary = collect($images)->firstWhere('is_primary', true)
            ?? ($images[0] ?? null);

        $isVariable = $product->product_structure === ProductStructure::Variable;
        $activeVariants = $product->relationLoaded('variants')
            ? $product->variants->filter(fn (ProductVariant $variant) => $variant->status === VariantStatus::Active)->values()
            : collect();

        if ($isVariable) {
            $maxQuantity = $activeVariants
                ->map(fn (ProductVariant $variant) => $this->resolveVariantMaxQuantity($variant))
                ->max() ?? 0;
            $inStock = $activeVariants->contains(
                fn (ProductVariant $variant) => $this->variantIsInStock($variant),
            );
            $fromPrice = $activeVariants->min('price');
            $basePrice = $fromPrice !== null ? (int) $fromPrice : (int) $product->base_price;
            $compareAt = null;
            $sku = null;
        } else {
            $maxQuantity = $this->resolveMaxQuantity($product);
            $inStock = $product->stock_mode === StockMode::Unlimited || $maxQuantity > 0;
            $basePrice = (int) $product->base_price;
            $compareAt = $product->compare_at_price;
            $sku = is_string($product->sku) ? trim($product->sku) : '';
            $sku = $sku !== '' ? $sku : null;
        }

        $payload = [
            'slug' => $product->slug,
            'name' => $product->name,
            'short_description' => $product->short_description,
            'description' => $product->description,
            'product_type' => $product->product_type?->value,
            'product_structure' => $product->product_structure?->value,
            'category' => $product->category?->toPayload(),
            'base_price' => $basePrice,
            'compare_at_price' => $compareAt,
            'price_is_from' => $isVariable,
            'currency' => $product->currency,
            'stock_mode' => $isVariable ? null : $product->stock_mode?->value,
            'in_stock' => $inStock,
            'max_quantity' => (int) $maxQuantity,
            'sku' => $sku,
            'product_id' => $product->id,
            'primary_image_url' => is_array($primary) ? ($primary['url'] ?? null) : null,
            'images' => $images,
        ];

        if ($detail && $isVariable) {
            $options = $product->relationLoaded('options')
                ? $product->options->sortBy([
                    ['sort_order', 'asc'],
                    ['id', 'asc'],
                ])->values()
                : collect();

            $payload['options'] = $options->map(function ($option) {
                $values = $option->relationLoaded('values')
                    ? $option->values
                    : $option->values()->orderBy('sort_order')->orderBy('id')->get();

                return [
                    'id' => $option->id,
                    'name' => $option->name,
                    'sort_order' => $option->sort_order,
                    'values' => $values->sortBy([
                        ['sort_order', 'asc'],
                        ['id', 'asc'],
                    ])->values()->map(fn ($value) => [
                        'id' => $value->id,
                        'value' => $value->value,
                        'sort_order' => $value->sort_order,
                    ])->all(),
                ];
            })->all();

            $payload['variants'] = $activeVariants->map(function (ProductVariant $variant) {
                $maxQuantity = $this->resolveVariantMaxQuantity($variant);
                $optionValueIds = $variant->relationLoaded('optionValues')
                    ? $variant->optionValues->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all()
                    : [];

                $sku = is_string($variant->sku) ? trim($variant->sku) : '';

                return [
                    'id' => $variant->id,
                    'option_value_ids' => $optionValueIds,
                    'price' => (int) $variant->price,
                    'compare_at_price' => $variant->compare_at_price,
                    'stock_mode' => $variant->stock_mode?->value,
                    'stock_quantity' => $variant->stock_quantity,
                    'in_stock' => $this->variantIsInStock($variant),
                    'max_quantity' => $maxQuantity,
                    'sku' => $sku !== '' ? $sku : null,
                ];
            })->values()->all();
        }

        return $payload;
    }

    private function variantIsInStock(ProductVariant $variant): bool
    {
        if ($variant->stock_mode === StockMode::Unlimited) {
            return true;
        }

        return $this->resolveVariantMaxQuantity($variant) > 0;
    }
}
