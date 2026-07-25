<?php

namespace App\Http\Controllers\MiniApp;

use App\Commerce\CartService;
use App\Commerce\OrderService;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Shipping\ShippingService;
use App\Storefront\StorefrontContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MiniAppCheckoutController extends Controller
{
    public function __construct(
        private readonly StorefrontContextService $context,
        private readonly CartService $carts,
        private readonly OrderService $orders,
        private readonly ShippingService $shipping,
    ) {}

    public function summary(Request $request, Store $store): Response
    {
        $ctx = $this->context->requireContext($request, $store);
        $summary = $this->carts->summary($ctx['customer'], $store);
        $cart = $this->carts->getCart($ctx['customer'], $store);
        $products = $cart->items
            ->map(fn ($item) => $item->product)
            ->filter(fn ($p) => $p instanceof Product)
            ->values();
        $currency = $summary['currency'] ?? $store->default_currency ?? 'IRR';
        $quote = $this->shipping->quoteForProducts($store, $products, (string) $currency, null, false);

        return Inertia::render('MiniApp/Checkout', [
            'store' => $this->context->storefrontPayload($store),
            'appearance' => $this->context->appearancePayload($store),
            'cart' => $summary,
            'shipping' => $quote->toPayload(),
            'payment_methods' => $this->context->enabledPaymentMethods($store),
            'customer' => [
                'name' => $ctx['customer']->name,
                'mobile' => $ctx['customer']->mobile,
            ],
        ]);
    }

    public function place(Request $request, Store $store): RedirectResponse
    {
        $ctx = $this->context->requireContext($request, $store);
        $customer = $ctx['customer'];

        $validated = $request->validate([
            'mobile' => [
                'required',
                'string',
                'regex:/^09\d{9}$/',
                Rule::unique(User::class, 'mobile')->ignore($customer->id),
            ],
            'notes' => ['nullable', 'string', 'max:500'],
            'shipping_address' => ['nullable', 'array'],
            'shipping_address.line1' => ['nullable', 'string', 'max:200'],
            'shipping_address.city' => ['nullable', 'string', 'max:100'],
            'shipping_address.postal_code' => ['nullable', 'string', 'max:32'],
            'shipping_address.country' => ['nullable', 'string', 'size:2'],
        ], [
            'mobile.required' => 'شماره موبایل الزامی است.',
            'mobile.regex' => 'شماره موبایل باید ۱۱ رقم و با ۰۹ شروع شود.',
            'mobile.unique' => 'این شماره موبایل قبلاً ثبت شده است.',
        ]);

        // Order has no mobile column (no migration in this phase) — sync onto customer User.
        if ($customer->mobile !== $validated['mobile']) {
            $customer->mobile = $validated['mobile'];
            $customer->save();
        }

        $order = $this->orders->checkout(
            $customer->fresh(),
            $store,
            $validated['notes'] ?? null,
            $validated['shipping_address'] ?? null,
        );

        return redirect()->route('miniapp.orders.pay', [
            'store' => $store,
            'orderNumber' => $order->order_number,
        ]);
    }
}
