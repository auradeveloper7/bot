<?php

namespace App\Http\Controllers\MiniApp;

use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Store;
use App\Models\User;
use App\Payments\PaymentService;
use App\Storefront\StorefrontBootstrapService;
use App\Storefront\StorefrontContextService;
use App\Storefront\StorefrontOrderService;
use Database\Seeders\LocalQaSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MiniAppPaymentController extends Controller
{
    public function __construct(
        private readonly StorefrontContextService $context,
        private readonly StorefrontOrderService $storefrontOrders,
        private readonly PaymentService $payments,
    ) {}

    public function create(Request $request, Store $store, string $orderNumber): Response
    {
        $ctx = $this->context->requireContext($request, $store);

        try {
            $order = $this->storefrontOrders->findOwnOrder($ctx['customer'], $store, $orderNumber);
        } catch (AuthorizationException) {
            abort(404);
        }

        return Inertia::render('MiniApp/Pay', [
            'store' => $this->context->storefrontPayload($store),
            'appearance' => $this->context->appearancePayload($store),
            'order' => $this->storefrontOrders->toSafeOrderPayload($order),
            'payment_methods' => $this->context->enabledPaymentMethods($store),
            'card_to_card_unavailable_reason' => $this->context->cardToCardUnavailableReason($store),
        ]);
    }

    public function store(Request $request, Store $store, string $orderNumber): RedirectResponse
    {
        $ctx = $this->context->requireContext($request, $store);

        try {
            $order = $this->storefrontOrders->findOwnOrder($ctx['customer'], $store, $orderNumber);
        } catch (AuthorizationException) {
            abort(404);
        }

        $methods = $this->context->enabledPaymentMethods($store);
        $validated = $request->validate([
            'method' => ['required', 'string', 'in:card_to_card,online_gateway'],
            'idempotency_key' => ['nullable', 'string', 'max:128'],
        ]);

        if (! in_array($validated['method'], $methods, true)) {
            throw ValidationException::withMessages([
                'method' => 'Payment method is not enabled for this store.',
            ]);
        }

        $payment = $this->payments->createForOrder(
            $ctx['customer'],
            $order,
            PaymentMethod::from($validated['method']),
            $validated['idempotency_key'] ?? null,
        );

        return redirect()->route('miniapp.payments.show', [
            'store' => $store,
            'payment' => $payment->public_reference,
        ]);
    }

    public function show(Request $request, Store $store, string $payment): Response
    {
        $ctx = $this->context->requireContext($request, $store);

        try {
            $resolved = $this->storefrontOrders->findOwnPayment($ctx['customer'], $store, $payment);
        } catch (AuthorizationException) {
            abort(404);
        }

        return Inertia::render('MiniApp/PaymentStatus', [
            'store' => $this->context->storefrontPayload($store),
            'appearance' => $this->context->appearancePayload($store),
            'payment' => $this->paymentPagePayload($resolved),
            'can_submit_evidence' => $resolved->method === PaymentMethod::CardToCard
                && in_array($resolved->status?->value, ['pending', 'awaiting_review'], true),
            'status' => session('status'),
        ]);
    }

    public function submitEvidence(Request $request, Store $store, string $payment): RedirectResponse
    {
        $ctx = $this->context->requireContext($request, $store);

        try {
            $resolved = $this->storefrontOrders->findOwnPayment($ctx['customer'], $store, $payment);
        } catch (AuthorizationException) {
            abort(404);
        }

        $validated = $request->validate([
            'payer_name' => ['required', 'string', 'max:120'],
            'transfer_reference' => ['required', 'string', 'max:120'],
            'transferred_at' => ['required', 'date'],
            'receipt' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,pdf'],
        ]);

        $updated = $this->payments->submitCardToCardEvidence(
            $ctx['customer'],
            $resolved,
            [
                'payer_name' => $validated['payer_name'],
                'transfer_reference' => $validated['transfer_reference'],
                'transferred_at' => $validated['transferred_at'],
            ],
            $request->file('receipt'),
        );

        $flash = 'مدرک پرداخت ثبت شد.';

        // Local QA preview only: complete the demo purchase flow without a separate admin review step.
        if ($this->shouldAutoCompleteLocalPreviewPayment($request, $store)) {
            $admin = User::query()
                ->where('email', 'qa-platform@local.test')
                ->where('role', Role::PlatformAdmin)
                ->first();

            if ($admin !== null) {
                $updated = $this->payments->approveManualPayment($admin, $updated->fresh());
                $flash = 'پرداخت با موفقیت انجام شد.';
            }
        }

        return redirect()
            ->route('miniapp.payments.show', [
                'store' => $store,
                'payment' => $updated->public_reference,
            ])
            ->with('status', $flash);
    }

    /**
     * @return array<string, mixed>
     */
    private function paymentPagePayload(Payment $payment): array
    {
        $payment->loadMissing('payable');
        $payload = $payment->toPayload();

        $payable = $payment->payable;
        if ($payable instanceof Order) {
            $payload['order_number'] = $payable->order_number;
            $payload['order_status'] = $payable->status?->value;
        }

        return $payload;
    }

    private function shouldAutoCompleteLocalPreviewPayment(Request $request, Store $store): bool
    {
        if (! app()->environment('local') || ! config('app.debug')) {
            return false;
        }

        if ($store->slug !== LocalQaSeeder::QA_STORE_SLUG) {
            return false;
        }

        return (bool) $request->session()->get(StorefrontBootstrapService::SESSION_LOCAL_PREVIEW_KEY);
    }
}
