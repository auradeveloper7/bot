<?php

namespace App\Http\Controllers;

use App\Commerce\OrderService;
use App\Models\Order;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StoreOrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orders,
    ) {}

    public function index(Request $request): Response
    {
        $store = $this->orders->resolveCurrentStore($request->user());
        $this->authorize('viewAny', [Order::class, $store]);

        $orders = $this->orders->listForOwner($request->user())
            ->map(fn (Order $order) => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status?->value,
                'currency' => $order->currency,
                'total_amount' => $order->total_amount,
                'placed_at' => $order->placed_at?->toIso8601String(),
                'item_count' => $order->items->sum('quantity'),
            ])
            ->values();

        return Inertia::render('Orders/Index', [
            'orders' => $orders,
        ]);
    }

    public function show(Request $request, Order $order): Response
    {
        $resolved = $this->orders->findForOwner($request->user(), $order->id);
        $this->authorize('view', $resolved);

        return Inertia::render('Orders/Show', [
            'order' => $resolved->toPayload(),
        ]);
    }
}
