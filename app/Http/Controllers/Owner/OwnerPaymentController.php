<?php

namespace App\Http\Controllers\Owner;

use App\Commerce\OrderService;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\OwnerPaymentRejectRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Payments\PaymentService;
use App\Tenancy\CurrentStoreResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OwnerPaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly OrderService $orders,
        private readonly CurrentStoreResolver $stores,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $store = $this->orders->resolveCurrentStore($user);

        $filter = (string) $request->query('filter', 'all');
        $status = match ($filter) {
            'awaiting_review' => PaymentStatus::AwaitingReview,
            'succeeded' => PaymentStatus::Succeeded,
            'failed' => PaymentStatus::Failed,
            default => null,
        };

        $payments = $this->payments->listForStoreOwner($user, $status)
            ->map(fn (Payment $payment) => $this->listPayload($payment, $user))
            ->values();

        return Inertia::render('Owner/Payments/Index', [
            ...$this->shellProps($request, $store),
            'payments' => $payments,
            'filter' => in_array($filter, ['all', 'awaiting_review', 'succeeded', 'failed'], true)
                ? $filter
                : 'all',
            'status' => session('status'),
        ]);
    }

    public function show(Request $request, Payment $payment): Response
    {
        $user = $request->user();
        $store = $this->orders->resolveCurrentStore($user);
        $resolved = $this->payments->findForStoreOwnerById($user, $payment->id);
        $this->authorize('viewStorePayment', $resolved);

        return Inertia::render('Owner/Payments/Show', [
            ...$this->shellProps($request, $store),
            'payment' => $this->detailPayload($resolved, $user),
            'status' => session('status'),
        ]);
    }

    public function approve(Request $request, Payment $payment): RedirectResponse
    {
        $user = $request->user();
        $resolved = $this->payments->findForStoreOwnerById($user, $payment->id);
        $this->authorize('review', $resolved);

        $this->payments->approveManualPayment($user, $resolved);

        return redirect()
            ->route('owner.payments.show', $resolved)
            ->with('status', 'payment_approved');
    }

    public function reject(OwnerPaymentRejectRequest $request, Payment $payment): RedirectResponse
    {
        $user = $request->user();
        $resolved = $this->payments->findForStoreOwnerById($user, $payment->id);
        $this->authorize('review', $resolved);

        $this->payments->rejectManualPayment(
            $user,
            $resolved,
            $request->validated('reason'),
        );

        return redirect()
            ->route('owner.payments.show', $resolved)
            ->with('status', 'payment_rejected');
    }

    public function receipt(Request $request, Payment $payment): StreamedResponse
    {
        $user = $request->user();
        $resolved = $this->payments->findForStoreOwnerById($user, $payment->id);
        $this->authorize('review', $resolved);

        $stream = $this->payments->openReceiptStream($user, $resolved);
        $meta = is_array($resolved->evidence_meta) ? $resolved->evidence_meta : [];
        $name = (string) ($meta['receipt_original_name'] ?? 'receipt');
        $mime = (string) ($meta['receipt_mime'] ?? 'application/octet-stream');

        return response()->stream(function () use ($stream): void {
            if (is_resource($stream)) {
                fpassthru($stream);
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.$name.'"',
        ]);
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
    private function listPayload(Payment $payment, mixed $user): array
    {
        $order = $payment->payable instanceof Order ? $payment->payable : null;

        return [
            'id' => $payment->id,
            'public_reference' => $payment->public_reference,
            'order_id' => $order?->id,
            'order_number' => $order?->order_number,
            'customer_name' => $payment->payer?->name
                ?? (is_array($payment->evidence_meta) ? ($payment->evidence_meta['payer_name'] ?? null) : null)
                ?? '—',
            'amount_minor' => $payment->amount_minor,
            'currency' => $payment->currency,
            'status' => $payment->status?->value,
            'method' => $payment->method?->value,
            'created_at' => $payment->created_at?->toIso8601String(),
            'awaiting_review_at' => $payment->awaiting_review_at?->toIso8601String(),
            'can_review' => $user->can('review', $payment)
                && $payment->status === PaymentStatus::AwaitingReview,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detailPayload(Payment $payment, mixed $user): array
    {
        $order = $payment->payable instanceof Order ? $payment->payable : null;
        $payload = $payment->toPayload(includeReceiptMeta: true);

        return array_merge($payload, [
            'customer' => [
                'id' => $payment->payer?->id,
                'name' => $payment->payer?->name
                    ?? (is_array($payment->evidence_meta) ? ($payment->evidence_meta['payer_name'] ?? null) : null)
                    ?? '—',
                'email' => $payment->payer?->email,
            ],
            'order' => $order === null ? null : [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status?->value,
                'total_amount' => $order->total_amount,
                'currency' => $order->currency,
            ],
            'receipt_url' => $payment->receipt_path
                ? route('owner.payments.receipt', $payment)
                : null,
            'can_review' => $user->can('review', $payment)
                && $payment->status === PaymentStatus::AwaitingReview,
        ]);
    }
}
