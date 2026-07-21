<?php

namespace App\Http\Controllers;

use App\Billing\StoreSubscriptionService;
use App\Enums\PaymentMethod;
use App\Models\Payment;
use App\Models\StoreSubscription;
use App\Payments\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StoreSubscriptionPaymentController extends Controller
{
    public function __construct(
        private readonly StoreSubscriptionService $subscriptions,
        private readonly PaymentService $payments,
    ) {}

    public function create(Request $request): Response
    {
        $subscription = $this->subscriptions->currentForActor($request->user());
        if ($subscription === null || $subscription->status?->value !== 'pending') {
            abort(404);
        }
        $this->authorize('paySubscription', [Payment::class, $subscription]);

        $subscription->loadMissing('plan');

        return Inertia::render('Billing/SubscriptionPayment', [
            'subscription' => $subscription->toPayload(),
            'payable' => [
                'type' => 'subscription',
                'id' => $subscription->id,
                'label' => $subscription->plan?->name,
                'amount_minor' => $subscription->plan?->price_minor,
                'currency' => $subscription->plan?->currency,
                'store_id' => $subscription->store_id,
            ],
            'methods' => [
                PaymentMethod::CardToCard->value,
                PaymentMethod::OnlineGateway->value,
            ],
            'status' => session('status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $subscription = $this->subscriptions->currentForActor($request->user());
        if ($subscription === null || $subscription->status?->value !== 'pending') {
            abort(404);
        }
        $this->authorize('paySubscription', [Payment::class, $subscription]);

        $validated = $request->validate([
            'method' => ['required', 'in:card_to_card,online_gateway'],
            'idempotency_key' => ['nullable', 'string', 'max:128'],
        ]);

        $payment = $this->payments->createForSubscription(
            $request->user(),
            $subscription,
            PaymentMethod::from($validated['method']),
            $validated['idempotency_key'] ?? null,
        );

        return redirect()
            ->route('payments.show', $payment->public_reference)
            ->with('status', 'Subscription payment created.');
    }
}
