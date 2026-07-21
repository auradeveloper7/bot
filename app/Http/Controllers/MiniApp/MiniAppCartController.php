<?php

namespace App\Http\Controllers\MiniApp;

use App\Commerce\CartService;
use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Storefront\StorefrontCatalogService;
use App\Storefront\StorefrontContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MiniAppCartController extends Controller
{
    public function __construct(
        private readonly StorefrontContextService $context,
        private readonly StorefrontCatalogService $catalog,
        private readonly CartService $carts,
    ) {}

    public function show(Request $request, Store $store): Response
    {
        $ctx = $this->context->requireContext($request, $store);
        $summary = $this->carts->summary($ctx['customer'], $store);

        return Inertia::render('MiniApp/Cart', [
            'store' => $this->context->storefrontPayload($store),
            'appearance' => $this->context->appearancePayload($store),
            'cart' => $summary,
            'status' => session('status'),
        ]);
    }

    public function addItem(Request $request, Store $store): RedirectResponse
    {
        $ctx = $this->context->requireContext($request, $store);
        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $this->catalog->assertPurchasable($store, (int) $validated['product_id']);
        $this->carts->addItem(
            $ctx['customer'],
            $store,
            (int) $validated['product_id'],
            (int) $validated['quantity'],
        );

        return redirect()
            ->route('miniapp.cart', $store)
            ->with('status', 'Added to cart.');
    }

    public function updateItem(Request $request, Store $store, int $item): RedirectResponse
    {
        $ctx = $this->context->requireContext($request, $store);
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $this->carts->updateItemQuantity(
            $ctx['customer'],
            $store,
            $item,
            (int) $validated['quantity'],
        );

        return redirect()->route('miniapp.cart', $store)->with('status', 'Cart updated.');
    }

    public function removeItem(Request $request, Store $store, int $item): RedirectResponse
    {
        $ctx = $this->context->requireContext($request, $store);
        $this->carts->removeItem($ctx['customer'], $store, $item);

        return redirect()->route('miniapp.cart', $store)->with('status', 'Item removed.');
    }
}
