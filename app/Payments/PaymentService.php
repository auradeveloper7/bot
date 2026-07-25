<?php

namespace App\Payments;

use App\Billing\StoreSubscriptionService;
use App\Commerce\OrderService;
use App\Enums\PaymentMethod;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Enums\PlanStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Store;
use App\Models\StoreSubscription;
use App\Models\User;
use App\Notifications\NotificationDispatcher;
use App\Telegram\TelegramOperationalEventPublisher;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Trusted payment foundation for store orders and platform subscriptions.
 * Amounts/currencies come only from payable snapshots.
 * Card-to-card destination is snapshotted onto each payment (immutable for that payment).
 */
final class PaymentService
{
    public const DISK = 'local';

    public function __construct(
        private readonly OrderService $orders,
        private readonly StoreSubscriptionService $subscriptions,
        private readonly PaymentGateway $gateway,
        private readonly NotificationDispatcher $notifications,
        private readonly TelegramOperationalEventPublisher $telegramEvents,
    ) {}

    public function createForOrder(
        User $actor,
        Order $order,
        PaymentMethod $method,
        ?string $idempotencyKey = null,
    ): Payment {
        if (! Gate::forUser($actor)->allows('payOrder', [Payment::class, $order])) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        if ((int) $order->customer_user_id !== (int) $actor->id) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $amount = (int) $order->total_amount;
        $currency = (string) $order->currency;
        $this->assertPositiveMinor($amount, $currency);

        $destinationSnapshot = null;
        if ($method === PaymentMethod::CardToCard) {
            $store = Store::query()->whereKey($order->store_id)->first();
            if ($store === null || (int) $store->id !== (int) $order->store_id) {
                throw ValidationException::withMessages([
                    'store' => 'Store not found for this order.',
                ]);
            }
            $destinationSnapshot = CardToCardDestination::requireStoreDestination($store);
        }

        return $this->createPayment(
            actor: $actor,
            storeId: (int) $order->store_id,
            purpose: PaymentPurpose::StoreOrder,
            payable: $order,
            method: $method,
            amountMinor: $amount,
            currency: $currency,
            idempotencyKey: $idempotencyKey,
            destinationSnapshot: $destinationSnapshot,
            afterCreate: function (Payment $payment) use ($order): void {
                $this->orders->markAwaitingPaymentFromTrustedPayment($order);
            },
        );
    }

    public function createForSubscription(
        User $actor,
        StoreSubscription $subscription,
        PaymentMethod $method,
        ?string $idempotencyKey = null,
    ): Payment {
        $subscription->loadMissing('plan', 'store');
        $store = $subscription->store;
        if ($store === null || ! Gate::forUser($actor)->allows('paySubscription', [Payment::class, $subscription])) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        if ($subscription->status !== SubscriptionStatus::Pending) {
            throw ValidationException::withMessages([
                'subscription' => 'Only pending subscriptions can be paid.',
            ]);
        }

        $plan = $subscription->plan;
        if ($plan === null || $plan->status !== PlanStatus::Published) {
            throw ValidationException::withMessages([
                'plan' => 'Subscription plan is not payable.',
            ]);
        }

        $amount = (int) $plan->price_minor;
        $currency = (string) $plan->currency;
        $this->assertPositiveMinor($amount, $currency);

        $destinationSnapshot = null;
        if ($method === PaymentMethod::CardToCard) {
            $destinationSnapshot = CardToCardDestination::requirePlatformDestination();
        }

        return $this->createPayment(
            actor: $actor,
            storeId: (int) $subscription->store_id,
            purpose: PaymentPurpose::PlatformSubscription,
            payable: $subscription,
            method: $method,
            amountMinor: $amount,
            currency: $currency,
            idempotencyKey: $idempotencyKey,
            destinationSnapshot: $destinationSnapshot,
        );
    }

    /**
     * @param  array{payer_name?:string,transfer_reference?:string,transferred_at?:string}  $evidence
     */
    public function submitCardToCardEvidence(
        User $actor,
        Payment $payment,
        array $evidence,
        ?UploadedFile $receipt = null,
    ): Payment {
        if (! Gate::forUser($actor)->allows('submitEvidence', $payment)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        if ($payment->method !== PaymentMethod::CardToCard) {
            throw ValidationException::withMessages([
                'method' => 'Evidence is only accepted for card-to-card payments.',
            ]);
        }

        $payerName = trim((string) ($evidence['payer_name'] ?? ''));
        $transferReference = trim((string) ($evidence['transfer_reference'] ?? ''));
        $transferredAt = trim((string) ($evidence['transferred_at'] ?? ''));

        if ($payerName === '' || $transferReference === '' || $transferredAt === '') {
            throw ValidationException::withMessages([
                'evidence' => 'payer_name, transfer_reference, and transferred_at are required.',
            ]);
        }

        if (mb_strlen($payerName) > 120 || mb_strlen($transferReference) > 120) {
            throw ValidationException::withMessages([
                'evidence' => 'Evidence fields are too long.',
            ]);
        }

        try {
            $transferred = Carbon::parse($transferredAt);
        } catch (\Throwable) {
            throw ValidationException::withMessages([
                'transferred_at' => 'transferred_at must be a valid datetime.',
            ]);
        }

        return DB::transaction(function () use ($payment, $payerName, $transferReference, $transferred, $receipt): Payment {
            $row = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $this->assertSamePayment($payment, $row);

            if ($row->status !== PaymentStatus::Pending && $row->status !== PaymentStatus::AwaitingReview) {
                throw ValidationException::withMessages([
                    'status' => 'Payment cannot accept evidence in its current status.',
                ]);
            }

            if (! $row->status->canTransitionTo(PaymentStatus::AwaitingReview)
                && $row->status !== PaymentStatus::AwaitingReview) {
                throw ValidationException::withMessages([
                    'status' => 'Payment cannot move to awaiting review.',
                ]);
            }

            $meta = [
                'payer_name' => $payerName,
                'transfer_reference' => $transferReference,
                'transferred_at' => $transferred->toIso8601String(),
            ];

            if ($receipt === null) {
                throw ValidationException::withMessages([
                    'receipt' => 'A receipt image or PDF is required.',
                ]);
            }

            $stored = $this->storePrivateReceipt($row, $receipt);
            if ($row->receipt_path) {
                $this->deleteReceiptIfOwned($row, $row->receipt_path);
            }
            $row->receipt_path = $stored['storage_path'];
            $meta['receipt_original_name'] = $stored['original_name'];
            $meta['receipt_mime'] = $stored['mime_type'];

            $row->evidence_meta = $meta;
            $row->status = PaymentStatus::AwaitingReview;
            $row->awaiting_review_at = now();
            $row->failure_reason = null;
            $row->save();

            return $row->refresh();
        });
    }

    public function approveManualPayment(User $admin, Payment $payment): Payment
    {
        if (! Gate::forUser($admin)->allows('review', $payment)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        if ($payment->method !== PaymentMethod::CardToCard) {
            throw ValidationException::withMessages([
                'method' => 'Only card-to-card payments can be manually approved.',
            ]);
        }

        return $this->finalizeSuccess($admin, $payment, function (Payment $row) use ($admin): void {
            $row->reviewed_by_user_id = $admin->id;
            $row->reviewed_at = now();
        });
    }

    public function rejectManualPayment(User $admin, Payment $payment, ?string $reason = null): Payment
    {
        if (! Gate::forUser($admin)->allows('review', $payment)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        if ($payment->method !== PaymentMethod::CardToCard) {
            throw ValidationException::withMessages([
                'method' => 'Only card-to-card payments can be manually rejected.',
            ]);
        }

        return DB::transaction(function () use ($admin, $payment, $reason): Payment {
            $row = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $this->assertSamePayment($payment, $row);

            if ($row->status === PaymentStatus::Failed) {
                return $row->refresh();
            }

            if ($row->status !== PaymentStatus::AwaitingReview
                || ! $row->status->canTransitionTo(PaymentStatus::Failed)) {
                throw ValidationException::withMessages([
                    'status' => 'Payment cannot be rejected in its current status.',
                ]);
            }

            $row->status = PaymentStatus::Failed;
            $row->failed_at = now();
            $row->reviewed_by_user_id = $admin->id;
            $row->reviewed_at = now();
            $row->failure_reason = $this->sanitizeFailureReason($reason ?? 'Card-to-card payment rejected.');
            $row->save();

            $failed = $row->refresh();
            $this->notifications->notifyPaymentOutcome($failed);
            $this->telegramEvents->publishPaymentOutcome($failed);

            return $failed;
        });
    }

    /**
     * Apply a trusted gateway result. Amount/currency mismatches are rejected.
     *
     * @param  array{gateway_reference?:string,amount_minor?:int,currency?:string,failure_reason?:string}  $result
     */
    public function markTrustedGatewayResult(
        User $actor,
        Payment $payment,
        bool $succeeded,
        array $result = [],
    ): Payment {
        if (! Gate::forUser($actor)->allows('applyGatewayResult', $payment)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        if ($payment->method !== PaymentMethod::OnlineGateway) {
            throw ValidationException::withMessages([
                'method' => 'Gateway results apply only to online gateway payments.',
            ]);
        }

        if ($succeeded) {
            $this->assertGatewayAmountMatches($payment, $result);

            return $this->finalizeSuccess($actor, $payment, function (Payment $row) use ($result): void {
                $ref = isset($result['gateway_reference']) && is_string($result['gateway_reference'])
                    ? trim($result['gateway_reference'])
                    : null;
                if ($ref !== null && $ref !== '') {
                    $row->gateway_reference = mb_substr($ref, 0, 128);
                }
            });
        }

        return DB::transaction(function () use ($payment, $result): Payment {
            $row = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $this->assertSamePayment($payment, $row);

            if ($row->status === PaymentStatus::Failed || $row->status === PaymentStatus::Succeeded) {
                return $row->refresh();
            }

            if (! $row->status->canTransitionTo(PaymentStatus::Failed)) {
                throw ValidationException::withMessages([
                    'status' => 'Payment cannot be marked failed.',
                ]);
            }

            $row->status = PaymentStatus::Failed;
            $row->failed_at = now();
            $row->failure_reason = $this->sanitizeFailureReason(
                isset($result['failure_reason']) && is_string($result['failure_reason'])
                    ? $result['failure_reason']
                    : 'Online payment failed.',
            );
            if (isset($result['gateway_reference']) && is_string($result['gateway_reference'])) {
                $row->gateway_reference = mb_substr(trim($result['gateway_reference']), 0, 128);
            }
            $row->save();

            $failed = $row->refresh();
            $this->notifications->notifyPaymentOutcome($failed);
            $this->telegramEvents->publishPaymentOutcome($failed);

            return $failed;
        });
    }

    /**
     * Initiate online charge via bound gateway, then apply trusted result when immediate.
     */
    public function startOnlineCharge(User $actor, Payment $payment): Payment
    {
        if (! Gate::forUser($actor)->allows('pay', $payment)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        if ($payment->method !== PaymentMethod::OnlineGateway) {
            throw ValidationException::withMessages([
                'method' => 'Online charge requires online_gateway method.',
            ]);
        }

        $payment = DB::transaction(function () use ($payment): Payment {
            $row = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($row->status === PaymentStatus::Succeeded) {
                return $row->refresh();
            }
            if ($row->status !== PaymentStatus::Pending && $row->status !== PaymentStatus::Processing) {
                throw ValidationException::withMessages([
                    'status' => 'Payment cannot start online charge.',
                ]);
            }
            if ($row->status === PaymentStatus::Pending) {
                $row->status = PaymentStatus::Processing;
                $row->processing_at = now();
                $row->gateway_provider = $this->gateway instanceof FakePaymentGateway
                    ? FakePaymentGateway::PROVIDER
                    : 'unavailable';
                $row->save();
            }

            return $row->refresh();
        });

        $charge = $this->gateway->charge(new PaymentChargeRequest(
            publicReference: $payment->public_reference,
            amountMinor: (int) $payment->amount_minor,
            currency: (string) $payment->currency,
            storeId: (int) $payment->store_id,
            paymentId: (int) $payment->id,
        ));

        if (! $charge->accepted) {
            return $this->markTrustedGatewayResult($actor, $payment, false, [
                'failure_reason' => $charge->safeFailureReason ?? 'Gateway rejected charge.',
            ]);
        }

        if ($charge->succeeded) {
            return $this->markTrustedGatewayResult($actor, $payment, true, [
                'gateway_reference' => $charge->gatewayReference,
                'amount_minor' => $payment->amount_minor,
                'currency' => $payment->currency,
            ]);
        }

        if ($charge->safeFailureReason !== null) {
            return $this->markTrustedGatewayResult($actor, $payment, false, [
                'gateway_reference' => $charge->gatewayReference,
                'failure_reason' => $charge->safeFailureReason,
            ]);
        }

        return DB::transaction(function () use ($payment, $charge): Payment {
            $row = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($charge->gatewayReference !== null) {
                $row->gateway_reference = $charge->gatewayReference;
                $row->save();
            }

            return $row->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function handleGatewayCallback(User $actor, array $payload): Payment
    {
        $verified = $this->gateway->verifyCallback($payload);
        if (! $verified->accepted) {
            throw ValidationException::withMessages([
                'callback' => $verified->safeFailureReason ?? 'Rejected gateway callback.',
            ]);
        }

        $reference = isset($payload['public_reference']) && is_string($payload['public_reference'])
            ? $payload['public_reference']
            : null;
        if ($reference === null) {
            throw ValidationException::withMessages([
                'callback' => 'Missing payment reference.',
            ]);
        }

        $payment = Payment::query()->where('public_reference', $reference)->first();
        if ($payment === null) {
            throw ValidationException::withMessages([
                'callback' => 'Unknown payment reference.',
            ]);
        }

        if (! Gate::forUser($actor)->allows('applyGatewayResult', $payment)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $metaAmount = $verified->safeMeta['amount_minor'] ?? null;
        $metaCurrency = $verified->safeMeta['currency'] ?? null;

        if ($verified->succeeded) {
            return $this->markTrustedGatewayResult($actor, $payment, true, [
                'gateway_reference' => $verified->gatewayReference,
                'amount_minor' => is_numeric($metaAmount) ? (int) $metaAmount : null,
                'currency' => is_string($metaCurrency) ? $metaCurrency : null,
            ]);
        }

        return $this->markTrustedGatewayResult($actor, $payment, false, [
            'gateway_reference' => $verified->gatewayReference,
            'failure_reason' => $verified->safeFailureReason,
        ]);
    }

    public function cancel(User $actor, Payment $payment): Payment
    {
        if (! Gate::forUser($actor)->allows('cancel', $payment)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return DB::transaction(function () use ($payment): Payment {
            $row = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($row->status === PaymentStatus::Cancelled) {
                return $row->refresh();
            }
            if ($row->status->isTerminal() || ! $row->status->canTransitionTo(PaymentStatus::Cancelled)) {
                throw ValidationException::withMessages([
                    'status' => 'Payment cannot be cancelled.',
                ]);
            }
            $row->status = PaymentStatus::Cancelled;
            $row->cancelled_at = now();
            $row->save();

            return $row->refresh();
        });
    }

    public function expire(Payment $payment): Payment
    {
        return DB::transaction(function () use ($payment): Payment {
            $row = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($row->status === PaymentStatus::Expired) {
                return $row->refresh();
            }
            if ($row->status->isTerminal() || ! $row->status->canTransitionTo(PaymentStatus::Expired)) {
                throw ValidationException::withMessages([
                    'status' => 'Payment cannot be expired.',
                ]);
            }
            $row->status = PaymentStatus::Expired;
            $row->expired_at = now();
            $row->save();

            return $row->refresh();
        });
    }

    public function findForPayer(User $actor, string $publicReference): Payment
    {
        $payment = Payment::query()->where('public_reference', $publicReference)->first();
        if ($payment === null || ! Gate::forUser($actor)->allows('view', $payment)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $payment;
    }

    public function findForStoreOwner(User $actor, string $publicReference): Payment
    {
        $payment = Payment::query()->where('public_reference', $publicReference)->first();
        if ($payment === null || ! Gate::forUser($actor)->allows('viewStorePayment', $payment)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $payment;
    }

    /**
     * Store-owner payment inbox (order payments for the actor's current store).
     *
     * @return Collection<int, Payment>
     */
    public function listForStoreOwner(User $actor, ?PaymentStatus $status = null): Collection
    {
        $store = $this->orders->resolveCurrentStore($actor);

        $query = Payment::query()
            ->with(['payer', 'payable'])
            ->where('store_id', $store->id)
            ->where('purpose', PaymentPurpose::StoreOrder)
            ->orderByDesc('id');

        if ($status !== null) {
            $query->where('status', $status);
        }

        return $query->get()->filter(
            fn (Payment $payment): bool => Gate::forUser($actor)->allows('viewStorePayment', $payment)
        )->values();
    }

    public function findForStoreOwnerById(User $actor, int $paymentId): Payment
    {
        $store = $this->orders->resolveCurrentStore($actor);

        $payment = Payment::query()
            ->with(['payer', 'payable', 'store'])
            ->where('store_id', $store->id)
            ->whereKey($paymentId)
            ->first();

        if ($payment === null || ! Gate::forUser($actor)->allows('viewStorePayment', $payment)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $payment;
    }

    /**
     * @return Collection<int, Payment>
     */
    public function listAwaitingReviewForPlatform(User $admin): Collection
    {
        if (! Gate::forUser($admin)->allows('reviewAny', Payment::class)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return Payment::query()
            ->with(['store', 'payer'])
            ->where('method', PaymentMethod::CardToCard)
            ->where('status', PaymentStatus::AwaitingReview)
            ->orderBy('awaiting_review_at')
            ->orderBy('id')
            ->get();
    }

    public function findForPlatformReview(User $admin, int $paymentId): Payment
    {
        if (! Gate::forUser($admin)->allows('reviewAny', Payment::class)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $payment = Payment::query()->with(['store', 'payer', 'payable'])->whereKey($paymentId)->first();
        if ($payment === null) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $payment;
    }

    /**
     * @return resource|null
     */
    public function openReceiptStream(User $admin, Payment $payment)
    {
        if (! Gate::forUser($admin)->allows('review', $payment)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        if ($payment->receipt_path === null || $payment->receipt_path === '') {
            throw ValidationException::withMessages([
                'receipt' => 'No receipt on file.',
            ]);
        }

        if (! $this->pathBelongsToPayment($payment, $payment->receipt_path)) {
            throw new RuntimeException('Invalid receipt path.');
        }

        if (! Storage::disk(self::DISK)->exists($payment->receipt_path)) {
            throw ValidationException::withMessages([
                'receipt' => 'Receipt file is missing.',
            ]);
        }

        return Storage::disk(self::DISK)->readStream($payment->receipt_path);
    }

    /**
     * @param  callable(Payment):void|null  $mutate
     */
    private function finalizeSuccess(User $actor, Payment $payment, ?callable $mutate = null): Payment
    {
        return DB::transaction(function () use ($actor, $payment, $mutate): Payment {
            $row = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $this->assertSamePayment($payment, $row);

            // Idempotent: already succeeded — do not re-apply payable effects.
            if ($row->status === PaymentStatus::Succeeded) {
                return $row->refresh();
            }

            if (! $row->status->canTransitionTo(PaymentStatus::Succeeded)) {
                throw ValidationException::withMessages([
                    'status' => 'Payment cannot be marked succeeded.',
                ]);
            }

            if ($mutate !== null) {
                $mutate($row);
            }

            $row->status = PaymentStatus::Succeeded;
            $row->succeeded_at = now();
            $row->failure_reason = null;
            $row->save();

            $this->applyPayableEffects($actor, $row);

            $succeeded = $row->refresh();
            $this->notifications->notifyPaymentOutcome($succeeded);
            $this->telegramEvents->publishPaymentOutcome($succeeded);

            if ($succeeded->purpose === PaymentPurpose::StoreOrder) {
                $order = Order::query()->whereKey($succeeded->payable_id)->first();
                if ($order !== null) {
                    $this->notifications->notifyDigitalOrderPaid($order);
                }
            }

            return $succeeded;
        });
    }

    private function applyPayableEffects(User $actor, Payment $payment): void
    {
        if ($payment->purpose === PaymentPurpose::StoreOrder) {
            $order = Order::query()->whereKey($payment->payable_id)->lockForUpdate()->first();
            if ($order === null || (int) $order->store_id !== (int) $payment->store_id) {
                throw ValidationException::withMessages([
                    'order' => 'Linked order is invalid for this payment.',
                ]);
            }
            if ((int) $order->total_amount !== (int) $payment->amount_minor
                || strtoupper((string) $order->currency) !== strtoupper((string) $payment->currency)) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment amount does not match order snapshot.',
                ]);
            }
            $this->orders->markPaidFromTrustedPayment($order);

            return;
        }

        if ($payment->purpose === PaymentPurpose::PlatformSubscription) {
            $subscription = StoreSubscription::query()
                ->whereKey($payment->payable_id)
                ->lockForUpdate()
                ->first();
            if ($subscription === null || (int) $subscription->store_id !== (int) $payment->store_id) {
                throw ValidationException::withMessages([
                    'subscription' => 'Linked subscription is invalid for this payment.',
                ]);
            }
            $this->subscriptions->activate(
                $actor,
                $subscription,
                StoreSubscriptionService::SOURCE_PAYMENT_SERVICE,
            );

            return;
        }

        throw ValidationException::withMessages([
            'purpose' => 'Unsupported payment purpose.',
        ]);
    }

    /**
     * @param  array{card_number: string, card_holder_name: string, instructions: string|null, source: string, snapshotted_at: string}|null  $destinationSnapshot
     * @param  callable(Payment):void|null  $afterCreate
     */
    private function createPayment(
        User $actor,
        int $storeId,
        PaymentPurpose $purpose,
        Order|StoreSubscription $payable,
        PaymentMethod $method,
        int $amountMinor,
        string $currency,
        ?string $idempotencyKey,
        ?array $destinationSnapshot = null,
        ?callable $afterCreate = null,
    ): Payment {
        $key = $idempotencyKey !== null ? trim($idempotencyKey) : null;
        if ($key === '') {
            $key = null;
        }
        if ($key !== null && mb_strlen($key) > 128) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'Idempotency key is too long.',
            ]);
        }

        return DB::transaction(function () use (
            $actor,
            $storeId,
            $purpose,
            $payable,
            $method,
            $amountMinor,
            $currency,
            $key,
            $destinationSnapshot,
            $afterCreate,
        ): Payment {
            Store::query()->whereKey($storeId)->lockForUpdate()->firstOrFail();

            if ($key !== null) {
                $existing = Payment::query()
                    ->where('store_id', $storeId)
                    ->where('idempotency_key', $key)
                    ->lockForUpdate()
                    ->first();
                if ($existing !== null) {
                    $this->assertIdempotentMatch(
                        $existing,
                        $actor,
                        $purpose,
                        $payable,
                        $method,
                        $amountMinor,
                        $currency,
                    );

                    return $existing->refresh();
                }
            }

            $payment = Payment::query()->create([
                'public_reference' => $this->nextPublicReference(),
                'store_id' => $storeId,
                'payer_user_id' => $actor->id,
                'purpose' => $purpose,
                'payable_type' => $payable::class,
                'payable_id' => $payable->id,
                'method' => $method,
                'status' => PaymentStatus::Pending,
                'amount_minor' => $amountMinor,
                'currency' => strtoupper($currency),
                'idempotency_key' => $key,
                'destination_snapshot' => $destinationSnapshot,
            ]);

            if ($afterCreate !== null) {
                $afterCreate($payment);
            }

            if ($method === PaymentMethod::OnlineGateway) {
                return $this->startOnlineCharge($actor, $payment);
            }

            return $payment->refresh();
        });
    }

    private function assertIdempotentMatch(
        Payment $existing,
        User $actor,
        PaymentPurpose $purpose,
        Order|StoreSubscription $payable,
        PaymentMethod $method,
        int $amountMinor,
        string $currency,
    ): void {
        if ((int) $existing->payer_user_id !== (int) $actor->id
            || $existing->purpose !== $purpose
            || $existing->payable_type !== $payable::class
            || (int) $existing->payable_id !== (int) $payable->id
            || $existing->method !== $method
            || (int) $existing->amount_minor !== $amountMinor
            || strtoupper((string) $existing->currency) !== strtoupper($currency)) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'Idempotency key was reused with different payment parameters.',
            ]);
        }
    }

    /**
     * @param  array{gateway_reference?:string,amount_minor?:int|null,currency?:string|null}  $result
     */
    private function assertGatewayAmountMatches(Payment $payment, array $result): void
    {
        if (array_key_exists('amount_minor', $result) && $result['amount_minor'] !== null) {
            if ((int) $result['amount_minor'] !== (int) $payment->amount_minor) {
                throw ValidationException::withMessages([
                    'amount' => 'Gateway amount does not match payment.',
                ]);
            }
        }
        if (array_key_exists('currency', $result) && is_string($result['currency']) && $result['currency'] !== '') {
            if (strtoupper($result['currency']) !== strtoupper((string) $payment->currency)) {
                throw ValidationException::withMessages([
                    'currency' => 'Gateway currency does not match payment.',
                ]);
            }
        }
    }

    private function assertPositiveMinor(int $amount, string $currency): void
    {
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Payment amount must be a positive integer in minor units.',
            ]);
        }
        if (trim($currency) === '') {
            throw ValidationException::withMessages([
                'currency' => 'Payment currency is required.',
            ]);
        }
    }

    private function assertSamePayment(Payment $expected, Payment $locked): void
    {
        if ((int) $expected->id !== (int) $locked->id
            || (int) $expected->store_id !== (int) $locked->store_id) {
            throw new AuthorizationException('This action is unauthorized.');
        }
    }

    private function nextPublicReference(): string
    {
        return 'PAY-'.Str::upper((string) Str::ulid());
    }

    private function sanitizeFailureReason(string $reason): string
    {
        $clean = trim(strip_tags($reason));
        $clean = preg_replace('/\s+/', ' ', $clean) ?? $clean;
        // Strip anything that looks like a card/secret fragment.
        $clean = preg_replace('/\b(?:\d[ -]*?){13,19}\b/', '[redacted]', $clean) ?? $clean;

        return mb_substr($clean, 0, 255);
    }

    /**
     * @return array{original_name:string,storage_path:string,mime_type:string}
     */
    private function storePrivateReceipt(Payment $payment, UploadedFile $file): array
    {
        $mime = (string) ($file->getMimeType() ?: 'application/octet-stream');
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        if (! in_array($mime, $allowed, true)) {
            throw ValidationException::withMessages([
                'receipt' => 'Receipt must be an image or PDF.',
            ]);
        }
        if (($file->getSize() ?: 0) > 5 * 1024 * 1024) {
            throw ValidationException::withMessages([
                'receipt' => 'Receipt file is too large.',
            ]);
        }

        $original = $this->sanitizeOriginalName($file->getClientOriginalName() ?: 'receipt');
        $extension = strtolower($file->guessExtension() ?: pathinfo($original, PATHINFO_EXTENSION) ?: 'bin');
        $storedName = Str::uuid()->toString().'.'.$extension;
        $directory = $this->receiptDirectory($payment);

        $path = $file->storeAs($directory, $storedName, self::DISK);
        if (! is_string($path) || $path === '' || ! $this->pathBelongsToPayment($payment, $path)) {
            throw new RuntimeException('Failed to store payment receipt privately.');
        }

        return [
            'original_name' => $original,
            'storage_path' => $path,
            'mime_type' => $mime,
        ];
    }

    private function deleteReceiptIfOwned(Payment $payment, string $path): void
    {
        if (! $this->pathBelongsToPayment($payment, $path)) {
            return;
        }
        Storage::disk(self::DISK)->delete($path);
    }

    private function pathBelongsToPayment(Payment $payment, string $path): bool
    {
        $normalized = str_replace('\\', '/', ltrim($path, '/'));
        $prefix = $this->receiptDirectory($payment).'/';

        return str_starts_with($normalized, $prefix) && ! str_contains($normalized, '..');
    }

    private function receiptDirectory(Payment $payment): string
    {
        return 'stores/'.$payment->store_id.'/payments/'.$payment->id.'/receipts';
    }

    private function sanitizeOriginalName(string $name): string
    {
        $base = basename(str_replace(["\0", '\\'], '', $name));
        $base = preg_replace('/[^\w.\- ()\p{L}]+/u', '_', $base) ?? 'receipt';

        return mb_substr($base, 0, 180);
    }
}
