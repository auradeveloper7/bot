<?php

namespace App\Storefront;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Store;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;

/**
 * Customer order/payment access within the current Mini App store only.
 */
final class StorefrontOrderService
{
    public function __construct(
        private readonly DigitalDeliveryService $digitalDelivery,
    ) {}

    public function findOwnOrder(User $customer, Store $store, string $orderNumber): Order
    {
        $order = Order::query()
            ->with('items')
            ->where('store_id', $store->id)
            ->where('customer_user_id', $customer->id)
            ->where('order_number', $orderNumber)
            ->first();

        if ($order === null) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $order;
    }

    public function findOwnPayment(User $customer, Store $store, string $publicReference): Payment
    {
        $payment = Payment::query()
            ->where('store_id', $store->id)
            ->where('payer_user_id', $customer->id)
            ->where('public_reference', $publicReference)
            ->first();

        if ($payment === null) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $payment;
    }

    /**
     * @return Collection<int, Order>
     */
    public function listOwnOrders(User $customer, Store $store): Collection
    {
        return Order::query()
            ->where('store_id', $store->id)
            ->where('customer_user_id', $customer->id)
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get();
    }

    /**
     * Safe order payload — no internal customer IDs or private metadata.
     *
     * @return array<string, mixed>
     */
    public function toSafeOrderPayload(Order $order, ?Store $store = null, ?User $customer = null): array
    {
        $timeline = $this->timelineFor($order);
        $shipping = null;
        if ((bool) $order->shipping_required) {
            $shipping = [
                'method' => $order->shipping_method,
                'amount_minor' => $order->shipping_amount_minor,
                'currency' => $order->shipping_currency ?? $order->currency,
                'description' => $order->shipping_description,
            ];
        }

        $digital = null;
        if ($store !== null && $customer !== null) {
            $digital = $this->digitalDelivery->availabilityForOrder($customer, $store, $order);
        }

        return [
            'order_number' => $order->order_number,
            'status' => $order->status?->value,
            'currency' => $order->currency,
            'subtotal_amount' => $order->subtotal_amount,
            'total_amount' => $order->total_amount,
            'notes' => $order->notes,
            'placed_at' => $order->placed_at?->toIso8601String(),
            'timeline' => $timeline,
            'shipping' => $shipping,
            'digital_downloads' => $digital,
            'items' => $order->relationLoaded('items')
                ? $order->items->map(fn ($item) => [
                    'product_name' => $item->product_name,
                    'product_type' => $item->product_type?->value ?? $item->product_type,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'line_total' => $item->line_total,
                    'currency' => $item->currency,
                    'requires_shipping' => (bool) ($item->requires_shipping ?? false),
                ])->values()->all()
                : [],
        ];
    }

    /**
     * @return list<array{key: string, label: string, reached: bool, current: bool}>
     */
    private function timelineFor(Order $order): array
    {
        $status = $order->status;
        if ($status === OrderStatus::Cancelled) {
            return [
                ['key' => 'placed', 'label' => 'Placed', 'reached' => true, 'current' => false],
                ['key' => 'cancelled', 'label' => 'Cancelled', 'reached' => true, 'current' => true],
            ];
        }

        $steps = [
            OrderStatus::Pending->value => 'Placed',
            OrderStatus::AwaitingPayment->value => 'Awaiting payment',
            OrderStatus::Paid->value => 'Paid',
            OrderStatus::Processing->value => 'Processing',
            OrderStatus::Completed->value => 'Completed',
        ];

        $orderKeys = array_keys($steps);
        $currentKey = $status?->value ?? OrderStatus::Pending->value;
        $currentIndex = array_search($currentKey, $orderKeys, true);
        if ($currentIndex === false) {
            $currentIndex = 0;
        }

        $out = [];
        foreach ($steps as $key => $label) {
            $index = array_search($key, $orderKeys, true);
            $out[] = [
                'key' => $key,
                'label' => $label,
                'reached' => $index !== false && $index <= $currentIndex,
                'current' => $key === $currentKey,
            ];
        }

        return $out;
    }
}
