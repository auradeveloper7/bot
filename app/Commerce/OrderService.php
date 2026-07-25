<?php

namespace App\Commerce;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Enums\StoreStatus;
use App\Identity\PlatformAdminGate;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use App\Notifications\NotificationDispatcher;
use App\Rules\BusinessRuleEngine;
use App\Rules\EvaluationContext;
use App\Shipping\ShippingService;
use App\Telegram\TelegramOperationalEventPublisher;
use App\Tenancy\CurrentStoreResolver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Trusted order foundation: checkout from cart + owner list/detail.
 * Payment capture lives in PaymentService; this class only applies trusted status transitions.
 */
final class OrderService
{
    /**
     * Owner-operable transitions. Paid is never set by owners (PaymentService only).
     *
     * @var array<string, list<string>>
     */
    private const OWNER_TRANSITIONS = [
        'pending' => ['processing', 'completed', 'cancelled'],
        'awaiting_payment' => ['cancelled'],
        'paid' => ['processing', 'completed', 'cancelled'],
        'processing' => ['completed', 'cancelled'],
        'completed' => [],
        'cancelled' => [],
    ];

    public function __construct(
        private readonly CurrentStoreResolver $stores,
        private readonly CartService $carts,
        private readonly BusinessRuleEngine $rules,
        private readonly ShippingService $shipping,
        private readonly NotificationDispatcher $notifications,
        private readonly TelegramOperationalEventPublisher $telegramEvents,
    ) {}

    public function resolveCurrentStore(User $actor): Store
    {
        $store = $this->stores->resolve($actor);

        // Platform admins are not store tenants; mirror ProductCatalogService fallback.
        if ($store === null && PlatformAdminGate::allows($actor)) {
            $store = Store::query()->orderBy('id')->first();
        }

        if ($store === null || ! Gate::forUser($actor)->allows('viewAny', [Order::class, $store])) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $store;
    }

    /**
     * @return Collection<int, Order>
     */
    public function listForOwner(User $actor): Collection
    {
        $store = $this->resolveCurrentStore($actor);

        return Order::query()
            ->with(['items', 'customer', 'payments' => fn ($q) => $q->orderByDesc('id')])
            ->where('store_id', $store->id)
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @param  array{
     *     search?: string|null,
     *     status?: string|null,
     *     payment_status?: string|null,
     *     date_from?: string|null,
     *     date_to?: string|null,
     *     sort?: string|null,
     *     per_page?: int|null
     * }  $filters
     * @return LengthAwarePaginator<int, Order>
     */
    public function paginateForOwner(User $actor, array $filters = []): LengthAwarePaginator
    {
        $store = $this->resolveCurrentStore($actor);

        $query = Order::query()
            ->with(['items', 'customer', 'payments' => fn ($q) => $q->orderByDesc('id')])
            ->where('orders.store_id', $store->id);

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function (Builder $builder) use ($like): void {
                $builder->where('orders.order_number', 'like', $like)
                    ->orWhereHas('customer', function (Builder $customer) use ($like): void {
                        $customer->where('name', 'like', $like)
                            ->orWhere('mobile', 'like', $like);
                    });
            });
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '') {
            $statusEnum = OrderStatus::tryFrom($status);
            if ($statusEnum === null) {
                throw ValidationException::withMessages([
                    'status' => 'Invalid order status filter.',
                ]);
            }
            $query->where('orders.status', $statusEnum->value);
        }

        $paymentStatus = trim((string) ($filters['payment_status'] ?? ''));
        if ($paymentStatus !== '') {
            $paymentEnum = PaymentStatus::tryFrom($paymentStatus);
            if ($paymentEnum === null) {
                throw ValidationException::withMessages([
                    'payment_status' => 'Invalid payment status filter.',
                ]);
            }
            $query->whereExists(function ($sub) use ($store, $paymentEnum): void {
                $sub->selectRaw('1')
                    ->from('payments')
                    ->whereColumn('payments.payable_id', 'orders.id')
                    ->where('payments.payable_type', Order::class)
                    ->where('payments.store_id', $store->id)
                    ->where('payments.status', $paymentEnum->value)
                    ->whereRaw(
                        'payments.id = (
                            select max(p2.id) from payments p2
                            where p2.payable_id = orders.id
                              and p2.payable_type = ?
                              and p2.store_id = ?
                        )',
                        [Order::class, $store->id],
                    );
            });
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== '') {
            $query->whereDate('orders.placed_at', '>=', $dateFrom);
        }

        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== '') {
            $query->whereDate('orders.placed_at', '<=', $dateTo);
        }

        $this->applyOwnerListSort($query, (string) ($filters['sort'] ?? 'newest'));

        $perPage = (int) ($filters['per_page'] ?? 15);
        if ($perPage < 1) {
            $perPage = 15;
        }
        if ($perPage > 50) {
            $perPage = 50;
        }

        return $query->paginate($perPage)->withQueryString();
    }

    public function findForOwner(User $actor, int $orderId): Order
    {
        $store = $this->resolveCurrentStore($actor);
        $order = Order::query()
            ->with(['items', 'customer', 'payments' => fn ($q) => $q->orderByDesc('id')])
            ->where('store_id', $store->id)
            ->whereKey($orderId)
            ->first();

        if ($order === null || ! Gate::forUser($actor)->allows('view', $order)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $order;
    }

    /**
     * @return list<string>
     */
    public function allowedOwnerTransitions(OrderStatus $from): array
    {
        return self::OWNER_TRANSITIONS[$from->value] ?? [];
    }

    /**
     * @param  array<string, mixed>|null  $shippingAddress
     */
    public function checkout(
        User $customer,
        Store $store,
        ?string $notes = null,
        ?array $shippingAddress = null,
    ): Order {
        if (! $customer->hasRole(Role::Customer)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        if (! Gate::forUser($customer)->allows('checkout', [Order::class, $store])) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $this->assertCheckoutNotBlocked($store);

        return DB::transaction(function () use ($customer, $store, $notes, $shippingAddress): Order {
            $cart = Cart::query()
                ->where('store_id', $store->id)
                ->where('customer_user_id', $customer->id)
                ->lockForUpdate()
                ->first();

            if ($cart === null) {
                throw ValidationException::withMessages([
                    'cart' => 'Cart is empty.',
                ]);
            }

            $items = CartItem::query()
                ->where('cart_id', $cart->id)
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Cart is empty.',
                ]);
            }

            $validatedItems = [];
            $lockedLines = [];
            $products = collect();
            $subtotal = 0;
            $currency = null;

            foreach ($items as $item) {
                $line = $this->carts->assertLinePurchasableLocked(
                    $store,
                    (int) $item->product_id,
                    (int) $item->quantity,
                    $item->variant_id !== null ? (int) $item->variant_id : null,
                );
                $product = $line['product'];
                $variant = $line['variant'];

                $unitPrice = $variant !== null
                    ? (int) $variant->price
                    : (int) $product->base_price;
                $lineTotal = $unitPrice * (int) $item->quantity;
                $subtotal += $lineTotal;
                $currency = $variant?->currency ?? $product->currency;
                $products->push($product);
                $lockedLines[] = [$product, $variant, (int) $item->quantity];

                $validatedItems[] = [
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'product_name' => $product->name,
                    'product_sku' => $variant !== null ? $variant->sku : $product->sku,
                    'variant_sku' => $variant?->sku,
                    'variant_options' => $this->carts->variantOptionsSnapshot($variant),
                    'product_type' => $product->product_type->value,
                    'requires_shipping' => (bool) $product->requires_shipping,
                    'quantity' => (int) $item->quantity,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                    'currency' => $variant?->currency ?? $product->currency,
                ];
            }

            if ($currency === null || $currency === '') {
                throw ValidationException::withMessages([
                    'currency' => 'Cart currency is required.',
                ]);
            }

            $shippingQuote = $this->shipping->quoteForProducts(
                $store,
                $products,
                $currency,
                $shippingAddress,
            );

            $total = $subtotal + $shippingQuote->amountMinor;

            $this->assertMinOrderAmount($store, $total, $currency);
            $this->assertOpenOrderLimit($store, $customer);

            $status = OrderStatus::Pending;
            $this->assertOrderStatusAllowed($store, $status);

            $order = Order::query()->create([
                'store_id' => $store->id,
                'customer_user_id' => $customer->id,
                'order_number' => $this->nextOrderNumber($store),
                'status' => $status,
                'currency' => $currency,
                'subtotal_amount' => $subtotal,
                'shipping_amount_minor' => $shippingQuote->amountMinor,
                'shipping_method' => $shippingQuote->method?->value,
                'shipping_currency' => $shippingQuote->required || $shippingQuote->skipped
                    ? $shippingQuote->currency
                    : null,
                'shipping_description' => $shippingQuote->description,
                'shipping_required' => $shippingQuote->required,
                'shipping_address' => $shippingQuote->address,
                'total_amount' => $total,
                'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
                'placed_at' => now(),
            ]);

            foreach ($validatedItems as $row) {
                OrderItem::query()->create(array_merge($row, ['order_id' => $order->id]));
            }

            foreach ($lockedLines as [$product, $variant, $quantity]) {
                $this->carts->decrementFiniteStock($product, $quantity, $variant);
            }

            CartItem::query()->where('cart_id', $cart->id)->delete();
            $cart->currency = null;
            $cart->save();

            $created = $order->refresh()->load('items');
            $this->notifications->notifyNewOrder($created);
            $this->telegramEvents->publishOrderNew($created);

            return $created;
        });
    }

    /**
     * Transition helper for store owners. Payment execution is out of scope.
     */
    public function transitionStatus(User $actor, Order $order, OrderStatus $to): Order
    {
        $store = $this->resolveCurrentStore($actor);
        if ((int) $order->store_id !== (int) $store->id) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        if (! Gate::forUser($actor)->allows('updateStatus', $order)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return DB::transaction(function () use ($order, $to, $store): Order {
            $row = Order::query()
                ->with('items')
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $row->store_id !== (int) $store->id) {
                throw new AuthorizationException('This action is unauthorized.');
            }

            $from = $row->status;
            if ($from === $to) {
                return $row->refresh()->load(['items', 'customer', 'payments']);
            }

            $this->assertOwnerTransitionAllowed($from, $to);
            $this->assertOrderStatusAllowed($store, $to);

            $row->status = $to;
            $row->save();

            if ($from !== OrderStatus::Cancelled && $to === OrderStatus::Cancelled) {
                $this->restoreFiniteStockForOrder($row);
            }

            $updated = $row->refresh()->load(['items', 'customer', 'payments']);
            $this->telegramEvents->publishOrderStatus($updated);

            return $updated;
        });
    }

    /**
     * Trusted hook for PaymentService when a payment is created for an order.
     */
    public function markAwaitingPaymentFromTrustedPayment(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            $row = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $store = Store::query()->whereKey($row->store_id)->firstOrFail();

            if ($row->status === OrderStatus::AwaitingPayment || $row->status === OrderStatus::Paid) {
                return $row->refresh()->load('items');
            }

            if ($row->status !== OrderStatus::Pending) {
                throw ValidationException::withMessages([
                    'status' => 'Order cannot await payment in its current status.',
                ]);
            }

            $this->assertOrderStatusAllowed($store, OrderStatus::AwaitingPayment);
            $row->status = OrderStatus::AwaitingPayment;
            $row->save();

            return $row->refresh()->load('items');
        });
    }

    /**
     * Trusted hook for PaymentService on successful payment. Idempotent if already paid.
     */
    public function markPaidFromTrustedPayment(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            $row = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $store = Store::query()->whereKey($row->store_id)->firstOrFail();

            if ($row->status === OrderStatus::Paid) {
                return $row->refresh()->load('items');
            }

            if (! in_array($row->status, [OrderStatus::Pending, OrderStatus::AwaitingPayment], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Order cannot be marked paid in its current status.',
                ]);
            }

            $this->assertOrderStatusAllowed($store, OrderStatus::Paid);
            $row->status = OrderStatus::Paid;
            $row->save();

            return $row->refresh()->load('items');
        });
    }

    private function restoreFiniteStockForOrder(Order $order): void
    {
        $items = $order->relationLoaded('items')
            ? $order->items
            : $order->items()->get();

        foreach ($items as $item) {
            if ($item->product_id === null) {
                continue;
            }

            $product = Product::query()
                ->where('store_id', $order->store_id)
                ->whereKey($item->product_id)
                ->lockForUpdate()
                ->first();

            if ($product === null) {
                continue;
            }

            $variant = null;
            if ($item->variant_id !== null) {
                $variant = ProductVariant::query()
                    ->where('store_id', $order->store_id)
                    ->where('product_id', $product->id)
                    ->whereKey($item->variant_id)
                    ->lockForUpdate()
                    ->first();
            }

            $this->carts->restoreFiniteStock($product, (int) $item->quantity, $variant);
        }
    }

    private function assertOwnerTransitionAllowed(OrderStatus $from, OrderStatus $to): void
    {
        $allowed = $this->allowedOwnerTransitions($from);
        if (! in_array($to->value, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => "Transition from {$from->value} to {$to->value} is not allowed.",
            ]);
        }
    }

    private function applyOwnerListSort(Builder $query, string $sort): void
    {
        switch ($sort) {
            case 'oldest':
                $query->orderBy('orders.placed_at')->orderBy('orders.id');
                break;
            case 'amount_desc':
                $query->orderByDesc('orders.total_amount')->orderByDesc('orders.id');
                break;
            case 'amount_asc':
                $query->orderBy('orders.total_amount')->orderByDesc('orders.id');
                break;
            case 'newest':
            default:
                $query->orderByDesc('orders.placed_at')->orderByDesc('orders.id');
                break;
        }
    }

    private function assertCheckoutNotBlocked(Store $store): void
    {
        if ($store->status !== StoreStatus::Suspended) {
            return;
        }

        $decision = $this->rules->evaluate(
            'store.suspend_blocks_checkout',
            new EvaluationContext(storeId: $store->id),
        );

        if ($decision->allowed()) {
            throw ValidationException::withMessages([
                'store' => 'Checkout is blocked while this store is suspended.',
            ]);
        }
    }

    private function assertMinOrderAmount(Store $store, int $total, string $currency): void
    {
        $min = $this->rules->effectiveValue(
            'pay.min_order_amount',
            new EvaluationContext(storeId: $store->id),
        );

        if (is_numeric($min) && $total < (float) $min) {
            throw ValidationException::withMessages([
                'total' => "Order total must be at least {$min} {$currency} (minor units).",
            ]);
        }
    }

    private function assertOpenOrderLimit(Store $store, User $customer): void
    {
        $openStatuses = array_map(
            fn (OrderStatus $s) => $s->value,
            array_values(array_filter(OrderStatus::cases(), fn (OrderStatus $s) => $s->isOpen())),
        );

        $open = Order::query()
            ->where('store_id', $store->id)
            ->where('customer_user_id', $customer->id)
            ->whereIn('status', $openStatuses)
            ->count();

        $decision = $this->rules->evaluate(
            'customer.max_open_orders',
            new EvaluationContext(storeId: $store->id, proposedUsage: $open + 1),
        );

        if ($decision->denied()) {
            throw ValidationException::withMessages([
                'order' => 'Open order limit reached for this customer.',
            ]);
        }
    }

    private function assertOrderStatusAllowed(Store $store, OrderStatus $status): void
    {
        $decision = $this->rules->evaluate(
            'policy.order_statuses',
            new EvaluationContext(storeId: $store->id, candidate: $status->value),
        );

        if ($decision->denied()) {
            throw ValidationException::withMessages([
                'status' => 'Order status is not allowed by platform policy.',
            ]);
        }
    }

    private function nextOrderNumber(Store $store): string
    {
        // lockForUpdate on existing rows serializes concurrent checkouts for this store.
        // Sequence = count+1 can still gap under deletes; uniqueness is enforced by DB unique.
        $seq = Order::query()->where('store_id', $store->id)->lockForUpdate()->count() + 1;

        return sprintf('A-%d-%06d', $store->id, $seq);
    }
}
