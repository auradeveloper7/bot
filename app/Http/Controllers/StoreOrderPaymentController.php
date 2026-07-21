<?php

namespace App\Http\Controllers;

use App\Commerce\OrderService;
use App\Models\Order;
use App\Models\Payment;
use App\Payments\PaymentService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StoreOrderPaymentController extends Controller
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly PaymentService $payments,
    ) {}

    public function show(Request $request, Order $order): Response
    {
        $resolved = $this->orders->findForOwner($request->user(), $order->id);
        $this->authorize('view', $resolved);

        $payment = Payment::query()
            ->where('store_id', $resolved->store_id)
            ->where('purpose', 'store_order')
            ->where('payable_type', Order::class)
            ->where('payable_id', $resolved->id)
            ->orderByDesc('id')
            ->first();

        if ($payment !== null) {
            $this->authorize('viewStorePayment', $payment);
        }

        return Inertia::render('Orders/PaymentStatus', [
            'order' => [
                'id' => $resolved->id,
                'order_number' => $resolved->order_number,
                'status' => $resolved->status?->value,
                'total_amount' => $resolved->total_amount,
                'currency' => $resolved->currency,
            ],
            'payment' => $payment?->toPayload(),
        ]);
    }
}
