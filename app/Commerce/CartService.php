<?php

namespace App\Commerce;

use App\Enums\ProductStatus;
use App\Enums\ProductStructure;
use App\Enums\Role;
use App\Enums\StockMode;
use App\Enums\StoreStatus;
use App\Enums\VariantStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use App\Rules\BusinessRuleEngine;
use App\Rules\EvaluationContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Trusted store-scoped customer cart. Simple + variable lines; integer minor-unit snapshots.
 */
final class CartService
{
    public function __construct(
        private readonly BusinessRuleEngine $rules,
    ) {}

    public function resolveStoreForCustomer(User $customer, int $storeId): Store
    {
        if (! $customer->hasRole(Role::Customer)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $store = Store::query()->find($storeId);
        if ($store === null || ! Gate::forUser($customer)->allows('shop', [Cart::class, $store])) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $store;
    }

    public function getOrCreateCart(User $customer, Store $store): Cart
    {
        $this->assertCanShop($customer, $store);

        return Cart::query()->firstOrCreate(
            [
                'store_id' => $store->id,
                'customer_user_id' => $customer->id,
            ],
            ['currency' => null],
        );
    }

    public function getCart(User $customer, Store $store): Cart
    {
        $this->assertCanShop($customer, $store);

        $cart = Cart::query()
            ->with(['items.product', 'items.variant.optionValues.option'])
            ->where('store_id', $store->id)
            ->where('customer_user_id', $customer->id)
            ->first();

        if ($cart === null) {
            $cart = $this->getOrCreateCart($customer, $store);
            $cart->load(['items.product', 'items.variant.optionValues.option']);
        }

        return $cart;
    }

    public function addItem(
        User $customer,
        Store $store,
        int $productId,
        int $quantity,
        ?int $variantId = null,
    ): Cart {
        $this->assertCanShop($customer, $store);
        $this->assertCheckoutNotBlocked($store);

        if ($quantity < 1) {
            throw ValidationException::withMessages([
                'quantity' => 'Quantity must be at least 1.',
            ]);
        }

        $line = $this->resolvePurchasableLine($store, $productId, $variantId, lock: false);
        $this->assertQuantityAvailableForLine($line['product'], $line['variant'], $quantity);

        return DB::transaction(function () use ($customer, $store, $line, $quantity): Cart {
            $cart = $this->getOrCreateCart($customer, $store);
            $cart = Cart::query()->whereKey($cart->id)->lockForUpdate()->firstOrFail();

            $product = $line['product'];
            $variant = $line['variant'];
            $existing = $this->findExistingLine($cart->id, (int) $product->id, $variant?->id);

            $newQty = $existing !== null ? $existing->quantity + $quantity : $quantity;
            $this->assertQuantityAvailableForLine($product, $variant, $newQty);
            $this->assertCurrencyCompatible($cart, $variant?->currency ?? $product->currency);

            $snapshotPrice = $variant !== null
                ? (int) $variant->price
                : (int) $product->base_price;

            if ($existing !== null) {
                $existing->quantity = $newQty;
                $existing->unit_price = $snapshotPrice;
                $existing->currency = $variant?->currency ?? $product->currency;
                $existing->product_name = $product->name;
                $existing->variant_id = $variant?->id;
                $existing->save();
            } else {
                CartItem::query()->create([
                    'cart_id' => $cart->id,
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'quantity' => $newQty,
                    'unit_price' => $snapshotPrice,
                    'currency' => $variant?->currency ?? $product->currency,
                    'product_name' => $product->name,
                ]);
            }

            if ($cart->currency === null) {
                $cart->currency = $variant?->currency ?? $product->currency;
                $cart->save();
            }

            return $cart->refresh()->load(['items.product', 'items.variant.optionValues.option']);
        });
    }

    public function updateItemQuantity(User $customer, Store $store, int $cartItemId, int $quantity): Cart
    {
        $this->assertCanShop($customer, $store);
        $this->assertCheckoutNotBlocked($store);

        if ($quantity < 1) {
            throw ValidationException::withMessages([
                'quantity' => 'Quantity must be at least 1.',
            ]);
        }

        return DB::transaction(function () use ($customer, $store, $cartItemId, $quantity): Cart {
            $cart = $this->getCart($customer, $store);
            $item = CartItem::query()
                ->where('cart_id', $cart->id)
                ->whereKey($cartItemId)
                ->lockForUpdate()
                ->first();

            if ($item === null) {
                throw ValidationException::withMessages([
                    'cart_item' => 'Cart item not found.',
                ]);
            }

            $line = $this->resolvePurchasableLine(
                $store,
                (int) $item->product_id,
                $item->variant_id !== null ? (int) $item->variant_id : null,
                lock: true,
            );
            $this->assertQuantityAvailableForLine($line['product'], $line['variant'], $quantity);

            $item->quantity = $quantity;
            $item->unit_price = $line['variant'] !== null
                ? (int) $line['variant']->price
                : (int) $line['product']->base_price;
            $item->currency = $line['variant']?->currency ?? $line['product']->currency;
            $item->product_name = $line['product']->name;
            $item->save();

            return $cart->refresh()->load(['items.product', 'items.variant.optionValues.option']);
        });
    }

    public function removeItem(User $customer, Store $store, int $cartItemId): Cart
    {
        $this->assertCanShop($customer, $store);

        return DB::transaction(function () use ($customer, $store, $cartItemId): Cart {
            $cart = $this->getCart($customer, $store);
            $item = CartItem::query()
                ->where('cart_id', $cart->id)
                ->whereKey($cartItemId)
                ->first();

            if ($item === null) {
                throw ValidationException::withMessages([
                    'cart_item' => 'Cart item not found.',
                ]);
            }

            $item->delete();

            if (! $cart->items()->exists()) {
                $cart->currency = null;
                $cart->save();
            }

            return $cart->refresh()->load(['items.product', 'items.variant.optionValues.option']);
        });
    }

    public function clear(User $customer, Store $store): Cart
    {
        $this->assertCanShop($customer, $store);

        return DB::transaction(function () use ($customer, $store): Cart {
            $cart = $this->getCart($customer, $store);
            CartItem::query()->where('cart_id', $cart->id)->delete();
            $cart->currency = null;
            $cart->save();

            return $cart->refresh()->load(['items.product', 'items.variant.optionValues.option']);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(User $customer, Store $store): array
    {
        $cart = $this->getCart($customer, $store);

        return $cart->toPayload();
    }

    /**
     * Re-validate a product line for cart/checkout (published + stock).
     *
     * @return array{product: Product, variant: ?ProductVariant}
     */
    public function assertLinePurchasable(
        Store $store,
        int $productId,
        int $quantity,
        ?int $variantId = null,
    ): array {
        $line = $this->resolvePurchasableLine($store, $productId, $variantId, lock: false);
        $this->assertQuantityAvailableForLine($line['product'], $line['variant'], $quantity);

        return $line;
    }

    /**
     * Checkout-safe purchasable check with row lock (call inside an open transaction).
     *
     * @return array{product: Product, variant: ?ProductVariant}
     */
    public function assertLinePurchasableLocked(
        Store $store,
        int $productId,
        int $quantity,
        ?int $variantId = null,
    ): array {
        $line = $this->resolvePurchasableLine($store, $productId, $variantId, lock: true);
        $this->assertQuantityAvailableForLine($line['product'], $line['variant'], $quantity);

        return $line;
    }

    /**
     * @return list<array{name: string, value: string}>
     */
    public function variantOptionsSnapshot(?ProductVariant $variant): array
    {
        if ($variant === null) {
            return [];
        }

        $variant->loadMissing('optionValues.option');

        return $variant->optionValues
            ->sortBy(fn ($value) => [(int) $value->product_option_id, (int) $value->id])
            ->map(fn ($value) => [
                'name' => (string) ($value->option?->name ?? ''),
                'value' => (string) $value->value,
            ])
            ->values()
            ->all();
    }

    /**
     * Decrement finite stock once. Unlimited/manual are left unchanged.
     */
    public function decrementFiniteStock(Product $product, int $quantity, ?ProductVariant $variant = null): void
    {
        if ($variant !== null) {
            $this->decrementVariantFiniteStock($variant, $quantity);

            return;
        }

        if ($product->stock_mode !== StockMode::Finite) {
            return;
        }

        $available = $product->stock_quantity;
        if ($available === null || $quantity > $available) {
            throw ValidationException::withMessages([
                'quantity' => 'Requested quantity exceeds available stock.',
            ]);
        }

        $product->stock_quantity = $available - $quantity;
        $product->save();
    }

    /**
     * Restore finite stock once. Unlimited/manual unchanged.
     */
    public function restoreFiniteStock(Product $product, int $quantity, ?ProductVariant $variant = null): void
    {
        if ($variant !== null) {
            $this->restoreVariantFiniteStock($variant, $quantity);

            return;
        }

        if ($product->stock_mode !== StockMode::Finite || $quantity < 1) {
            return;
        }

        $current = $product->stock_quantity ?? 0;
        $product->stock_quantity = $current + $quantity;
        $product->save();
    }

    private function decrementVariantFiniteStock(ProductVariant $variant, int $quantity): void
    {
        if ($variant->stock_mode !== StockMode::Finite) {
            return;
        }

        $available = $variant->stock_quantity;
        if ($available === null || $quantity > $available) {
            throw ValidationException::withMessages([
                'quantity' => 'Requested quantity exceeds available stock.',
            ]);
        }

        $variant->stock_quantity = $available - $quantity;
        $variant->save();
    }

    private function restoreVariantFiniteStock(ProductVariant $variant, int $quantity): void
    {
        if ($variant->stock_mode !== StockMode::Finite || $quantity < 1) {
            return;
        }

        $current = $variant->stock_quantity ?? 0;
        $variant->stock_quantity = $current + $quantity;
        $variant->save();
    }

    private function findExistingLine(int $cartId, int $productId, ?int $variantId): ?CartItem
    {
        $query = CartItem::query()
            ->where('cart_id', $cartId)
            ->lockForUpdate();

        if ($variantId !== null) {
            return $query->where('variant_id', $variantId)->first();
        }

        return $query
            ->where('product_id', $productId)
            ->whereNull('variant_id')
            ->first();
    }

    /**
     * @return array{product: Product, variant: ?ProductVariant}
     */
    private function resolvePurchasableLine(
        Store $store,
        int $productId,
        ?int $variantId,
        bool $lock,
    ): array {
        $productQuery = Product::query()
            ->where('store_id', $store->id)
            ->whereKey($productId);
        if ($lock) {
            $productQuery->lockForUpdate();
        }
        $product = $productQuery->first();

        if ($product === null) {
            throw ValidationException::withMessages([
                'product_id' => 'Product not found in this store.',
            ]);
        }

        if ($product->status !== ProductStatus::Published) {
            throw ValidationException::withMessages([
                'product_id' => 'Only published products can be added to the cart.',
            ]);
        }

        if ($product->product_structure === ProductStructure::Simple) {
            if ($variantId !== null) {
                throw ValidationException::withMessages([
                    'variant_id' => 'Simple products cannot be purchased with a variant.',
                ]);
            }

            return ['product' => $product, 'variant' => null];
        }

        if ($product->product_structure !== ProductStructure::Variable) {
            throw ValidationException::withMessages([
                'product_id' => 'Unsupported product structure.',
            ]);
        }

        if ($variantId === null) {
            throw ValidationException::withMessages([
                'variant_id' => 'A variant is required for variable products.',
            ]);
        }

        $variantQuery = ProductVariant::query()
            ->where('store_id', $store->id)
            ->where('product_id', $product->id)
            ->whereKey($variantId)
            ->with(['optionValues.option']);
        if ($lock) {
            $variantQuery->lockForUpdate();
        }
        $variant = $variantQuery->first();

        if ($variant === null) {
            throw ValidationException::withMessages([
                'variant_id' => 'Variant not found for this product.',
            ]);
        }

        if ($variant->status !== VariantStatus::Active) {
            throw ValidationException::withMessages([
                'variant_id' => 'Only active variants can be purchased.',
            ]);
        }

        if (strtoupper((string) $variant->currency) !== strtoupper((string) $product->currency)) {
            throw ValidationException::withMessages([
                'currency' => 'Variant currency must match the product currency.',
            ]);
        }

        $optionCount = $product->options()->count();
        if ($optionCount < 1 || $variant->optionValues->count() !== $optionCount) {
            throw ValidationException::withMessages([
                'variant_id' => 'Variant is missing a complete option combination.',
            ]);
        }

        return ['product' => $product, 'variant' => $variant];
    }

    private function assertQuantityAvailableForLine(
        Product $product,
        ?ProductVariant $variant,
        int $quantity,
    ): void {
        if ($quantity < 1) {
            throw ValidationException::withMessages([
                'quantity' => 'Quantity must be at least 1.',
            ]);
        }

        if ($variant !== null) {
            if ($variant->stock_mode === StockMode::Unlimited) {
                return;
            }

            $available = $variant->stock_quantity;
            if ($available === null || $quantity > $available) {
                throw ValidationException::withMessages([
                    'quantity' => 'Requested quantity exceeds available stock.',
                ]);
            }

            return;
        }

        if ($product->stock_mode === StockMode::Unlimited) {
            return;
        }

        $available = $product->stock_quantity;
        if ($available === null || $quantity > $available) {
            throw ValidationException::withMessages([
                'quantity' => 'Requested quantity exceeds available stock.',
            ]);
        }
    }

    private function assertCanShop(User $customer, Store $store): void
    {
        if (! Gate::forUser($customer)->allows('shop', [Cart::class, $store])) {
            throw new AuthorizationException('This action is unauthorized.');
        }
    }

    private function assertCheckoutNotBlocked(Store $store): void
    {
        if ($store->status !== StoreStatus::Suspended) {
            return;
        }

        $decision = $this->rules->evaluate(
            'store.suspend_blocks_checkout',
            new EvaluationContext(storeId: $store->id),
        );

        if ($decision->allowed()) {
            throw ValidationException::withMessages([
                'store' => 'Checkout is blocked while this store is suspended.',
            ]);
        }
    }

    private function assertCurrencyCompatible(Cart $cart, string $currency): void
    {
        if ($cart->currency !== null && $cart->currency !== $currency) {
            throw ValidationException::withMessages([
                'currency' => 'Cart items must share a single currency.',
            ]);
        }
    }
}
