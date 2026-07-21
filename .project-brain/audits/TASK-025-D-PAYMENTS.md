# TASK-025-D — V1 Payment Security and Integrity Audit

**Date:** 2026-07-21  
**Scope:** Focused read-only audit of payment amount/currency integrity, payable ownership, order/subscription linking, activation trust boundaries, idempotency, callbacks, lifecycle transitions, card-to-card evidence, receipt handling, manual review, rate limits, and V1 refund/gateway limitations.  
**Repair:** 2026-07-21 — web evidence and subscription payment rate limits added (D-04, D-05).  
**Release recommendation:** **PASS**

---

## 1. Audit scope

| Area | Files / commands reviewed |
|------|---------------------------|
| Payment core | `PaymentService`, `PaymentGateway`, `FakePaymentGateway`, `UnavailablePaymentGateway` |
| Model & policy | `Payment.php`, `PaymentPolicy.php` |
| HTTP surface | `CustomerPaymentController`, `StoreSubscriptionPaymentController`, `StoreOrderPaymentController`, `MiniApp/MiniAppPaymentController`, `Platform/PlatformPaymentController` |
| Payable services | `OrderService` (`markAwaitingPaymentFromTrustedPayment`, `markPaidFromTrustedPayment`), `StoreSubscriptionService` (`activate`, `SOURCE_PAYMENT_SERVICE`), `StoreEntitlementService` (`grantBillingBundle`) |
| Lifecycle | `PaymentStatus` enum transitions |
| DB | `2026_07_20_000017_create_payments_table.php` (`unique(store_id, idempotency_key)`) |
| Routes | `routes/web.php` (customer, Mini App, platform, subscription pay) |
| Rate limiting | `AppServiceProvider::configureRateLimiting` |
| Tests | `PaymentFoundationTest`, `SubscriptionTrialTest`, `StoreEntitlementTest`, `CartOrderTest`, `SecurityBaselineRepairTest`, `MiniAppStorefrontTest` |
| Commands | `php artisan test --filter=Payment*`, related filters, `route:list`, `composer audit` |

---

## 2. PASS findings

| ID | Finding | Evidence |
|----|---------|----------|
| P-01 | Amount/currency sourced only from order/subscription snapshots; no client amount fields | `PaymentService::createForOrder` L58–69; `createForSubscription` L102–114; controllers validate only `method` + `idempotency_key` |
| P-02 | Payable ownership enforced before payment creation | `PaymentPolicy::payOrder`, `paySubscription`; `createForOrder` customer check L54–56 |
| P-03 | Tenant isolation on payer/store views | `findForPayer`, `findForStoreOwner`; `PaymentFoundationTest::test_tenant_isolation_and_amount_tampering_guards` |
| P-04 | Order-payment linking re-validated at finalization | `applyPayableEffects` L627–640 checks `store_id`, `total_amount`, `currency`; `markPaidFromTrustedPayment` trusted hook |
| P-05 | Subscription-payment linking re-validated at finalization | `applyPayableEffects` L645–659; `activate(..., SOURCE_PAYMENT_SERVICE)` only from `PaymentService` |
| P-06 | Pending subscription only payable; selectPlan does not grant entitlements | `createForSubscription` L89–93; `SubscriptionTrialTest::test_owner_select_creates_pending_without_entitlements` |
| P-07 | Subscription activation restricted to trusted server sources | `StoreSubscriptionService::assertTrustedActivationSource`; HTTP activate removed — `SubscriptionTrialTest::test_payment_source_activates_via_service_and_http_activate_removed` |
| P-08 | No direct entitlement/StoreFeature writes from payment HTTP | Entitlements granted only via `grantBillingBundle` inside `activate` after payment success |
| P-09 | Idempotency scoped per store with parameter mismatch rejection | Migration `unique(store_id, idempotency_key)`; `assertIdempotentMatch` L753–772; tests |
| P-10 | Duplicate success is idempotent (no repeated payable effects) | `finalizeSuccess` L589–592 early return on `Succeeded`; subscription idempotency test |
| P-11 | Gateway amount/currency mismatch rejected when present | `assertGatewayAmountMatches` L778–793; `test_gateway_amount_mismatch_rejected` |
| P-12 | Unknown/replayed callbacks rejected | `handleGatewayCallback` L412–432; `FakePaymentGateway::verifyCallback`; `test_unknown_callback_rejected` |
| P-13 | Production gateway unavailable (no accidental live charges) | `UnavailablePaymentGateway` bound outside tests |
| P-14 | Payment lifecycle transitions enforced | `PaymentStatus::canTransitionTo`; status guards in evidence/approve/reject/cancel/expire |
| P-15 | Failed/rejected payments do not mark orders paid | `test_reject_manual_payment_does_not_pay_order` |
| P-16 | Card-to-card evidence payer-only with required fields | `submitCardToCardEvidence` L127–159; `PaymentPolicy::submitEvidence` |
| P-17 | Receipt MIME whitelist and 5 MB size cap | `storePrivateReceipt` L838–848 |
| P-18 | Receipts stored on private `local` disk with payment-scoped path | `DISK = 'local'`; `pathBelongsToPayment`; `test_receipt_stored_privately_not_public_disk` |
| P-19 | Manual approve/reject platform-admin only | `PaymentPolicy::review`/`reviewAny` return false; `before()` platform admin bypass; non-admin review test |
| P-20 | Approve/reject limited to card-to-card method | `approveManualPayment`/`rejectManualPayment` method checks L210–214, L228–232 |
| P-21 | Row locking on create, evidence, finalize, reject | `lockForUpdate()` in `createPayment`, `submitCardToCardEvidence`, `finalizeSuccess`, `rejectManualPayment` |
| P-22 | Atomic finalization in single DB transaction | `finalizeSuccess` wraps status update + `applyPayableEffects` |
| P-23 | Failure reasons sanitized (no card-like fragments) | `sanitizeFailureReason` L823–830 |
| P-24 | No banking secrets stored on payment rows | Service docstring; evidence meta limited to payer name, transfer ref, datetime |
| P-25 | Payment references non-enumerable ULIDs | `nextPublicReference` → `PAY-{ULID}` |
| P-26 | Rate limits on customer pay, web/Mini App evidence, subscription pay | `customer-payment` (10/min, user ID); `payment-evidence` (10/min, user ID + payment reference) on web + Mini App; `subscription-payment` (10/min, user ID + store ID); Mini App pay `throttle:10,1`; `SecurityBaselineRepairTest` |
| P-27 | Platform receipt download gated by review policy | `PlatformPaymentController::downloadReceipt` + `openReceiptStream` |
| P-28 | Payment-focused regression tests green | 59+ tests across required filters; `composer audit` clean |

---

## 3. FIX REQUIRED findings

**None.** D-04 and D-05 (missing web rate limits) repaired 2026-07-21.

---

## 4. DEFER TO V2 findings

| ID | Finding | Severity | Evidence | Rationale for deferral |
|----|---------|----------|----------|------------------------|
| D-01 | No refunds or chargebacks | Info | No refund service/routes | Explicit V1 limitation per scope; not a security failure |
| D-02 | No real payment-provider integration in production | Info | `UnavailablePaymentGateway` | V1 uses card-to-card review + fake gateway in tests only |
| D-03 | Gateway success path allows omitted `amount_minor` in trusted result | Low | `assertGatewayAmountMatches` only checks when key present L780–785 | Payment amount fixed at creation; **TASK-026** requires production adapter to reject omitted amount/currency |
| D-06 | `handleGatewayCallback` has no HTTP webhook route | Info | Service method only | Correct for V1; **TASK-026** requires signature verification + rate limit on real webhooks |
| D-07 | `Payment::$fillable` includes amount/status fields | Info | `Payment.php` | All writes go through `PaymentService`; mass-assignment hardening is defense-in-depth |
| D-08 | No invoices or recurring billing | Info | Out of V1 scope | Documented V1 limitation |

---

## 5. Command results

| Command | Result |
|---------|--------|
| `php artisan test --filter=PaymentFoundationTest` | **PASS** — 11 tests, 62 assertions |
| `php artisan test --filter=SubscriptionTrialTest` | **PASS** — 13 tests, 59 assertions |
| `php artisan test --filter=StoreEntitlementTest` | **PASS** — 10 tests, 27 assertions |
| `php artisan test --filter=CartOrderTest` | **PASS** — 9 tests, 53 assertions |
| `php artisan test --filter=Payment` | **PASS** — 16 tests, 110 assertions |
| `php artisan test --filter=SecurityBaselineRepairTest::test_web_payment_evidence_is_throttled_after_ten_attempts` | **PASS** — 1 test, 12 assertions |
| `php artisan test --filter=SecurityBaselineRepairTest::test_subscription_payment_creation_is_throttled_after_ten_attempts` | **PASS** — 1 test, 12 assertions |
| `php artisan route:list` | **PASS** — 139 routes |
| `composer audit` | **PASS** — 0 security advisories |

---

## 6. Release recommendation

**PASS** — Payment amounts and currencies are server-sourced from payable snapshots, payable effects run only inside locked `finalizeSuccess` with re-validation, subscription activation requires trusted `SOURCE_PAYMENT_SERVICE`, idempotency and duplicate-success guards prevent double effects, card-to-card evidence and receipts are payer-scoped with MIME/size checks on private storage, manual review is platform-admin only, and all V1 payment HTTP surfaces now have consistent named rate limits. Deferred items are V1 scope limits or TASK-026 gateway work, not release blockers.
