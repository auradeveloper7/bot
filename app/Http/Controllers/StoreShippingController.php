<?php

namespace App\Http\Controllers;

use App\Shipping\ShippingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StoreShippingController extends Controller
{
    public function __construct(
        private readonly ShippingService $shipping,
    ) {}

    public function show(Request $request): Response
    {
        $store = $this->shipping->resolveCurrentStore($request->user());
        $this->authorize('viewShipping', $store);

        $profile = $this->shipping->currentForActor($request->user());

        return Inertia::render('Shipping/Show', [
            'store' => [
                'id' => $store->id,
                'name' => $store->name,
                'slug' => $store->slug,
                'default_currency' => $store->default_currency,
            ],
            'profile' => $profile?->toPayload(),
            'can_manage' => $request->user()->can('manageShipping', $store),
            'status' => session('status'),
        ]);
    }

    public function edit(Request $request): Response
    {
        $store = $this->shipping->resolveCurrentStore($request->user());
        $this->authorize('manageShipping', $store);

        $profile = $this->shipping->currentForActor($request->user());

        return Inertia::render('Shipping/Settings', [
            'store' => [
                'id' => $store->id,
                'name' => $store->name,
                'slug' => $store->slug,
                'default_currency' => $store->default_currency,
            ],
            'profile' => $profile?->toPayload(),
            'methods' => ['fixed_price', 'free_shipping', 'local_pickup'],
            'status' => session('status'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $store = $this->shipping->resolveCurrentStore($request->user());
        $this->authorize('manageShipping', $store);

        $validated = $request->validate([
            'method' => ['required', 'in:fixed_price,free_shipping,local_pickup'],
            'fixed_amount_minor' => ['nullable', 'integer', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'requires_customer_address' => ['sometimes', 'boolean'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $this->shipping->upsertForActor($request->user(), [
            'method' => $validated['method'],
            'fixed_amount_minor' => $validated['fixed_amount_minor'] ?? 0,
            'currency' => $validated['currency'],
            'requires_customer_address' => $request->boolean('requires_customer_address'),
            'description' => $validated['description'] ?? null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return redirect()
            ->route('store.shipping.show')
            ->with('status', 'Shipping settings saved.');
    }
}
