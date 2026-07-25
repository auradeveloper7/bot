<?php

namespace App\Http\Controllers\Owner;

use App\Commerce\OrderService;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\OwnerOrderStatusRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Tenancy\CurrentStoreResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OwnerOrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly CurrentStoreResolver $stores,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $store = $this->orders->resolveCurrentStore($user);
        $this->authorize('viewAny', [Order::class, $store]);

        $filters = [
            'search' => $request->string('search')->trim()->toString(),
            'status' => $request->string('status')->trim()->toString(),
            'payment_status' => $request->string('payment_status')->trim()->toString(),
            'date_from' => $request->string('date_from')->trim()->toString(),
            'date_to' => $request->string('date_to')->trim()->toString(),
            'sort' => $request->string('sort')->trim()->toString() ?: 'newest',
            'per_page' => (int) $request->input('per_page', 15),
        ];

        $paginator = $this->orders->paginateForOwner($user, $filters);

        $orders = collect($paginator->items())
            ->map(fn (Order $order) => $this->listPayload($order, $user))
            ->values();

        return Inertia::render('Owner/Orders/Index', [
            ...$this->shellProps($request, $store),
            'orders' => $orders,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'filters' => [
                'search' => $filters['search'],
                'status' => $filters['status'],
                'payment_status' => $filters['payment_status'],
                'date_from' => $filters['date_from'],
                'date_to' => $filters['date_to'],
                'sort' => $filters['sort'],
            ],
            'statusOptions' => array_map(fn (OrderStatus $s) => $s->value, OrderStatus::cases()),
            'paymentStatusOptions' => array_map(fn (PaymentStatus $s) => $s->value, PaymentStatus::cases()),
            'status' => session('status'),
        ]);
    }

    public function show(Request $request, Order $order): Response
    {
        $user = $request->user();
        $store = $this->orders->resolveCurrentStore($user);
        $resolved = $this->orders->findForOwner($user, $order->id);
        $this->authorize('view', $resolved);

        $canUpdate = $user->can('updateStatus', $resolved);
        $allowed = $canUpdate
            ? $this->orders->allowedOwnerTransitions($resolved->status)
            : [];

        return Inertia::render('Owner/Orders/Show', [
            ...$this->shellProps($request, $store),
            'order' => $this->detailPayload($resolved, $user),
            'allowed_transitions' => $allowed,
            'status' => session('status'),
        ]);
    }

    public function updateStatus(OwnerOrderStatusRequest $request, Order $order): RedirectResponse
    {
        $user = $request->user();
        $resolved = $this->orders->findForOwner($user, $order->id);
        $this->authorize('updateStatus', $resolved);

        $this->orders->transitionStatus(
            $user,
            $resolved,
            OrderStatus::from($request->validated('status')),
        );

        return redirect()
            ->route('owner.orders.show', $resolved)
            ->with('status', 'status_updated');
    }

    /**
     * @return array{store: array{name: string, slug: string}, owner: array{name: string, email: string}}
     */
    private function shellProps(Request $request, mixed $resolvedStore = null): array
    {
        $user = $request->user();
        $store = $resolvedStore ?? ($user !== null ? $this->stores->resolve($user) : null);

        return [
            'store' => [
                'name' => $store?->name ?? 'فروشگاه دمو آورا',
                'slug' => $store?->slug ?? 'demo-store',
            ],
            'owner' => [
                'name' => $user?->name ?? 'مالک فروشگاه',
                'email' => $user?->email ?? 'owner@demo.test',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function listPayload(Order $order, mixed $user): array
    {
        $latestPayment = $order->payments->first();

        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'status' => $order->status?->value,
            'payment_status' => $latestPayment?->status?->value,
            'currency' => $order->currency,
            'total_amount' => $order->total_amount,
            'placed_at' => $order->placed_at?->toIso8601String(),
            'item_count' => $order->items->sum('quantity'),
            'customer' => [
                'id' => $order->customer?->id,
                'name' => $order->customer?->name ?? '—',
                'email' => $order->customer?->email,
                'mobile' => $order->customer?->mobile,
            ],
            'can_update_status' => $user->can('updateStatus', $order),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detailPayload(Order $order, mixed $user): array
    {
        $payload = $order->toPayload();
        $latestPayment = $order->payments->first();

        return array_merge($payload, [
            'customer' => [
                'id' => $order->customer?->id,
                'name' => $order->customer?->name ?? '—',
                'email' => $order->customer?->email,
                'mobile' => $order->customer?->mobile,
            ],
            'payment' => $this->paymentSummary($latestPayment),
            'can_update_status' => $user->can('updateStatus', $order),
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function paymentSummary(?Payment $payment): ?array
    {
        if ($payment === null) {
            return null;
        }

        return [
            'status' => $payment->status?->value,
            'method' => $payment->method?->value,
            'purpose' => $payment->purpose?->value,
            'amount_minor' => $payment->amount_minor,
            'currency' => $payment->currency,
            'public_reference' => $payment->public_reference,
            'gateway_reference' => $payment->gateway_reference,
            'succeeded_at' => $payment->succeeded_at?->toIso8601String(),
            'reviewed_at' => $payment->reviewed_at?->toIso8601String(),
            'created_at' => $payment->created_at?->toIso8601String(),
        ];
    }
}
