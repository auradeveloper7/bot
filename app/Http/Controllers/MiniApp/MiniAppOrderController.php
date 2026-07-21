<?php

namespace App\Http\Controllers\MiniApp;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Store;
use App\Storefront\StorefrontContextService;
use App\Storefront\StorefrontOrderService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MiniAppOrderController extends Controller
{
    public function __construct(
        private readonly StorefrontContextService $context,
        private readonly StorefrontOrderService $storefrontOrders,
    ) {}

    public function index(Request $request, Store $store): Response
    {
        $ctx = $this->context->requireContext($request, $store);
        $orders = $this->storefrontOrders->listOwnOrders($ctx['customer'], $store);

        return Inertia::render('MiniApp/Orders', [
            'store' => $this->context->storefrontPayload($store),
            'appearance' => $this->context->appearancePayload($store),
            'orders' => $orders->map(fn (Order $order) => [
                'order_number' => $order->order_number,
                'status' => $order->status?->value,
                'total_amount' => $order->total_amount,
                'currency' => $order->currency,
                'placed_at' => $order->placed_at?->toIso8601String(),
            ])->values()->all(),
        ]);
    }

    public function show(Request $request, Store $store, string $orderNumber): Response
    {
        $ctx = $this->context->requireContext($request, $store);

        try {
            $order = $this->storefrontOrders->findOwnOrder($ctx['customer'], $store, $orderNumber);
        } catch (AuthorizationException) {
            abort(404);
        }

        $payment = Payment::query()
            ->where('store_id', $store->id)
            ->where('payer_user_id', $ctx['customer']->id)
            ->where('payable_type', Order::class)
            ->where('payable_id', $order->id)
            ->orderByDesc('id')
            ->first();

        return Inertia::render('MiniApp/Order', [
            'store' => $this->context->storefrontPayload($store),
            'appearance' => $this->context->appearancePayload($store),
            'order' => $this->storefrontOrders->toSafeOrderPayload(
                $order,
                $store,
                $ctx['customer'],
            ),
            'payment' => $payment === null ? null : [
                'public_reference' => $payment->public_reference,
                'status' => $payment->status?->value,
                'method' => $payment->method?->value,
                'amount_minor' => $payment->amount_minor,
                'currency' => $payment->currency,
            ],
        ]);
    }
}
