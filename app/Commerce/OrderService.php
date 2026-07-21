<?php

namespace App\Commerce;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Enums\StoreStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Store;
use App\Models\User;
use App\Notifications\NotificationDispatcher;
use App\Rules\BusinessRuleEngine;
use App\Rules\EvaluationContext;
use App\Shipping\ShippingService;
use App\Tenancy\CurrentStoreResolver;
use Illuminate\Auth\Access\AuthorizationException;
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
    public function __construct(
        private readonly CurrentStoreResolver $stores,
        private readonly CartService $carts,
        private readonly BusinessRuleEngine $rules,
        private readonly ShippingService $shipping,
        private readonly NotificationDispatcher $notifications,
    ) {}

    public function resolveCurrentStore(User $actor): Store
    {
        $store = $this->stores->resolve($actor);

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
            ->with('items')
            ->where('store_id', $store->id)
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->get();
    }

    public function findForOwner(User $actor, int $orderId): Order
    {
        $store = $this->resolveCurrentStore($actor);
        $order = Order::query()
            ->with('items')
            ->where('store_id', $store->id)
            ->whereKey($orderId)
            ->first();

        if ($order === null || ! Gate::forUser($actor)->allows('view', $order)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $order;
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
                ->with('product')
                ->where('cart_id', $cart->id)
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Cart is empty.',
                ]);
            }

            $validatedItems = [];
            $products = collect();
            $subtotal = 0;
            $currency = null;

            foreach ($items as $item) {
                $product = $this->carts->assertLinePurchasable(
                    $store,
                    (int) $item->product_id,
                    (int) $item->quantity,
                );

                // Refresh snapshot from current published price at checkout.
                $unitPrice = (int) $product->base_price;
                $lineTotal = $unitPrice * (int) $item->quantity;
                $subtotal += $lineTotal;
                $currency = $product->currency;
                $products->push($product);

                $validatedItems[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'product_type' => $product->product_type->value,
                    'requires_shipping' => (bool) $product->requires_shipping,
                    'quantity' => (int) $item->quantity,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                    'currency' => $product->currency,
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

            CartItem::query()->where('cart_id', $cart->id)->delete();
            $cart->currency = null;
            $cart->save();

            $created = $order->refresh()->load('items');
            $this->notifications->notifyNewOrder($created);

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

        $this->assertOrderStatusAllowed($store, $to);
        $order->status = $to;
        $order->save();

        return $order->refresh()->load('items');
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
        $seq = Order::query()->where('store_id', $store->id)->lockForUpdate()->count() + 1;

        return sprintf('A-%d-%06d', $store->id, $seq);
    }
}
