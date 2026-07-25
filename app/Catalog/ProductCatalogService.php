<?php

namespace App\Catalog;

use App\Entitlements\EntitlementEvaluationService;
use App\Enums\ProductStatus;
use App\Enums\ProductStructure;
use App\Enums\ProductType;
use App\Enums\StockMode;
use App\Enums\VariantStatus;
use App\Identity\PlatformAdminGate;
use App\Models\Feature;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use App\Rules\BusinessRuleEngine;
use App\Rules\EvaluationContext;
use App\Tenancy\CurrentStoreResolver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Trusted store product catalog. Money in integer minor units. No variants/files/cart.
 */
final class ProductCatalogService
{
    public const DIGITAL_FEATURE_KEY = 'digital_delivery';

    public function __construct(
        private readonly CurrentStoreResolver $stores,
        private readonly BusinessRuleEngine $rules,
        private readonly EntitlementEvaluationService $entitlements,
    ) {}

    public function resolveCurrentStore(User $actor): Store
    {
        $store = $this->stores->resolve($actor);

        // Platform admins are not store tenants; CurrentStoreResolver returns null for them.
        // Owner dashboard still opens (no catalog gate), but product APIs need a store context.
        if ($store === null && PlatformAdminGate::allows($actor)) {
            $store = Store::query()->orderBy('id')->first();
        }

        if ($store === null || ! Gate::forUser($actor)->allows('viewAny', [Product::class, $store])) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $store;
    }

    /**
     * @return Collection<int, Product>
     */
    public function listForActor(User $actor): Collection
    {
        $store = $this->resolveCurrentStore($actor);

        return Product::query()
            ->with(['category', 'images'])
            ->where('store_id', $store->id)
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Store-scoped owner product list with search / filter / sort / pagination.
     *
     * @param  array{
     *     search?: string|null,
     *     status?: string|null,
     *     category_id?: int|string|null,
     *     sort?: string|null,
     *     per_page?: int|null
     * }  $filters
     * @return LengthAwarePaginator<int, Product>
     */
    public function paginateForActor(User $actor, array $filters = []): LengthAwarePaginator
    {
        $store = $this->resolveCurrentStore($actor);

        $query = Product::query()
            ->with(['category', 'images'])
            ->where('store_id', $store->id);

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function (Builder $builder) use ($like): void {
                $builder->where('name', 'like', $like)
                    ->orWhere('sku', 'like', $like);
            });
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '') {
            $statusEnum = ProductStatus::tryFrom($status);
            if ($statusEnum === null) {
                throw ValidationException::withMessages([
                    'status' => 'Invalid product status filter.',
                ]);
            }
            $query->where('status', $statusEnum->value);
        }

        if (array_key_exists('category_id', $filters) && $filters['category_id'] !== null && $filters['category_id'] !== '') {
            $categoryId = (int) $filters['category_id'];
            $belongs = ProductCategory::query()
                ->where('store_id', $store->id)
                ->whereKey($categoryId)
                ->exists();
            if (! $belongs) {
                throw ValidationException::withMessages([
                    'category_id' => 'Category not found in this store.',
                ]);
            }
            $query->where('category_id', $categoryId);
        }

        $this->applyOwnerListSort($query, (string) ($filters['sort'] ?? 'newest'));

        $perPage = (int) ($filters['per_page'] ?? 15);
        if ($perPage < 1) {
            $perPage = 15;
        }
        if ($perPage > 50) {
            $perPage = 50;
        }

        return $query->paginate($perPage)->withQueryString();
    }

    private function applyOwnerListSort(Builder $query, string $sort): void
    {
        switch ($sort) {
            case 'oldest':
                $query->orderBy('id');
                break;
            case 'name':
                $query->orderBy('name')->orderByDesc('id');
                break;
            case 'price':
                $query->orderBy('base_price')->orderByDesc('id');
                break;
            case 'stock':
                $query->orderByRaw('CASE WHEN stock_mode = ? THEN 1 ELSE 0 END', [StockMode::Unlimited->value])
                    ->orderBy('stock_quantity')
                    ->orderByDesc('id');
                break;
            case 'newest':
            default:
                $query->orderByDesc('id');
                break;
        }
    }

    public function findForActor(User $actor, int $productId): Product
    {
        $store = $this->resolveCurrentStore($actor);
        $product = Product::query()
            ->with(['category', 'images'])
            ->where('store_id', $store->id)
            ->whereKey($productId)
            ->first();

        if ($product === null || ! Gate::forUser($actor)->allows('view', $product)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $product;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function createCategory(User $actor, array $input): ProductCategory
    {
        $store = $this->resolveCurrentStore($actor);
        if (! Gate::forUser($actor)->allows('manageCategories', [Product::class, $store])) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $this->assertCategoryLimit($store);

        $name = trim((string) ($input['name'] ?? ''));
        $slug = Str::slug((string) ($input['slug'] ?? $name));
        if ($name === '' || $slug === '') {
            throw ValidationException::withMessages(['name' => 'Category name is required.']);
        }

        $this->assertCategorySlugAvailable($store, $slug);

        return ProductCategory::query()->create([
            'store_id' => $store->id,
            'name' => $name,
            'slug' => $slug,
            'description' => isset($input['description']) ? (string) $input['description'] : null,
            'sort_order' => (int) ($input['sort_order'] ?? 0),
        ]);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function updateCategory(User $actor, ProductCategory $category, array $input): ProductCategory
    {
        $store = $this->resolveCurrentStore($actor);
        $category = $this->assertCategoryInStore($store, $category);

        if (! Gate::forUser($actor)->allows('manageCategories', [Product::class, $store])) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        if (array_key_exists('name', $input)) {
            $name = trim((string) $input['name']);
            if ($name === '') {
                throw ValidationException::withMessages(['name' => 'Category name is required.']);
            }
            $category->name = $name;
        }

        if (array_key_exists('slug', $input)) {
            $slug = Str::slug((string) $input['slug']);
            if ($slug === '') {
                $slug = Str::slug((string) $category->name);
            }
            if ($slug === '') {
                throw ValidationException::withMessages(['slug' => 'Category slug is required.']);
            }
            $this->assertCategorySlugAvailable($store, $slug, $category->id);
            $category->slug = $slug;
        }

        if (array_key_exists('description', $input)) {
            $value = $input['description'];
            $category->description = $value === null || $value === '' ? null : (string) $value;
        }

        if (array_key_exists('sort_order', $input)) {
            $category->sort_order = (int) $input['sort_order'];
        }

        $category->save();

        return $category->refresh();
    }

    public function deleteCategory(User $actor, ProductCategory $category): void
    {
        $store = $this->resolveCurrentStore($actor);
        $category = $this->assertCategoryInStore($store, $category);

        if (! Gate::forUser($actor)->allows('manageCategories', [Product::class, $store])) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $productCount = Product::query()
            ->where('store_id', $store->id)
            ->where('category_id', $category->id)
            ->count();

        if ($productCount > 0) {
            throw ValidationException::withMessages([
                'category' => 'Cannot delete a category that still has products. Move or uncategorize products first.',
            ]);
        }

        $category->delete();
    }

    private function assertCategoryInStore(Store $store, ProductCategory $category): ProductCategory
    {
        if ((int) $category->store_id !== (int) $store->id) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $category->loadMissing('store');
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function create(User $actor, array $input): Product
    {
        $store = $this->resolveCurrentStore($actor);
        if (! Gate::forUser($actor)->allows('create', [Product::class, $store])) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $payload = $this->normalizeWritable($store, $input, null);
        $this->assertCanCreateProduct($store, $payload);

        try {
            return Product::query()->create(array_merge($payload, [
                'store_id' => $store->id,
                'status' => ProductStatus::Draft,
                'published_at' => null,
            ]))->load(['category', 'images']);
        } catch (QueryException $e) {
            $this->rethrowUnique($e);
            throw $e;
        }
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function update(User $actor, Product $product, array $input): Product
    {
        $store = $this->resolveCurrentStore($actor);
        $product = $this->assertProductInStore($store, $product);

        if (! Gate::forUser($actor)->allows('update', $product)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        if ($product->isArchived()) {
            throw ValidationException::withMessages([
                'status' => 'Archived products cannot be edited. Restore via trusted transition is not available in V1 foundation.',
            ]);
        }

        $payload = $this->normalizeWritable($store, $input, $product);
        $this->assertTypeAndCurrency($store, $payload);

        try {
            $product->fill($payload);
            // Status transitions only via publish/hide/archive.
            $product->save();

            return $product->refresh()->load(['category', 'images']);
        } catch (QueryException $e) {
            $this->rethrowUnique($e);
            throw $e;
        }
    }

    public function publish(User $actor, Product $product): Product
    {
        $store = $this->resolveCurrentStore($actor);
        $product = $this->assertProductInStore($store, $product);

        if (! Gate::forUser($actor)->allows('publish', $product)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        if ($product->isArchived()) {
            throw ValidationException::withMessages([
                'status' => 'Archived products cannot be published without a trusted restore transition.',
            ]);
        }

        $this->assertTypeAndCurrency($store, [
            'product_type' => $product->product_type,
            'currency' => $product->currency,
        ]);
        $this->assertDigitalEntitlementIfNeeded($store, $product->product_type);
        $this->assertVariablePublishReady($product);

        $product->status = ProductStatus::Published;
        $product->published_at = $product->published_at ?? now();
        $product->save();

        return $product->refresh()->load(['category', 'images']);
    }

    public function hide(User $actor, Product $product): Product
    {
        $store = $this->resolveCurrentStore($actor);
        $product = $this->assertProductInStore($store, $product);

        if (! Gate::forUser($actor)->allows('hide', $product)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        if ($product->isArchived()) {
            throw ValidationException::withMessages([
                'status' => 'Archived products cannot be hidden.',
            ]);
        }

        $product->status = ProductStatus::Hidden;
        $product->save();

        return $product->refresh()->load(['category', 'images']);
    }

    public function archive(User $actor, Product $product): Product
    {
        $store = $this->resolveCurrentStore($actor);
        $product = $this->assertProductInStore($store, $product);

        if (! Gate::forUser($actor)->allows('archive', $product)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $product->status = ProductStatus::Archived;
        $product->save();

        return $product->refresh()->load(['category', 'images']);
    }

    /**
     * @return Collection<int, ProductCategory>
     */
    public function categoriesForActor(User $actor): Collection
    {
        $store = $this->resolveCurrentStore($actor);

        return ProductCategory::query()
            ->where('store_id', $store->id)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    private function assertProductInStore(Store $store, Product $product): Product
    {
        if ((int) $product->store_id !== (int) $store->id) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $product->loadMissing('category', 'store');
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function normalizeWritable(Store $store, array $input, ?Product $existing): array
    {
        $payload = [];

        if (array_key_exists('name', $input)) {
            $payload['name'] = trim((string) $input['name']);
            if ($payload['name'] === '') {
                throw ValidationException::withMessages(['name' => 'Product name is required.']);
            }
        } elseif ($existing === null) {
            throw ValidationException::withMessages(['name' => 'Product name is required.']);
        }

        if (array_key_exists('slug', $input) || isset($payload['name']) || $existing === null) {
            $providedSlug = array_key_exists('slug', $input) ? trim((string) $input['slug']) : '';
            $slugSource = $providedSlug !== ''
                ? $providedSlug
                : (string) ($payload['name'] ?? $existing?->name ?? '');
            $payload['slug'] = ProductSlug::uniqueForStore(
                $store,
                $slugSource,
                $existing?->id,
            );
        }

        foreach (['short_description', 'description'] as $field) {
            if (array_key_exists($field, $input)) {
                $value = $input[$field];
                $payload[$field] = $value === null || $value === '' ? null : (string) $value;
            }
        }

        if (array_key_exists('category_id', $input)) {
            $categoryId = $input['category_id'];
            if ($categoryId === null || $categoryId === '') {
                $payload['category_id'] = null;
            } else {
                $category = ProductCategory::query()
                    ->where('store_id', $store->id)
                    ->whereKey((int) $categoryId)
                    ->first();
                if ($category === null) {
                    throw ValidationException::withMessages([
                        'category_id' => 'Category not found in this store.',
                    ]);
                }
                $payload['category_id'] = $category->id;
            }
        }

        if (array_key_exists('product_type', $input) || $existing === null) {
            $payload['product_type'] = ProductType::from((string) ($input['product_type'] ?? ProductType::Physical->value));
        }

        if (array_key_exists('requires_shipping', $input)) {
            $payload['requires_shipping'] = (bool) $input['requires_shipping'];
        } elseif ($existing === null) {
            $type = $payload['product_type'] ?? ProductType::Physical;
            $payload['requires_shipping'] = $type !== ProductType::Digital;
        }

        if (array_key_exists('product_structure', $input) || $existing === null) {
            $payload['product_structure'] = ProductStructure::from(
                (string) ($input['product_structure'] ?? ProductStructure::Simple->value)
            );
        }

        $nextStructure = $payload['product_structure'] ?? $existing?->product_structure;
        if ($existing !== null
            && isset($payload['product_structure'])
            && $existing->product_structure === ProductStructure::Variable
            && $payload['product_structure'] === ProductStructure::Simple
        ) {
            $this->assertCanConvertVariableToSimple($existing);
        }

        if (array_key_exists('base_price', $input) || $existing === null) {
            $payload['base_price'] = $this->requireMinorUnits($input['base_price'] ?? null, 'base_price');
        }

        if (array_key_exists('compare_at_price', $input)) {
            $payload['compare_at_price'] = $input['compare_at_price'] === null || $input['compare_at_price'] === ''
                ? null
                : $this->requireMinorUnits($input['compare_at_price'], 'compare_at_price');
        }

        if (array_key_exists('currency', $input) || $existing === null) {
            $currency = strtoupper(trim((string) ($input['currency'] ?? 'IRR')));
            $payload['currency'] = $currency;
        }

        if ($nextStructure === ProductStructure::Variable) {
            // D-089: variable parents never keep a product-level SKU.
            $payload['sku'] = null;
        } elseif (array_key_exists('sku', $input)) {
            $sku = is_string($input['sku']) ? trim($input['sku']) : $input['sku'];
            $payload['sku'] = $sku === '' || $sku === null ? null : (string) $sku;
            if ($payload['sku'] !== null) {
                $this->assertSkuAvailable($store, $payload['sku'], $existing?->id);
            }
        }

        if (array_key_exists('stock_mode', $input) || $existing === null) {
            $payload['stock_mode'] = StockMode::from((string) ($input['stock_mode'] ?? StockMode::Finite->value));
        }

        $stockMode = $payload['stock_mode'] ?? $existing?->stock_mode;
        if (array_key_exists('stock_quantity', $input) || $existing === null) {
            if ($stockMode === StockMode::Unlimited) {
                $payload['stock_quantity'] = null;
            } else {
                $qty = $input['stock_quantity'] ?? 0;
                if (! is_numeric($qty) || (int) $qty < 0) {
                    throw ValidationException::withMessages([
                        'stock_quantity' => 'Stock quantity must be a non-negative integer.',
                    ]);
                }
                $payload['stock_quantity'] = (int) $qty;
            }
        } elseif (isset($payload['stock_mode']) && $payload['stock_mode'] === StockMode::Unlimited) {
            $payload['stock_quantity'] = null;
        }

        if (array_key_exists('sort_order', $input)) {
            $payload['sort_order'] = (int) $input['sort_order'];
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function assertCanCreateProduct(Store $store, array $payload): void
    {
        $count = Product::query()->where('store_id', $store->id)->count();
        $decision = $this->rules->evaluate(
            'product.max_products',
            new EvaluationContext(storeId: $store->id, proposedUsage: $count + 1),
        );
        if ($decision->denied()) {
            throw ValidationException::withMessages([
                'product' => 'Product limit reached for this store.',
            ]);
        }

        $this->assertTypeAndCurrency($store, $payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function assertTypeAndCurrency(Store $store, array $payload): void
    {
        $type = $payload['product_type'] ?? null;
        if ($type instanceof ProductType) {
            $ruleKey = $type === ProductType::Digital
                ? 'product.digital_enabled'
                : 'product.physical_enabled';
            $decision = $this->rules->evaluate($ruleKey, new EvaluationContext(storeId: $store->id));
            if ($decision->denied()) {
                throw ValidationException::withMessages([
                    'product_type' => 'This product type is not enabled.',
                ]);
            }
        }

        if (isset($payload['currency'])) {
            $currency = $payload['currency'];
            $decision = $this->rules->evaluate(
                'money.platform_currency_catalog',
                new EvaluationContext(storeId: $store->id, candidate: $currency),
            );
            if ($decision->denied()) {
                throw ValidationException::withMessages([
                    'currency' => 'The selected currency is not supported.',
                ]);
            }
        }
    }

    private function assertDigitalEntitlementIfNeeded(Store $store, ProductType $type): void
    {
        if ($type !== ProductType::Digital) {
            return;
        }

        $feature = Feature::query()->where('key', self::DIGITAL_FEATURE_KEY)->first();
        if ($feature === null) {
            return;
        }

        if (! $this->entitlements->isActive($store, self::DIGITAL_FEATURE_KEY)) {
            throw ValidationException::withMessages([
                'product_type' => 'Digital products require an active digital_delivery feature entitlement. Activate it first; it is not enabled automatically.',
            ]);
        }
    }

    private function assertCategoryLimit(Store $store): void
    {
        $count = ProductCategory::query()->where('store_id', $store->id)->count();
        $decision = $this->rules->evaluate(
            'product.max_categories',
            new EvaluationContext(storeId: $store->id, proposedUsage: $count + 1),
        );
        if ($decision->denied()) {
            throw ValidationException::withMessages([
                'category' => 'Category limit reached for this store.',
            ]);
        }
    }

    private function assertCategorySlugAvailable(Store $store, string $slug, ?int $ignoreId = null): void
    {
        $query = ProductCategory::query()->where('store_id', $store->id)->where('slug', $slug);
        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }
        if ($query->exists()) {
            throw ValidationException::withMessages(['slug' => 'This category slug is already taken.']);
        }
    }

    private function assertSkuAvailable(Store $store, string $sku, ?int $ignoreId = null): void
    {
        $query = Product::query()->where('store_id', $store->id)->where('sku', $sku);
        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }
        if ($query->exists()) {
            throw ValidationException::withMessages(['sku' => 'This SKU is already taken in this store.']);
        }

        if (ProductVariant::query()->where('store_id', $store->id)->where('sku', $sku)->exists()) {
            throw ValidationException::withMessages(['sku' => 'This SKU is already taken in this store.']);
        }
    }

    private function assertCanConvertVariableToSimple(Product $product): void
    {
        if ($product->options()->exists() || $product->variants()->exists()) {
            throw ValidationException::withMessages([
                'product_structure' => 'Remove all options and variants before converting to a simple product.',
            ]);
        }
    }

    private function assertVariablePublishReady(Product $product): void
    {
        if ($product->product_structure !== ProductStructure::Variable) {
            return;
        }

        $hasActive = $product->variants()
            ->where('status', VariantStatus::Active)
            ->exists();

        if (! $hasActive) {
            throw ValidationException::withMessages([
                'status' => 'Variable products require at least one active variant before publishing.',
            ]);
        }
    }

    private function requireMinorUnits(mixed $value, string $field): int
    {
        if (is_int($value) && $value >= 0) {
            return $value;
        }

        if (is_string($value) && $value !== '' && ctype_digit($value)) {
            return (int) $value;
        }

        throw ValidationException::withMessages([
            $field => 'Money must be an integer amount in minor units.',
        ]);
    }

    private function rethrowUnique(QueryException $e): void
    {
        $message = strtolower($e->getMessage());
        if (str_contains($message, 'slug')) {
            throw ValidationException::withMessages(['slug' => 'This product slug is already taken.']);
        }
        if (str_contains($message, 'sku')) {
            throw ValidationException::withMessages(['sku' => 'This SKU is already taken in this store.']);
        }
    }
}
