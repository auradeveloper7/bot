<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\PlatformPaymentRejectRequest;
use App\Models\Payment;
use App\Payments\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PlatformPaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $payments,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('reviewAny', Payment::class);

        $rows = $this->payments->listAwaitingReviewForPlatform($request->user())
            ->map(fn (Payment $payment) => [
                'id' => $payment->id,
                'public_reference' => $payment->public_reference,
                'purpose' => $payment->purpose?->value,
                'amount_minor' => $payment->amount_minor,
                'currency' => $payment->currency,
                'store_name' => $payment->store?->name,
                'status' => $payment->status?->value,
                'payer_name' => is_array($payment->evidence_meta)
                    ? ($payment->evidence_meta['payer_name'] ?? null)
                    : null,
                'awaiting_review_at' => $payment->awaiting_review_at?->toIso8601String(),
            ])
            ->values();

        return Inertia::render('Platform/Payments/Index', [
            'payments' => $rows,
            'status' => session('status'),
        ]);
    }

    public function show(Request $request, Payment $payment): Response
    {
        $resolved = $this->payments->findForPlatformReview($request->user(), $payment->id);
        $this->authorize('review', $resolved);

        return Inertia::render('Platform/Payments/Show', [
            'payment' => $resolved->toPayload(includeReceiptMeta: true),
            'store_name' => $resolved->store?->name,
            'status' => session('status'),
        ]);
    }

    public function approve(Request $request, Payment $payment): RedirectResponse
    {
        $resolved = $this->payments->findForPlatformReview($request->user(), $payment->id);
        $this->authorize('review', $resolved);

        $this->payments->approveManualPayment($request->user(), $resolved);

        return redirect()
            ->route('platform.payments.show', $resolved)
            ->with('status', 'Payment approved.');
    }

    public function reject(PlatformPaymentRejectRequest $request, Payment $payment): RedirectResponse
    {
        $resolved = $this->payments->findForPlatformReview($request->user(), $payment->id);
        $this->authorize('review', $resolved);

        $this->payments->rejectManualPayment(
            $request->user(),
            $resolved,
            $request->validated('reason'),
        );

        return redirect()
            ->route('platform.payments.show', $resolved)
            ->with('status', 'Payment rejected.');
    }

    public function downloadReceipt(Request $request, Payment $payment): StreamedResponse
    {
        $resolved = $this->payments->findForPlatformReview($request->user(), $payment->id);
        $this->authorize('review', $resolved);

        $stream = $this->payments->openReceiptStream($request->user(), $resolved);
        $name = is_array($resolved->evidence_meta)
            ? (string) ($resolved->evidence_meta['receipt_original_name'] ?? 'receipt')
            : 'receipt';

        return response()->streamDownload(function () use ($stream): void {
            if (is_resource($stream)) {
                fpassthru($stream);
                fclose($stream);
            }
        }, $name);
    }
}
