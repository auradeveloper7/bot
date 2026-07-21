<?php

namespace App\Http\Controllers;

use App\Commerce\CartService;
use App\Commerce\OrderService;
use App\Http\Requests\AddCartItemRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\Store;
use App\Shipping\ShippingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerCartController extends Controller
{
    public function __construct(
        private readonly CartService $carts,
        private readonly OrderService $orders,
        private readonly ShippingService $shipping,
    ) {}

    public function show(Request $request, Store $store): Response
    {
        $resolved = $this->carts->resolveStoreForCustomer($request->user(), $store->id);
        $this->authorize('shop', [Cart::class, $resolved]);

        $summary = $this->carts->summary($request->user(), $resolved);

        return Inertia::render('Cart/Show', [
            'store' => [
                'id' => $resolved->id,
                'name' => $resolved->name,
                'slug' => $resolved->slug,
            ],
            'cart' => $summary,
            'status' => session('status'),
        ]);
    }

    public function addItem(AddCartItemRequest $request, Store $store): RedirectResponse
    {
        $resolved = $this->carts->resolveStoreForCustomer($request->user(), $store->id);
        $this->authorize('shop', [Cart::class, $resolved]);

        $this->carts->addItem(
            $request->user(),
            $resolved,
            (int) $request->validated('product_id'),
            (int) $request->validated('quantity'),
        );

        return redirect()
            ->route('customer.cart.show', $resolved)
            ->with('status', 'Item added to cart.');
    }

    public function updateItem(UpdateCartItemRequest $request, Store $store, CartItem $item): RedirectResponse
    {
        $resolved = $this->carts->resolveStoreForCustomer($request->user(), $store->id);
        $cart = $this->carts->getCart($request->user(), $resolved);
        $this->authorize('update', $cart);

        $this->carts->updateItemQuantity(
            $request->user(),
            $resolved,
            $item->id,
            (int) $request->validated('quantity'),
        );

        return redirect()
            ->route('customer.cart.show', $resolved)
            ->with('status', 'Cart updated.');
    }

    public function removeItem(Request $request, Store $store, CartItem $item): RedirectResponse
    {
        $resolved = $this->carts->resolveStoreForCustomer($request->user(), $store->id);
        $cart = $this->carts->getCart($request->user(), $resolved);
        $this->authorize('update', $cart);

        $this->carts->removeItem($request->user(), $resolved, $item->id);

        return redirect()
            ->route('customer.cart.show', $resolved)
            ->with('status', 'Item removed.');
    }

    public function checkoutSummary(Request $request, Store $store): Response
    {
        $resolved = $this->carts->resolveStoreForCustomer($request->user(), $store->id);
        $this->authorize('shop', [Cart::class, $resolved]);

        $summary = $this->carts->summary($request->user(), $resolved);
        $cart = $this->carts->getCart($request->user(), $resolved);
        $products = $cart->items
            ->map(fn ($item) => $item->product)
            ->filter(fn ($p) => $p instanceof Product)
            ->values();
        $currency = $summary['currency'] ?? $resolved->default_currency ?? 'IRR';

        $quote = $this->shipping->quoteForProducts($resolved, $products, (string) $currency, null, false);

        return Inertia::render('Cart/CheckoutSummary', [
            'store' => [
                'id' => $resolved->id,
                'name' => $resolved->name,
                'slug' => $resolved->slug,
            ],
            'cart' => $summary,
            'shipping' => $quote->toPayload(),
            'status' => session('status'),
        ]);
    }

    public function checkout(Request $request, Store $store): RedirectResponse
    {
        $resolved = $this->carts->resolveStoreForCustomer($request->user(), $store->id);
        $this->authorize('checkout', [\App\Models\Order::class, $resolved]);

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
            'shipping_address' => ['nullable', 'array'],
            'shipping_address.line1' => ['nullable', 'string', 'max:200'],
            'shipping_address.city' => ['nullable', 'string', 'max:100'],
            'shipping_address.postal_code' => ['nullable', 'string', 'max:32'],
            'shipping_address.country' => ['nullable', 'string', 'size:2'],
        ]);

        $order = $this->orders->checkout(
            $request->user(),
            $resolved,
            $validated['notes'] ?? null,
            $validated['shipping_address'] ?? null,
        );

        return redirect()
            ->route('customer.cart.show', $resolved)
            ->with('status', "Order {$order->order_number} created.");
    }
}
