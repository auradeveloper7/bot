<?php

namespace App\Http\Controllers\MiniApp;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Payments\PaymentService;
use App\Storefront\StorefrontContextService;
use App\Storefront\StorefrontOrderService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MiniAppPaymentController extends Controller
{
    public function __construct(
        private readonly StorefrontContextService $context,
        private readonly StorefrontOrderService $storefrontOrders,
        private readonly PaymentService $payments,
    ) {}

    public function create(Request $request, Store $store, string $orderNumber): Response
    {
        $ctx = $this->context->requireContext($request, $store);

        try {
            $order = $this->storefrontOrders->findOwnOrder($ctx['customer'], $store, $orderNumber);
        } catch (AuthorizationException) {
            abort(404);
        }

        return Inertia::render('MiniApp/Pay', [
            'store' => $this->context->storefrontPayload($store),
            'appearance' => $this->context->appearancePayload($store),
            'order' => $this->storefrontOrders->toSafeOrderPayload($order),
            'payment_methods' => $this->context->enabledPaymentMethods($store),
        ]);
    }

    public function store(Request $request, Store $store, string $orderNumber): RedirectResponse
    {
        $ctx = $this->context->requireContext($request, $store);

        try {
            $order = $this->storefrontOrders->findOwnOrder($ctx['customer'], $store, $orderNumber);
        } catch (AuthorizationException) {
            abort(404);
        }

        $methods = $this->context->enabledPaymentMethods($store);
        $validated = $request->validate([
            'method' => ['required', 'string', 'in:card_to_card,online_gateway'],
            'idempotency_key' => ['nullable', 'string', 'max:128'],
        ]);

        if (! in_array($validated['method'], $methods, true)) {
            throw ValidationException::withMessages([
                'method' => 'Payment method is not enabled for this store.',
            ]);
        }

        $payment = $this->payments->createForOrder(
            $ctx['customer'],
            $order,
            PaymentMethod::from($validated['method']),
            $validated['idempotency_key'] ?? null,
        );

        return redirect()->route('miniapp.payments.show', [
            'store' => $store,
            'payment' => $payment->public_reference,
        ]);
    }

    public function show(Request $request, Store $store, string $payment): Response
    {
        $ctx = $this->context->requireContext($request, $store);

        try {
            $resolved = $this->storefrontOrders->findOwnPayment($ctx['customer'], $store, $payment);
        } catch (AuthorizationException) {
            abort(404);
        }

        return Inertia::render('MiniApp/PaymentStatus', [
            'store' => $this->context->storefrontPayload($store),
            'appearance' => $this->context->appearancePayload($store),
            'payment' => $resolved->toPayload(),
            'can_submit_evidence' => $resolved->method === PaymentMethod::CardToCard
                && in_array($resolved->status?->value, ['pending', 'awaiting_review'], true),
            'status' => session('status'),
        ]);
    }

    public function submitEvidence(Request $request, Store $store, string $payment): RedirectResponse
    {
        $ctx = $this->context->requireContext($request, $store);

        try {
            $resolved = $this->storefrontOrders->findOwnPayment($ctx['customer'], $store, $payment);
        } catch (AuthorizationException) {
            abort(404);
        }

        $validated = $request->validate([
            'payer_name' => ['required', 'string', 'max:120'],
            'transfer_reference' => ['required', 'string', 'max:120'],
            'transferred_at' => ['required', 'date'],
            'receipt' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,pdf'],
        ]);

        $this->payments->submitCardToCardEvidence(
            $ctx['customer'],
            $resolved,
            [
                'payer_name' => $validated['payer_name'],
                'transfer_reference' => $validated['transfer_reference'],
                'transferred_at' => $validated['transferred_at'],
            ],
            $request->file('receipt'),
        );

        return redirect()
            ->route('miniapp.payments.show', ['store' => $store, 'payment' => $resolved->public_reference])
            ->with('status', 'Evidence submitted.');
    }
}
