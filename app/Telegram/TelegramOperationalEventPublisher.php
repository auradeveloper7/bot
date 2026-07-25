<?php

namespace App\Telegram;

use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Store;
use App\Models\StoreSubscription;
use App\Models\StoreTrial;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Safe, after-commit Telegram operational event publisher (Phase 9.5).
 * Never throws into business flows; skips quietly when recipient/store missing.
 */
final class TelegramOperationalEventPublisher
{
    /** @var list<string> */
    private const SUBSCRIPTION_WARNING_EVENTS = ['suspended', 'cancelled', 'expired'];

    /** @var list<string> */
    private const TRIAL_WARNING_EVENTS = ['cancelled', 'expired'];

    public function __construct(
        private readonly TelegramOperationalNotifier $notifier,
        private readonly TelegramOperationalMessageFormatter $formatter,
    ) {}

    public function publishOrderNew(Order $order): void
    {
        $orderId = (int) $order->id;
        $this->afterCommitSafe(function () use ($orderId): void {
            $order = Order::query()->with(['customer', 'store'])->find($orderId);
            if ($order === null) {
                return;
            }

            $store = $order->store ?? Store::query()->find($order->store_id);
            if ($store === null || (int) $store->id !== (int) $order->store_id) {
                return;
            }

            $owner = $store->owner;
            if (! $owner instanceof User) {
                return;
            }

            $customerName = $order->customer?->name;

            $this->notifier->enqueue(
                $store,
                $owner,
                TelegramOperationalEventType::ORDER_NEW,
                sprintf('tg:order_new:%d:%d:%d', (int) $store->id, (int) $order->id, (int) $owner->id),
                $this->formatter->orderNew($store, $order, $customerName),
                'order',
                (int) $order->id,
            );
        });
    }

    public function publishOrderStatus(Order $order): void
    {
        $orderId = (int) $order->id;
        $this->afterCommitSafe(function () use ($orderId): void {
            $order = Order::query()->with(['customer', 'store'])->find($orderId);
            if ($order === null) {
                return;
            }

            $store = $order->store ?? Store::query()->find($order->store_id);
            if ($store === null || (int) $store->id !== (int) $order->store_id) {
                return;
            }

            $customer = $order->customer;
            if (! $customer instanceof User) {
                return;
            }

            if ((int) $customer->id !== (int) $order->customer_user_id) {
                return;
            }

            $status = $order->status;
            if ($status === null) {
                return;
            }

            $this->notifier->enqueue(
                $store,
                $customer,
                TelegramOperationalEventType::ORDER_STATUS,
                sprintf(
                    'tg:order_status:%d:%d:%s:%d',
                    (int) $store->id,
                    (int) $order->id,
                    $status->value,
                    (int) $customer->id,
                ),
                $this->formatter->orderStatus($store, $order, $status),
                'order',
                (int) $order->id,
            );
        });
    }

    public function publishPaymentOutcome(Payment $payment): void
    {
        $paymentId = (int) $payment->id;
        $this->afterCommitSafe(function () use ($paymentId): void {
            $payment = Payment::query()->with(['payer', 'store', 'payable'])->find($paymentId);
            if ($payment === null) {
                return;
            }

            if ($payment->purpose !== PaymentPurpose::StoreOrder) {
                return;
            }

            if ($payment->status !== PaymentStatus::Succeeded && $payment->status !== PaymentStatus::Failed) {
                return;
            }

            $store = $payment->store ?? Store::query()->find($payment->store_id);
            if ($store === null || (int) $store->id !== (int) $payment->store_id) {
                return;
            }

            $customer = $payment->payer;
            if (! $customer instanceof User) {
                return;
            }

            if ((int) $customer->id !== (int) $payment->payer_user_id) {
                return;
            }

            $orderNumber = null;
            $payable = $payment->payable;
            if ($payable instanceof Order && (int) $payable->store_id === (int) $store->id) {
                $orderNumber = (string) $payable->order_number;
            }

            $this->notifier->enqueue(
                $store,
                $customer,
                TelegramOperationalEventType::PAYMENT_OUTCOME,
                sprintf(
                    'tg:payment:%d:%d:%s:%d',
                    (int) $store->id,
                    (int) $payment->id,
                    $payment->status->value,
                    (int) $customer->id,
                ),
                $this->formatter->paymentOutcome($store, $payment, $orderNumber),
                'payment',
                (int) $payment->id,
            );
        });
    }

    public function publishSubscriptionWarning(StoreSubscription $subscription, string $event): void
    {
        $event = strtolower(trim($event));
        if (! in_array($event, self::SUBSCRIPTION_WARNING_EVENTS, true)) {
            return;
        }

        $subscriptionId = (int) $subscription->id;
        $this->afterCommitSafe(function () use ($subscriptionId, $event): void {
            $subscription = StoreSubscription::query()->with('store')->find($subscriptionId);
            if ($subscription === null) {
                return;
            }

            $store = $subscription->store ?? Store::query()->find($subscription->store_id);
            if ($store === null || (int) $store->id !== (int) $subscription->store_id) {
                return;
            }

            $owner = $store->owner;
            if (! $owner instanceof User) {
                return;
            }

            $this->notifier->enqueue(
                $store,
                $owner,
                TelegramOperationalEventType::BILLING_WARNING,
                sprintf(
                    'tg:subscription:%d:%d:%s:%d',
                    (int) $store->id,
                    (int) $subscription->id,
                    $event,
                    (int) $owner->id,
                ),
                $this->formatter->subscriptionWarning($store, $subscription, $event),
                'store_subscription',
                (int) $subscription->id,
            );
        });
    }

    public function publishTrialWarning(StoreTrial $trial, string $event): void
    {
        $event = strtolower(trim($event));
        if (! in_array($event, self::TRIAL_WARNING_EVENTS, true)) {
            return;
        }

        $trialId = (int) $trial->id;
        $this->afterCommitSafe(function () use ($trialId, $event): void {
            $trial = StoreTrial::query()->with('store')->find($trialId);
            if ($trial === null) {
                return;
            }

            $store = $trial->store ?? Store::query()->find($trial->store_id);
            if ($store === null || (int) $store->id !== (int) $trial->store_id) {
                return;
            }

            $owner = $store->owner;
            if (! $owner instanceof User) {
                return;
            }

            $this->notifier->enqueue(
                $store,
                $owner,
                TelegramOperationalEventType::BILLING_WARNING,
                sprintf(
                    'tg:trial:%d:%d:%s:%d',
                    (int) $store->id,
                    (int) $trial->id,
                    $event,
                    (int) $owner->id,
                ),
                $this->formatter->trialWarning($store, $trial, $event),
                'store_trial',
                (int) $trial->id,
            );
        });
    }

    /**
     * @param  callable(): void  $callback
     */
    private function afterCommitSafe(callable $callback): void
    {
        $run = function () use ($callback): void {
            try {
                $callback();
            } catch (Throwable $e) {
                Log::warning('telegram.operational.publish_failed', [
                    'error_class' => $e::class,
                ]);
            }
        };

        if (DB::transactionLevel() > 0) {
            DB::afterCommit($run);

            return;
        }

        $run();
    }
}
