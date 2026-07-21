<?php

namespace App\Commerce;

use App\Enums\ProductStatus;
use App\Enums\ProductStructure;
use App\Enums\Role;
use App\Enums\StockMode;
use App\Enums\StoreStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Rules\BusinessRuleEngine;
use App\Rules\EvaluationContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Trusted store-scoped customer cart. Simple published products only; integer minor-unit snapshots.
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
            ->with(['items.product'])
            ->where('store_id', $store->id)
            ->where('customer_user_id', $customer->id)
            ->first();

        if ($cart === null) {
            $cart = $this->getOrCreateCart($customer, $store);
            $cart->load(['items.product']);
        }

        return $cart;
    }

    public function addItem(User $customer, Store $store, int $productId, int $quantity): Cart
    {
        $this->assertCanShop($customer, $store);
        $this->assertCheckoutNotBlocked($store);

        if ($quantity < 1) {
            throw ValidationException::withMessages([
                'quantity' => 'Quantity must be at least 1.',
            ]);
        }

        $product = $this->assertPurchasableProduct($store, $productId);
        $this->assertQuantityAvailable($product, $quantity);

        return DB::transaction(function () use ($customer, $store, $product, $quantity): Cart {
            $cart = $this->getOrCreateCart($customer, $store);
            $cart = Cart::query()->whereKey($cart->id)->lockForUpdate()->firstOrFail();

            $existing = CartItem::query()
                ->where('cart_id', $cart->id)
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->first();

            $newQty = $existing !== null ? $existing->quantity + $quantity : $quantity;
            $this->assertQuantityAvailable($product, $newQty);
            $this->assertCurrencyCompatible($cart, $product->currency);

            $snapshotPrice = (int) $product->base_price;

            if ($existing !== null) {
                $existing->quantity = $newQty;
                $existing->unit_price = $snapshotPrice;
                $existing->currency = $product->currency;
                $existing->product_name = $product->name;
                $existing->save();
            } else {
                CartItem::query()->create([
                    'cart_id' => $cart->id,
                    'product_id' => $product->id,
                    'quantity' => $newQty,
                    'unit_price' => $snapshotPrice,
                    'currency' => $product->currency,
                    'product_name' => $product->name,
                ]);
            }

            if ($cart->currency === null) {
                $cart->currency = $product->currency;
                $cart->save();
            }

            return $cart->refresh()->load(['items.product']);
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

            $product = $this->assertPurchasableProduct($store, (int) $item->product_id);
            $this->assertQuantityAvailable($product, $quantity);

            $item->quantity = $quantity;
            $item->unit_price = (int) $product->base_price;
            $item->currency = $product->currency;
            $item->product_name = $product->name;
            $item->save();

            return $cart->refresh()->load(['items.product']);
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

            return $cart->refresh()->load(['items.product']);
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

            return $cart->refresh()->load(['items.product']);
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
     * Re-validate a product line for cart/checkout (published simple + stock).
     */
    public function assertLinePurchasable(Store $store, int $productId, int $quantity): Product
    {
        $product = $this->assertPurchasableProduct($store, $productId);
        $this->assertQuantityAvailable($product, $quantity);

        return $product;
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

    private function assertPurchasableProduct(Store $store, int $productId): Product
    {
        $product = Product::query()
            ->where('store_id', $store->id)
            ->whereKey($productId)
            ->first();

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

        if ($product->product_structure !== ProductStructure::Simple) {
            throw ValidationException::withMessages([
                'product_id' => 'Only simple products are supported in V1 cart foundation.',
            ]);
        }

        return $product;
    }

    private function assertQuantityAvailable(Product $product, int $quantity): void
    {
        if ($quantity < 1) {
            throw ValidationException::withMessages([
                'quantity' => 'Quantity must be at least 1.',
            ]);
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

    private function assertCurrencyCompatible(Cart $cart, string $currency): void
    {
        if ($cart->currency !== null && $cart->currency !== $currency) {
            throw ValidationException::withMessages([
                'currency' => 'Cart items must share a single currency.',
            ]);
        }
    }
}
