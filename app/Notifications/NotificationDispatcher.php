<?php

namespace App\Notifications;

use App\Enums\NotificationAudience;
use App\Enums\NotificationCategory;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Enums\ProductType;
use App\Enums\Role;
use App\Enums\StoreMembershipStatus;
use App\Entitlements\EntitlementEvaluationService;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Referral;
use App\Models\Store;
use App\Models\StoreMembership;
use App\Models\StoreSubscription;
use App\Models\StoreTrial;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Trusted notification writer. Never performs business actions.
 * Failures are swallowed so callers' successful state changes are preserved.
 */
final class NotificationDispatcher
{
    public function __construct(
        private readonly EntitlementEvaluationService $entitlements,
    ) {}

    public function dispatch(User $recipient, NotificationPayload $payload): void
    {
        $this->safeAfterCommit(function () use ($recipient, $payload): void {
            $fresh = User::query()->find($recipient->id);
            if ($fresh === null) {
                return;
            }
            $fresh->notify(new InternalDatabaseNotification($payload));
        });
    }

    /**
     * @param  iterable<int, User>  $recipients
     */
    public function dispatchMany(iterable $recipients, NotificationPayload $payload): void
    {
        $ids = [];
        foreach ($recipients as $user) {
            if ($user instanceof User) {
                $ids[] = (int) $user->id;
            }
        }
        $ids = array_values(array_unique(array_filter($ids)));
        if ($ids === []) {
            return;
        }

        $this->safeAfterCommit(function () use ($ids, $payload): void {
            $users = User::query()->whereIn('id', $ids)->get();
            foreach ($users as $user) {
                try {
                    $user->notify(new InternalDatabaseNotification($payload));
                } catch (Throwable $e) {
                    Log::warning('notification.recipient_failed', [
                        'user_id' => $user->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        });
    }

    public function notifyNewOrder(Order $order): void
    {
        $store = Store::query()->find($order->store_id);
        if ($store === null) {
            return;
        }

        $payload = new NotificationPayload(
            title: 'New order',
            message: 'Order '.$order->order_number.' was placed.',
            category: NotificationCategory::Order,
            actionUrl: '/store/orders/'.$order->id,
            storeId: (int) $store->id,
            referenceType: 'order',
            referenceId: (int) $order->id,
            audience: NotificationAudience::StoreOwner->value,
        );

        $this->dispatchMany($this->storeStaffRecipients($store), $payload);
    }

    public function notifyPaymentOutcome(Payment $payment): void
    {
        $status = $payment->status;
        if ($status === null) {
            return;
        }

        $label = match ($status) {
            PaymentStatus::Succeeded => 'succeeded',
            PaymentStatus::Failed => 'failed',
            default => null,
        };
        if ($label === null) {
            return;
        }

        $title = 'Payment '.$label;
        $message = 'Payment '.$payment->public_reference.' '.$label.'.';

        if ($payment->purpose === PaymentPurpose::StoreOrder) {
            $payer = User::query()->find($payment->payer_user_id);
            $store = Store::query()->find($payment->store_id);
            if ($payer === null || $store === null) {
                return;
            }
            $this->dispatch($payer, new NotificationPayload(
                title: $title,
                message: $message,
                category: NotificationCategory::Payment,
                actionUrl: $this->customerPaymentActionUrl($payer, $store, $payment),
                storeId: (int) $payment->store_id,
                referenceType: 'payment',
                referenceId: (int) $payment->id,
                audience: NotificationAudience::Customer->value,
            ));

            return;
        }

        if ($payment->purpose === PaymentPurpose::PlatformSubscription) {
            $store = Store::query()->find($payment->store_id);
            $owner = $store?->owner;
            if ($owner === null) {
                return;
            }
            $this->dispatch($owner, new NotificationPayload(
                title: $title,
                message: $message,
                category: NotificationCategory::Payment,
                actionUrl: '/store/billing/subscription',
                storeId: (int) $payment->store_id,
                referenceType: 'payment',
                referenceId: (int) $payment->id,
                audience: NotificationAudience::StoreOwner->value,
            ));
        }
    }

    public function notifyDigitalOrderPaid(Order $order): void
    {
        $order->loadMissing('items');
        $hasDigital = $order->items->contains(function ($item): bool {
            $type = $item->product_type;
            if ($type instanceof ProductType) {
                return $type === ProductType::Digital;
            }

            return (string) $type === ProductType::Digital->value;
        });

        if (! $hasDigital) {
            return;
        }

        $customer = User::query()->find($order->customer_user_id);
        $store = Store::query()->find($order->store_id);
        if ($customer === null || $store === null) {
            return;
        }

        $eligible = $this->entitlements->isActive($store, 'digital_delivery');
        $message = $eligible
            ? 'Digital files are available for order '.$order->order_number.'.'
            : 'Digital files for order '.$order->order_number.' will be available soon.';

        $this->dispatch($customer, new NotificationPayload(
            title: $eligible ? 'Digital files available' : 'Digital files coming soon',
            message: $message,
            category: NotificationCategory::DigitalDelivery,
            actionUrl: null,
            storeId: (int) $store->id,
            referenceType: 'order',
            referenceId: (int) $order->id,
            audience: NotificationAudience::Customer->value,
        ));
    }

    public function notifySubscriptionEvent(StoreSubscription $subscription, string $event): void
    {
        $allowed = ['activated', 'suspended', 'cancelled', 'expired'];
        if (! in_array($event, $allowed, true)) {
            return;
        }

        $store = Store::query()->find($subscription->store_id);
        $owner = $store?->owner;
        if ($owner === null) {
            return;
        }

        $this->dispatch($owner, new NotificationPayload(
            title: 'Subscription '.$event,
            message: 'Your store subscription was '.$event.'.',
            category: NotificationCategory::Subscription,
            actionUrl: '/store/billing/subscription',
            storeId: (int) $subscription->store_id,
            referenceType: 'subscription',
            referenceId: (int) $subscription->id,
            audience: NotificationAudience::StoreOwner->value,
        ));
    }

    public function notifyTrialEvent(StoreTrial $trial, string $event): void
    {
        $allowed = ['started', 'cancelled', 'expired'];
        if (! in_array($event, $allowed, true)) {
            return;
        }

        $store = Store::query()->find($trial->store_id);
        $owner = $store?->owner;
        if ($owner === null) {
            return;
        }

        $this->dispatch($owner, new NotificationPayload(
            title: 'Trial '.$event,
            message: 'Your store trial was '.$event.'.',
            category: NotificationCategory::Trial,
            actionUrl: '/store/billing/trial',
            storeId: (int) $trial->store_id,
            referenceType: 'trial',
            referenceId: (int) $trial->id,
            audience: NotificationAudience::StoreOwner->value,
        ));
    }

    public function notifyReferralRewarded(Referral $referral): void
    {
        $store = Store::query()->find($referral->store_id);
        if ($store === null) {
            return;
        }

        $referrer = User::query()->find($referral->referrer_user_id);
        if ($referrer !== null) {
            $this->dispatch($referrer, new NotificationPayload(
                title: 'Referral rewarded',
                message: 'Your referral was rewarded.',
                category: NotificationCategory::Referral,
                actionUrl: '/shop/'.$store->id.'/referral',
                storeId: (int) $store->id,
                referenceType: 'referral',
                referenceId: (int) $referral->id,
                audience: NotificationAudience::Customer->value,
            ));
        }

        $referred = User::query()->find($referral->referred_user_id);
        if ($referred !== null) {
            $this->dispatch($referred, new NotificationPayload(
                title: 'Referral reward received',
                message: 'You received a referral reward.',
                category: NotificationCategory::Referral,
                actionUrl: '/shop/'.$store->id.'/rewards',
                storeId: (int) $store->id,
                referenceType: 'referral',
                referenceId: (int) $referral->id,
                audience: NotificationAudience::Customer->value,
            ));
        }
    }

    /**
     * @return list<User>
     */
    private function storeStaffRecipients(Store $store): array
    {
        $out = [];
        $owner = User::query()->find($store->owner_user_id);
        if ($owner !== null && $owner->hasRole(Role::StoreOwner)) {
            $out[(int) $owner->id] = $owner;
        }

        $adminIds = StoreMembership::query()
            ->where('store_id', $store->id)
            ->where('status', StoreMembershipStatus::Active)
            ->pluck('user_id')
            ->all();

        if ($adminIds !== []) {
            $admins = User::query()
                ->whereIn('id', $adminIds)
                ->where('role', Role::StoreAdmin)
                ->get();
            foreach ($admins as $admin) {
                $out[(int) $admin->id] = $admin;
            }
        }

        return array_values($out);
    }

    private function customerPaymentActionUrl(User $customer, Store $store, Payment $payment): string
    {
        $reference = (string) $payment->public_reference;
        if ($customer->telegram_user_id !== null && is_string($store->slug) && $store->slug !== '') {
            return route('miniapp.payments.show', [
                'store' => $store->slug,
                'payment' => $reference,
            ], absolute: false);
        }

        return route('payments.show', $reference, absolute: false);
    }

    private function safeAfterCommit(callable $callback): void
    {
        $runner = function () use ($callback): void {
            try {
                $callback();
            } catch (Throwable $e) {
                Log::warning('notification.dispatch_failed', [
                    'error' => $e->getMessage(),
                ]);
            }
        };

        try {
            if (DB::transactionLevel() > 0) {
                DB::afterCommit($runner);
            } else {
                $runner();
            }
        } catch (Throwable $e) {
            Log::warning('notification.schedule_failed', [
                'error' => $e->getMessage(),
            ]);
        }
    }
}
