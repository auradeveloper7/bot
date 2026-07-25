<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\Payment;
use App\Payments\PaymentGateway;
use App\Payments\PaymentService;
use App\Payments\UnavailablePaymentGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerPaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly PaymentGateway $gateway,
    ) {}

    public function createForOrder(Request $request, Order $order): Response
    {
        $this->authorize('payOrder', [Payment::class, $order]);

        $methods = [PaymentMethod::CardToCard->value];
        if (! ($this->gateway instanceof UnavailablePaymentGateway)) {
            $methods[] = PaymentMethod::OnlineGateway->value;
        }

        return Inertia::render('Payments/Create', [
            'purpose' => 'store_order',
            'payable' => [
                'type' => 'order',
                'id' => $order->id,
                'label' => $order->order_number,
                'amount_minor' => $order->total_amount,
                'currency' => $order->currency,
                'store_id' => $order->store_id,
            ],
            'methods' => $methods,
            'status' => session('status'),
        ]);
    }

    public function storeForOrder(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('payOrder', [Payment::class, $order]);

        $validated = $request->validate([
            'method' => ['required', 'in:card_to_card,online_gateway'],
            'idempotency_key' => ['nullable', 'string', 'max:128'],
        ]);

        $payment = $this->payments->createForOrder(
            $request->user(),
            $order,
            PaymentMethod::from($validated['method']),
            $validated['idempotency_key'] ?? null,
        );

        return redirect()
            ->route('payments.show', $payment->public_reference)
            ->with('status', 'Payment created.');
    }

    public function show(Request $request, string $payment): Response
    {
        $resolved = $this->payments->findForPayer($request->user(), $payment);
        $this->authorize('view', $resolved);

        return Inertia::render('Payments/Show', [
            'payment' => $resolved->toPayload(),
            'status' => session('status'),
            'can_submit_evidence' => $resolved->method === PaymentMethod::CardToCard
                && in_array($resolved->status?->value, ['pending', 'awaiting_review'], true),
        ]);
    }

    public function submitEvidence(Request $request, string $payment): RedirectResponse
    {
        $resolved = $this->payments->findForPayer($request->user(), $payment);
        $this->authorize('submitEvidence', $resolved);

        $validated = $request->validate([
            'payer_name' => ['required', 'string', 'max:120'],
            'transfer_reference' => ['required', 'string', 'max:120'],
            'transferred_at' => ['required', 'date'],
            'receipt' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,pdf'],
        ]);

        $this->payments->submitCardToCardEvidence(
            $request->user(),
            $resolved,
            [
                'payer_name' => $validated['payer_name'],
                'transfer_reference' => $validated['transfer_reference'],
                'transferred_at' => $validated['transferred_at'],
            ],
            $request->file('receipt'),
        );

        return redirect()
            ->route('payments.show', $resolved->public_reference)
            ->with('status', 'Transfer evidence submitted for review.');
    }
}
