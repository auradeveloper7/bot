# TASK-025-E — V1 Billing Security and Integrity Audit

**Date:** 2026-07-21  
**Scope:** Focused audit of subscription/trial lifecycle, trusted activation, entitlement sync, plan validation, tenant isolation, platform admin billing powers, and billing HTTP surfaces.  
**Repair:** 2026-07-21 — F-01 closed (trial/subscription isolation + entitlement precedence).  
**Release recommendation:** **PASS**

---

## 1. Audit scope

| Area | Files / commands reviewed |
|------|---------------------------|
| Billing services | `StoreSubscriptionService`, `StoreTrialService`, `SubscriptionPlanService`, `PlanConfiguration` |
| Models | `SubscriptionPlan`, `StoreSubscription`, `StoreTrial` |
| Policies | `SubscriptionPlanPolicy`, `StorePolicy` (billing abilities), `PaymentPolicy::paySubscription` |
| HTTP surface | `StoreBillingController`, platform billing controllers (via routes) |
| Entitlements | `StoreEntitlementService`, `EntitlementEvaluationService` |
| Lifecycle enums | `SubscriptionStatus`, `TrialStatus`, `EntitlementStatus` |
| DB | `2026_07_20_000014_create_store_entitlements_table.php`, `2026_07_20_000015_create_subscription_tables.php`, `2026_07_20_000016_create_trial_tables.php` |
| Routes | `routes/web.php` (store billing, platform plans/subscriptions/trials) |
| Tests | `SubscriptionTrialTest`, `StoreEntitlementTest`, `TrialSubscriptionIsolationRepairTest` |
| Commands | `php artisan test --filter=SubscriptionTrialTest`, `StoreEntitlementTest`, `TrialSubscriptionIsolationRepairTest`, `Billing`, `route:list`, `composer audit` |

---

## 2. PASS findings

| ID | Finding | Evidence |
|----|---------|----------|
| B-01 | Subscription lifecycle transitions enforced via enum | `SubscriptionStatus::canTransitionTo`; `StoreSubscriptionService::transition` |
| B-02 | Trial lifecycle transitions enforced via enum | `TrialStatus::canTransitionTo`; `StoreTrialService::cancel` |
| B-03 | `selectPlan` creates pending only; never activates or grants entitlements | `StoreSubscriptionService::selectPlan`; `test_owner_select_creates_pending_without_entitlements` |
| B-04 | Active/suspended subscription blocks new plan selection | `selectPlan` blocking query; `test_prevents_select_when_active_and_archived_plan` |
| B-05 | Pending subscription replacement cancels prior pending | `selectPlan`; `test_owner_can_replace_pending_and_cancel` |
| B-06 | Trusted activation sources restricted to server constants | `assertTrustedActivationSource` |
| B-07 | Owner HTTP activation route removed | `test_payment_source_activates_via_service_and_http_activate_removed` |
| B-08 | Owner cannot activate via `SOURCE_PLATFORM_ADMIN` | `StorePolicy::activateSubscription`; `test_owner_cannot_activate_subscription` |
| B-09 | Platform admin activation grants entitlements once (idempotent) | `activate` early return; `test_platform_trusted_activation_grants_entitlements_once` |
| B-10 | Payment activation flows only through `PaymentService` | `PaymentService::applyPayableEffects` |
| B-11 | Subscription activation grants via `grantBillingBundle` only | `StoreSubscriptionService::activate` |
| B-12 | Trial start grants via `grantBillingBundle` only | `StoreTrialService::start` |
| B-13 | Cancel/expire/suspend sync linked entitlements by meta | `transitionLinkedByMeta` with `subscription_id` / `trial_id` |
| B-14 | Duplicate active entitlements prevented per key | `StoreEntitlementService::grant`; `test_prevents_duplicate_active_entitlements_for_same_key` |
| B-15 | Trial one-per-store enforced via M16 + eligibility row | `trial.one_per_seller`; `assertEligible` |
| B-16 | Trial reset platform-admin only | `resetEligibility`; `PlatformAdminGate` |
| B-17 | Plan publication requires validated configuration | `SubscriptionPlanService::publish` |
| B-18 | Plan config allow-list (schema v1, feature keys, rule keys) | `PlanConfiguration::validateAndNormalize` |
| B-19 | Price/currency integrity (integer minor units, catalog currency) | `requireMinorUnits`; `money.platform_currency_catalog` |
| B-20 | Plan visibility: owners see published + M16-enabled plans only | `availableForStore`; `assertPlanSelectable` |
| B-21 | Archived/draft/hidden plans not selectable | `assertPlanSelectable` requires `PlanStatus::Published` |
| B-22 | Store ownership enforced on billing mutations | `resolveCurrentStore` + store_id checks; tenant isolation test |
| B-23 | Store admin/customer cannot select plans or access owner billing | `test_store_admin_and_customer_cannot_activate_or_select` |
| B-24 | Subscription/trial cancel scoped to actor's store | store_id checks in services |
| B-25 | Trial expiry syncs entitlements | `StoreTrialService::syncExpiredForStore`; `test_trial_expiry_syncs_entitlements` |
| B-26 | Subscription expiry sync on read | `StoreSubscriptionService::syncExpiredForStore` |
| B-27 | Timed entitlements expire lazily | `EntitlementEvaluationService::syncExpiredForStore` |
| B-28 | Lifetime/unlimited entitlements (`ends_at` null) supported | `test_feature_activation_grants_unlimited_free_entitlement` |
| B-29 | Store entitlement cap via business rules | `assertWithinActiveLimit` |
| B-30 | Paid/subscription features not owner-activatable via feature HTTP | `Feature::isOwnerActivatable` |
| B-31 | StoreFeature projection written only through entitlement service | `syncStoreFeatureProjection` |
| B-32 | Platform plan CRUD restricted to platform admin | `SubscriptionPlanPolicy::manage` |
| B-33 | Platform subscription activate uses trusted constant | `PlatformSubscriptionController::activate` |
| B-34 | Subscription payment POST rate-limited | `throttle:subscription-payment` |
| B-35 | **Repaired:** Active/suspended subscription blocks trial start | `assertNoBlockingSubscription`; `TrialSubscriptionIsolationRepairTest` |
| B-36 | **Repaired:** Weaker trial grants preserve stronger entitlements | `shouldPreserveExistingEntitlement`; tier precedence in `grant` |
| B-37 | **Repaired:** Trial cancel/expiry only affects trial-linked entitlements | `transitionLinkedByMeta` + isolation repair tests |

---

## 3. FIX REQUIRED findings

**None.** F-01 repaired 2026-07-21.

---

## 4. DEFER TO V2 findings

| ID | Finding | Severity | Rationale for deferral |
|----|---------|----------|------------------------|
| D-01 | No recurring billing or auto-renewal | Info | Explicit V1 limitation |
| D-02 | No invoices or billing documents | Info | Explicit V1 limitation |
| D-03 | No coupons or promotional pricing | Info | Out of V1 scope |
| D-04 | Store billing POST routes unthrottled (plan select, trial start/cancel, subscription cancel) | Low | Abuse hardening; not capability bypass |
| D-05 | Subscription expiry not covered by dedicated test | Low | Code path mirrors trial expiry |
| D-06 | Model `$fillable` includes status fields | Info | Defense-in-depth for V2 |
| D-07 | Platform admin may activate subscription or gift entitlements without payment | Info | Intentional V1 platform operations |
| D-08 | Trial-with-plan grants full plan configuration for trial window | Info | Intentional V1 “try before buy” |

---

## 5. Command results

| Command | Result |
|---------|--------|
| `php artisan test --filter=SubscriptionTrialTest` | **PASS** — 13 tests, 59 assertions |
| `php artisan test --filter=StoreEntitlementTest` | **PASS** — 10 tests, 27 assertions |
| `php artisan test --filter=TrialSubscriptionIsolationRepairTest` | **PASS** — 8 tests, 26 assertions |
| `php artisan test --filter=Billing` | **PASS** — 21 tests, 85 assertions |
| `php artisan route:list` | **PASS** — 139 routes |
| `composer audit` | **PASS** — 0 security advisories |

---

## 6. Release recommendation

**PASS** — Trial eligibility now rejects overlapping subscription states, entitlement grants respect V1 source precedence, and trial lifecycle transitions remain scoped to `trial_id` metadata. Deferred items are V1 scope limits or hardening, not release blockers.
