# TASK-019 — Payment Foundation

## Goal

Implement Aura V1 Payment Foundation for store orders and Aura subscriptions: payment model, trusted PaymentService, card-to-card review, fake gateway for tests, minimal payment pages. No real provider, invoices, refunds, or Telegram storefront changes.

## Allowed Files

- `tasks/TASK-019.md`
- `app/Enums/PaymentPurpose.php`
- `app/Enums/PaymentMethod.php`
- `app/Enums/PaymentStatus.php`
- `app/Models/Payment.php`
- `app/Payments/PaymentGateway.php`
- `app/Payments/PaymentChargeRequest.php`
- `app/Payments/GatewayChargeResult.php`
- `app/Payments/FakePaymentGateway.php`
- `app/Payments/UnavailablePaymentGateway.php`
- `app/Payments/PaymentService.php`
- `app/Policies/PaymentPolicy.php`
- `app/Commerce/OrderService.php` (trusted payment status transitions only)
- `app/Billing/StoreSubscriptionService.php` (enable trusted payment activation source only)
- `app/Http/Controllers/CustomerPaymentController.php`
- `app/Http/Controllers/StoreOrderPaymentController.php`
- `app/Http/Controllers/StoreSubscriptionPaymentController.php`
- `app/Http/Controllers/Platform/PlatformPaymentController.php`
- `app/Providers/AppServiceProvider.php` (PaymentGateway binding only)
- `database/migrations/2026_07_20_000017_create_payments_table.php`
- `database/factories/PaymentFactory.php`
- `routes/web.php`
- `resources/js/Components/PlatformNav.tsx` (Payments link only)
- `resources/js/Pages/Payments/Show.tsx`
- `resources/js/Pages/Payments/Create.tsx`
- `resources/js/Pages/Orders/PaymentStatus.tsx`
- `resources/js/Pages/Billing/SubscriptionPayment.tsx`
- `resources/js/Pages/Platform/Payments/Index.tsx`
- `resources/js/Pages/Platform/Payments/Show.tsx`
- `tests/Feature/Payments/PaymentFoundationTest.php`
- `tests/Feature/Billing/SubscriptionTrialTest.php` (payment-source expectation only)
- `.project-brain/PROJECT_STATUS.md`
- `.project-brain/ACTIVE_TASK.md`
- `.project-brain/COMPLETED_TASKS.md`
- `.project-brain/TASK_BOARD.md`
- `.project-brain/CHANGELOG.md`
- `.project-brain/AGENT_HANDOFF.md`
- `.project-brain/AGENT_CAPSULE.md`
- `.project-brain/DECISIONS.md`

## Forbidden Changes

- Real payment provider packages or credentials
- Invoices, refunds, automatic recurring billing, coupons, shipping
- Telegram storefront changes
- Direct entitlement / StoreFeature writes from payment layer
- Amount/currency/order status from client input
- Full-repo refactor; new packages; commit/push/tag; future task files (TASK-020+)

## Acceptance Criteria

- [x] Payment model with purposes, methods, statuses, minor units, public reference, idempotency
- [x] Trusted PaymentService for create, card-to-card evidence, approve/reject, gateway result, cancel/expire
- [x] PaymentGateway contract + FakePaymentGateway for tests only
- [x] Order payment from order snapshot; success via OrderService; no duplicate effects
- [x] Subscription payment from published plan; success via StoreSubscriptionService payment source; no duplicate entitlements
- [x] Card-to-card evidence metadata + private receipt; Platform Admin review only
- [x] Tenant isolation, ownership checks, sanitized failures, row-locked finalization
- [x] Minimal customer / owner / platform payment pages
- [x] Tests + migrate:fresh + npm run build

## Completion Report

- **Status:** Completed
- **Done:**
  1. Architecture: `Payment` + enums; trusted `PaymentService`; `PaymentGateway` + Fake (testing) / Unavailable (non-test); hooks into `OrderService` and `StoreSubscriptionService::SOURCE_PAYMENT_SERVICE`.
  2. Files: payment domain, migration, policy, controllers/routes, Inertia pages (payer/owner/platform), PaymentFoundationTest, brain updates.
  3. Order flow: amount/currency from order snapshot → create payment → awaiting_payment → success marks paid via OrderService (idempotent).
  4. Subscription flow: amount/currency from published plan → success activates via payment source → entitlements via StoreSubscriptionService (no direct writes).
  5. Card-to-card: evidence metadata + private receipt → Platform Admin approve/reject at `/platform/payments`.
  6. Security: tenant isolation, ownership gates, amount match checks, sanitized failures, row locks, unknown callback reject.
  7. Validation: migrate:fresh OK; PaymentFoundationTest 11/11; SubscriptionTrialTest 13/13; CartOrderTest 9/9; `npm run build` OK.
  8. Blockers: none. Next: TASK-020 (not created).
- **Tests run:** `PaymentFoundationTest`; `SubscriptionTrialTest`; `CartOrderTest`; `migrate:fresh`; `npm run build`
- **Deviations:** `UnavailablePaymentGateway` for non-test online charges until a real provider task exists
- **Follow-ups:** TASK-020 when assigned
- **Completed at:** 2026-07-20
