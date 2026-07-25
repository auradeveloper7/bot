<?php

namespace App\Catalog;

use App\Enums\ProductStatus;
use App\Enums\ProductStructure;
use App\Enums\StockMode;
use App\Enums\VariantStatus;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionValue;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use App\Rules\BusinessRuleEngine;
use App\Rules\EvaluationContext;
use App\Tenancy\CurrentStoreResolver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Trusted variant-domain operations for variable products (D-086–D-101).
 * Cart/storefront purchase paths remain simple-only until later phases.
 */
final class ProductVariantService
{
    public const MAX_OPTIONS_PER_PRODUCT = 3;

    public function __construct(
        private readonly CurrentStoreResolver $stores,
        private readonly BusinessRuleEngine $rules,
    ) {}

    /**
     * @return array{
     *     product_id: int,
     *     product_structure: string,
     *     options: list<array<string, mixed>>,
     *     variants: list<array<string, mixed>>
     * }
     */
    public function configurationFor(User $actor, Product $product): array
    {
        $product = $this->authorizeProduct($actor, $product, 'view');

        $product->load([
            'options.values',
            'variants.optionValues.option',
        ]);

        return [
            'product_id' => $product->id,
            'product_structure' => $product->product_structure?->value,
            'options' => $product->options->map->toPayload()->values()->all(),
            'variants' => $product->variants->map->toPayload()->values()->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function createOption(User $actor, Product $product, array $input): ProductOption
    {
        $product = $this->authorizeProduct($actor, $product, 'manageVariants');
        $this->assertVariableProduct($product);
        $this->assertNotArchived($product);

        $name = $this->requireNonEmptyString($input['name'] ?? null, 'name');
        $sortOrder = (int) ($input['sort_order'] ?? 0);

        if ($product->options()->count() >= self::MAX_OPTIONS_PER_PRODUCT) {
            throw ValidationException::withMessages([
                'name' => 'A product may have at most '.self::MAX_OPTIONS_PER_PRODUCT.' options.',
            ]);
        }

        try {
            return ProductOption::query()->create([
                'store_id' => $product->store_id,
                'product_id' => $product->id,
                'name' => $name,
                'sort_order' => $sortOrder,
            ])->load('values');
        } catch (QueryException $e) {
            $this->rethrowUnique($e, 'name', 'This option name already exists on this product.');
            throw $e;
        }
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function updateOption(User $actor, Product $product, ProductOption $option, array $input): ProductOption
    {
        $product = $this->authorizeProduct($actor, $product, 'manageVariants');
        $option = $this->assertOptionOnProduct($product, $option);
        $this->assertNotArchived($product);

        if (array_key_exists('name', $input)) {
            $option->name = $this->requireNonEmptyString($input['name'], 'name');
        }
        if (array_key_exists('sort_order', $input)) {
            $option->sort_order = (int) $input['sort_order'];
        }

        try {
            $option->save();
        } catch (QueryException $e) {
            $this->rethrowUnique($e, 'name', 'This option name already exists on this product.');
            throw $e;
        }

        return $option->refresh()->load('values');
    }

    public function deleteOption(User $actor, Product $product, ProductOption $option): void
    {
        $product = $this->authorizeProduct($actor, $product, 'manageVariants');
        $option = $this->assertOptionOnProduct($product, $option);
        $this->assertNotArchived($product);

        $valueIds = $option->values()->pluck('id');
        if ($valueIds->isNotEmpty()) {
            $inUse = DB::table('product_variant_option_values')
                ->whereIn('product_option_value_id', $valueIds)
                ->exists();
            if ($inUse) {
                throw ValidationException::withMessages([
                    'option' => 'Cannot delete an option that is used by existing variants.',
                ]);
            }
        }

        $option->delete();
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function createOptionValue(User $actor, Product $product, ProductOption $option, array $input): ProductOptionValue
    {
        $product = $this->authorizeProduct($actor, $product, 'manageVariants');
        $option = $this->assertOptionOnProduct($product, $option);
        $this->assertNotArchived($product);

        $value = $this->requireNonEmptyString($input['value'] ?? null, 'value');
        $sortOrder = (int) ($input['sort_order'] ?? 0);

        try {
            return ProductOptionValue::query()->create([
                'store_id' => $product->store_id,
                'product_option_id' => $option->id,
                'value' => $value,
                'sort_order' => $sortOrder,
            ]);
        } catch (QueryException $e) {
            $this->rethrowUnique($e, 'value', 'This option value already exists.');
            throw $e;
        }
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function updateOptionValue(
        User $actor,
        Product $product,
        ProductOption $option,
        ProductOptionValue $value,
        array $input,
    ): ProductOptionValue {
        $product = $this->authorizeProduct($actor, $product, 'manageVariants');
        $option = $this->assertOptionOnProduct($product, $option);
        $value = $this->assertValueOnOption($product, $option, $value);
        $this->assertNotArchived($product);

        if (array_key_exists('value', $input)) {
            $value->value = $this->requireNonEmptyString($input['value'], 'value');
        }
        if (array_key_exists('sort_order', $input)) {
            $value->sort_order = (int) $input['sort_order'];
        }

        try {
            $value->save();
        } catch (QueryException $e) {
            $this->rethrowUnique($e, 'value', 'This option value already exists.');
            throw $e;
        }

        return $value->refresh();
    }

    public function deleteOptionValue(
        User $actor,
        Product $product,
        ProductOption $option,
        ProductOptionValue $value,
    ): void {
        $product = $this->authorizeProduct($actor, $product, 'manageVariants');
        $option = $this->assertOptionOnProduct($product, $option);
        $value = $this->assertValueOnOption($product, $option, $value);
        $this->assertNotArchived($product);

        $inUse = DB::table('product_variant_option_values')
            ->where('product_option_value_id', $value->id)
            ->exists();
        if ($inUse) {
            throw ValidationException::withMessages([
                'value' => 'Cannot delete an option value that is used by existing variants.',
            ]);
        }

        $value->delete();
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function createVariant(User $actor, Product $product, array $input): ProductVariant
    {
        $product = $this->authorizeProduct($actor, $product, 'manageVariants');
        $this->assertVariableProduct($product);
        $this->assertNotArchived($product);
        $this->assertVariantLimit($product);

        $optionValueIds = $this->normalizeOptionValueIds($input['option_value_ids'] ?? null);
        $values = $this->resolveCombinationValues($product, $optionValueIds);
        $this->assertCombinationUnique($product, $optionValueIds, null);

        $payload = $this->normalizeVariantWritable($product, $input, null);

        try {
            return DB::transaction(function () use ($product, $payload, $values) {
                $variant = ProductVariant::query()->create(array_merge($payload, [
                    'store_id' => $product->store_id,
                    'product_id' => $product->id,
                ]));
                $variant->optionValues()->sync($values->pluck('id')->all());

                return $variant->load(['optionValues.option']);
            });
        } catch (QueryException $e) {
            $this->rethrowUnique($e, 'sku', 'This SKU is already taken in this store.');
            throw $e;
        }
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function updateVariant(User $actor, Product $product, ProductVariant $variant, array $input): ProductVariant
    {
        $product = $this->authorizeProduct($actor, $product, 'manageVariants');
        $variant = $this->assertVariantOnProduct($product, $variant);
        $this->assertNotArchived($product);

        if (array_key_exists('option_value_ids', $input)) {
            $optionValueIds = $this->normalizeOptionValueIds($input['option_value_ids']);
            $values = $this->resolveCombinationValues($product, $optionValueIds);
            $this->assertCombinationUnique($product, $optionValueIds, $variant->id);
        } else {
            $values = null;
        }

        $payload = $this->normalizeVariantWritable($product, $input, $variant);

        if (isset($payload['status'])
            && $payload['status'] === VariantStatus::Disabled
            && $variant->isActive()
        ) {
            $this->assertCanDisableOrDeleteActiveVariant($product, $variant);
        }

        try {
            return DB::transaction(function () use ($variant, $payload, $values) {
                $variant->fill($payload);
                $variant->save();

                if ($values !== null) {
                    $variant->optionValues()->sync($values->pluck('id')->all());
                }

                return $variant->refresh()->load(['optionValues.option']);
            });
        } catch (QueryException $e) {
            $this->rethrowUnique($e, 'sku', 'This SKU is already taken in this store.');
            throw $e;
        }
    }

    public function deleteVariant(User $actor, Product $product, ProductVariant $variant): void
    {
        $product = $this->authorizeProduct($actor, $product, 'manageVariants');
        $variant = $this->assertVariantOnProduct($product, $variant);
        $this->assertNotArchived($product);

        if ($variant->isActive()) {
            $this->assertCanDisableOrDeleteActiveVariant($product, $variant);
        }

        $variant->delete();
    }

    /**
     * @param  list<int>  $optionValueIds
     */
    public function syncVariantOptionValues(
        User $actor,
        Product $product,
        ProductVariant $variant,
        array $optionValueIds,
    ): ProductVariant {
        return $this->updateVariant($actor, $product, $variant, [
            'option_value_ids' => $optionValueIds,
        ]);
    }

    public function assertProductInActorStore(User $actor, Product $product): Product
    {
        return $this->authorizeProduct($actor, $product, 'view');
    }

    private function authorizeProduct(User $actor, Product $product, string $ability): Product
    {
        $store = $this->resolveStore($actor);

        if ((int) $product->store_id !== (int) $store->id) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $allowed = $ability === 'view'
            ? Gate::forUser($actor)->allows('view', $product)
            : Gate::forUser($actor)->allows('manageVariants', $product);

        if (! $allowed) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $product->loadMissing('store');
    }

    private function resolveStore(User $actor): Store
    {
        $store = $this->stores->resolve($actor);
        if ($store === null) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $store;
    }

    private function assertVariableProduct(Product $product): void
    {
        if ($product->product_structure !== ProductStructure::Variable) {
            throw ValidationException::withMessages([
                'product' => 'Options and variants are only allowed on variable products.',
            ]);
        }
    }

    private function assertNotArchived(Product $product): void
    {
        if ($product->status === ProductStatus::Archived) {
            throw ValidationException::withMessages([
                'product' => 'Archived products cannot be edited.',
            ]);
        }
    }

    private function assertOptionOnProduct(Product $product, ProductOption $option): ProductOption
    {
        if ((int) $option->product_id !== (int) $product->id
            || (int) $option->store_id !== (int) $product->store_id
        ) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $option;
    }

    private function assertValueOnOption(
        Product $product,
        ProductOption $option,
        ProductOptionValue $value,
    ): ProductOptionValue {
        if ((int) $value->product_option_id !== (int) $option->id
            || (int) $value->store_id !== (int) $product->store_id
        ) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $value;
    }

    private function assertVariantOnProduct(Product $product, ProductVariant $variant): ProductVariant
    {
        if ((int) $variant->product_id !== (int) $product->id
            || (int) $variant->store_id !== (int) $product->store_id
        ) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $variant;
    }

    private function assertVariantLimit(Product $product): void
    {
        $count = $product->variants()->count();
        $decision = $this->rules->evaluate(
            'product.max_variants_per_product',
            new EvaluationContext(storeId: (int) $product->store_id, proposedUsage: $count + 1),
        );

        if ($decision->denied()) {
            throw ValidationException::withMessages([
                'variant' => 'Variant limit reached for this product.',
            ]);
        }
    }

    private function assertCanDisableOrDeleteActiveVariant(Product $product, ProductVariant $variant): void
    {
        if ($product->status !== ProductStatus::Published) {
            return;
        }

        $otherActive = $product->variants()
            ->where('status', VariantStatus::Active)
            ->whereKeyNot($variant->id)
            ->exists();

        if (! $otherActive) {
            throw ValidationException::withMessages([
                'status' => 'Published variable products require at least one active variant.',
            ]);
        }
    }

    /**
     * @return list<int>
     */
    private function normalizeOptionValueIds(mixed $raw): array
    {
        if (! is_array($raw) || $raw === []) {
            throw ValidationException::withMessages([
                'option_value_ids' => 'A complete option value combination is required.',
            ]);
        }

        $ids = [];
        foreach ($raw as $id) {
            if (! is_numeric($id) || (int) $id < 1) {
                throw ValidationException::withMessages([
                    'option_value_ids' => 'Option value ids must be positive integers.',
                ]);
            }
            $ids[] = (int) $id;
        }

        $unique = array_values(array_unique($ids));
        if (count($unique) !== count($ids)) {
            throw ValidationException::withMessages([
                'option_value_ids' => 'Duplicate option values are not allowed in a combination.',
            ]);
        }

        sort($unique);

        return $unique;
    }

    /**
     * @param  list<int>  $optionValueIds
     * @return Collection<int, ProductOptionValue>
     */
    private function resolveCombinationValues(Product $product, array $optionValueIds): Collection
    {
        $options = $product->options()->with('values')->orderBy('id')->get();
        if ($options->isEmpty()) {
            throw ValidationException::withMessages([
                'option_value_ids' => 'Create product options before creating variants.',
            ]);
        }

        if (count($optionValueIds) !== $options->count()) {
            throw ValidationException::withMessages([
                'option_value_ids' => 'Each variant must include exactly one value for every product option.',
            ]);
        }

        $values = ProductOptionValue::query()
            ->where('store_id', $product->store_id)
            ->whereIn('id', $optionValueIds)
            ->with('option')
            ->get();

        if ($values->count() !== count($optionValueIds)) {
            throw ValidationException::withMessages([
                'option_value_ids' => 'One or more option values were not found in this store.',
            ]);
        }

        $coveredOptionIds = [];
        foreach ($values as $value) {
            $option = $value->option;
            if ($option === null
                || (int) $option->product_id !== (int) $product->id
                || (int) $option->store_id !== (int) $product->store_id
            ) {
                throw ValidationException::withMessages([
                    'option_value_ids' => 'Option values must belong to this product.',
                ]);
            }

            $optionId = (int) $option->id;
            if (isset($coveredOptionIds[$optionId])) {
                throw ValidationException::withMessages([
                    'option_value_ids' => 'Each variant must include exactly one value per option.',
                ]);
            }
            $coveredOptionIds[$optionId] = true;
        }

        foreach ($options as $option) {
            if (! isset($coveredOptionIds[(int) $option->id])) {
                throw ValidationException::withMessages([
                    'option_value_ids' => 'Each variant must include exactly one value for every product option.',
                ]);
            }
        }

        return $values;
    }

    /**
     * @param  list<int>  $optionValueIds
     */
    private function assertCombinationUnique(Product $product, array $optionValueIds, ?int $ignoreVariantId): void
    {
        $variants = ProductVariant::query()
            ->where('product_id', $product->id)
            ->when($ignoreVariantId !== null, fn ($q) => $q->whereKeyNot($ignoreVariantId))
            ->with('optionValues')
            ->get();

        $target = $optionValueIds;
        sort($target);

        foreach ($variants as $existing) {
            $ids = $existing->optionValues->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
            if ($ids === $target) {
                throw ValidationException::withMessages([
                    'option_value_ids' => 'This option combination already exists on another variant.',
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function normalizeVariantWritable(Product $product, array $input, ?ProductVariant $existing): array
    {
        $payload = [
            'currency' => $product->currency,
        ];

        if (array_key_exists('currency', $input) && $input['currency'] !== null && $input['currency'] !== '') {
            $incoming = strtoupper(trim((string) $input['currency']));
            if ($incoming !== strtoupper((string) $product->currency)) {
                throw ValidationException::withMessages([
                    'currency' => 'Variant currency must match the parent product currency.',
                ]);
            }
        }

        if (array_key_exists('price', $input) || $existing === null) {
            $payload['price'] = $this->requireMinorUnits($input['price'] ?? null, 'price');
        }

        if (array_key_exists('compare_at_price', $input)) {
            $payload['compare_at_price'] = $input['compare_at_price'] === null || $input['compare_at_price'] === ''
                ? null
                : $this->requireMinorUnits($input['compare_at_price'], 'compare_at_price');
        }

        if (array_key_exists('sku', $input) || $existing === null) {
            $sku = $input['sku'] ?? null;
            $sku = is_string($sku) ? trim($sku) : $sku;
            $payload['sku'] = $sku === '' || $sku === null ? null : (string) $sku;
            if ($payload['sku'] !== null) {
                $this->assertSkuAvailable((int) $product->store_id, $payload['sku'], $existing?->id);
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

        if (array_key_exists('status', $input) || $existing === null) {
            $payload['status'] = VariantStatus::from((string) ($input['status'] ?? VariantStatus::Active->value));
        }

        if (array_key_exists('sort_order', $input)) {
            $payload['sort_order'] = (int) $input['sort_order'];
        } elseif ($existing === null) {
            $payload['sort_order'] = 0;
        }

        return $payload;
    }

    private function assertSkuAvailable(int $storeId, string $sku, ?int $ignoreVariantId): void
    {
        $productHit = Product::query()
            ->where('store_id', $storeId)
            ->where('sku', $sku)
            ->exists();
        if ($productHit) {
            throw ValidationException::withMessages([
                'sku' => 'This SKU is already taken in this store.',
            ]);
        }

        $variantQuery = ProductVariant::query()
            ->where('store_id', $storeId)
            ->where('sku', $sku);
        if ($ignoreVariantId !== null) {
            $variantQuery->whereKeyNot($ignoreVariantId);
        }
        if ($variantQuery->exists()) {
            throw ValidationException::withMessages([
                'sku' => 'This SKU is already taken in this store.',
            ]);
        }
    }

    private function requireNonEmptyString(mixed $value, string $field): string
    {
        $text = is_string($value) ? trim($value) : '';
        if ($text === '') {
            throw ValidationException::withMessages([
                $field => ucfirst($field).' is required.',
            ]);
        }

        return $text;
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

    private function rethrowUnique(QueryException $e, string $field, string $message): void
    {
        $haystack = strtolower($e->getMessage());
        if (str_contains($haystack, 'unique') || str_contains($haystack, $field)) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }
}
