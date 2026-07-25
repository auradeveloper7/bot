<?php

namespace App\Telegram;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Store;
use App\Models\StoreSubscription;
use App\Models\StoreTrial;

/**
 * Plain-text Telegram operational message bodies (Phase 9.5). No HTML/Markdown.
 */
final class TelegramOperationalMessageFormatter
{
    public function orderNew(Store $store, Order $order, ?string $customerName = null): string
    {
        $lines = [
            'New order for '.$this->plain($store->name !== '' ? $store->name : 'your store').'.',
            'Order: '.$this->plain((string) $order->order_number),
            'Total: '.$this->money((int) $order->total_amount, (string) $order->currency),
        ];

        if ($customerName !== null && trim($customerName) !== '') {
            $lines[] = 'Customer: '.$this->plain($customerName);
        }

        return implode("\n", $lines);
    }

    public function orderStatus(Store $store, Order $order, OrderStatus $status): string
    {
        return implode("\n", [
            'Order update from '.$this->plain($store->name !== '' ? $store->name : 'store').'.',
            'Order: '.$this->plain((string) $order->order_number),
            'Status: '.$this->orderStatusLabel($status),
        ]);
    }

    public function paymentOutcome(Store $store, Payment $payment, ?string $orderNumber = null): string
    {
        $result = $payment->status === PaymentStatus::Succeeded ? 'succeeded' : 'failed';
        $lines = [
            'Payment '.$result.' for '.$this->plain($store->name !== '' ? $store->name : 'store').'.',
            'Reference: '.$this->plain((string) $payment->public_reference),
            'Amount: '.$this->money((int) $payment->amount_minor, (string) $payment->currency),
        ];

        if ($orderNumber !== null && trim($orderNumber) !== '') {
            $lines[] = 'Order: '.$this->plain($orderNumber);
        }

        return implode("\n", $lines);
    }

    public function subscriptionWarning(Store $store, StoreSubscription $subscription, string $event): string
    {
        $lines = [
            'Subscription '.$this->plain($event).' for '.$this->plain($store->name !== '' ? $store->name : 'store').'.',
            'Status: '.$this->plain($subscription->status?->value ?? $event),
        ];

        if ($subscription->ends_at !== null) {
            $lines[] = 'Ends at: '.$subscription->ends_at->toIso8601String();
        }

        return implode("\n", $lines);
    }

    public function trialWarning(Store $store, StoreTrial $trial, string $event): string
    {
        $lines = [
            'Trial '.$this->plain($event).' for '.$this->plain($store->name !== '' ? $store->name : 'store').'.',
            'Status: '.$this->plain($trial->status?->value ?? $event),
        ];

        if ($trial->ends_at !== null) {
            $lines[] = 'Ends at: '.$trial->ends_at->toIso8601String();
        }

        return implode("\n", $lines);
    }

    public function orderStatusLabel(OrderStatus $status): string
    {
        return match ($status) {
            OrderStatus::Pending => 'Pending',
            OrderStatus::AwaitingPayment => 'Awaiting payment',
            OrderStatus::Paid => 'Paid',
            OrderStatus::Processing => 'Processing',
            OrderStatus::Completed => 'Completed',
            OrderStatus::Cancelled => 'Cancelled',
        };
    }

    private function money(int $amountMinor, string $currency): string
    {
        $currency = strtoupper(trim($currency));
        if ($currency === '') {
            $currency = 'IRR';
        }

        return number_format($amountMinor, 0, '.', ',').' '.$this->plain($currency);
    }

    private function plain(string $value): string
    {
        $clean = str_replace(["\r", "\n", "\t"], ' ', trim($value));
        $clean = preg_replace('/\s+/', ' ', $clean) ?? $clean;

        return mb_substr($clean, 0, 200);
    }
}
