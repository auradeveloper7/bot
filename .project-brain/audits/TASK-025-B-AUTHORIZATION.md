# TASK-025-B — V1 Authorization Audit

**Date:** 2026-07-21  
**Scope:** Focused read-only audit of roles/permissions, policies, route middleware, platform/store/customer boundaries, trusted service entry points, ownership checks, and privilege-escalation paths.  
**Release recommendation:** **PASS**

---

## 1. Audit scope

| Area | Files / commands reviewed |
|------|---------------------------|
| Role & permission mapping | `Role.php`, `Permission.php`, `RolePermissionMap.php`, `SellerStoreConstraint.php`, `AppServiceProvider` Gate definitions |
| Policy registration & coverage | `app/Policies/*` (11 policies), Laravel auto-discovery |
| Route middleware | `bootstrap/app.php`, `routes/web.php`, `routes/auth.php` |
| Platform Admin boundaries | `EnsurePlatformAdmin`, `PlatformAdminGate`, platform controllers/services |
| Store owner vs store admin | `StorePolicy`, `ProductPolicy`, `StorePolicy` billing/template/feature/referral/shipping methods |
| Customer isolation | `CartPolicy`, `OrderPolicy`, `PaymentPolicy`, `CustomerRewardPolicy`, `CartService`, `StorefrontOrderService`, Mini App context middleware |
| Trusted service entry points | `StoreSubscriptionService::activate`, `PaymentService`, `PlatformStoreAdminService`, `FeatureAssignmentService`, `StoreEntitlementService` |
| Mass assignment / role escalation | `User::$fillable` (role removed per TASK-025-A), registration/Telegram identity paths |
| Payment / subscription / trial / entitlement writes | `PaymentPolicy`, `PlatformPaymentController`, `StoreBillingController`, `PlatformSubscriptionController`, `PlatformEntitlementController`, `PlatformTrialController` |
| Referral & rewards | `ReferralService`, `CustomerRewardService`, `CustomerReferralController`, `StoreReferralController` |
| Notifications | `NotificationCenterService`, `NotificationController`, `MiniAppNotificationsController` |
| Digital downloads | `DigitalDeliveryService`, `MiniAppDownloadsController` |
| Route surface | `php artisan route:list` (139 routes) |
| Focused tests | `IdentityFoundationTest`, `StoreTenancyTest`, `PlatformAdminTest` |

---

## 2. PASS findings

| ID | Finding | Evidence |
|----|---------|----------|
| P-01 | V1 role set complete and shop-scoped flags correct | `Role.php`; `IdentityFoundationTest` |
| P-02 | Static role→permission map is single source of truth | `RolePermissionMap.php`; gates registered in `AppServiceProvider` |
| P-03 | Platform routes gated by `platform_admin` middleware | `routes/web.php` L187–226; `PlatformAdminTest` |
| P-04 | Platform Admin gate requires role + `PlatformAccess` permission | `PlatformAdminGate.php`, `EnsurePlatformAdmin` |
| P-05 | Store HTTP surface requires `auth` + `verified` | `routes/web.php` L103+ |
| P-06 | Mini App customer routes require `auth` + `verified` + `miniapp` | `routes/web.php` L52+; `EnsureMiniAppStorefront` |
| P-07 | Store owner vs store admin split enforced in policies | `StorePolicy`: owner-only template/feature activate, entitlement manage, shipping manage, referral manage, subscription select; admin view/manage catalog per method |
| P-08 | Product archive owner-only (admin blocked) | `ProductPolicy::archive`; `ProductCatalogService::archive` Gate check |
| P-09 | `CurrentStoreResolver` prevents cross-tenant store access | `StoreTenancyTest`; uniform 403 via `resolveAccessibleOrDeny` |
| P-10 | Public store creation denied at policy layer | `StorePolicy::create` returns false; `StoreTenancyTest` |
| P-11 | Customer cart/checkout scoped by `CartPolicy::shop` + customer role | `CartService::resolveStoreForCustomer`, `assertCanShop` |
| P-12 | Customer order/payment ownership enforced | `OrderPolicy::payOrder`, `PaymentPolicy::pay/view/submitEvidence`; `CustomerPaymentController` authorize + `PaymentService` Gate |
| P-13 | Mini App order/payment scoped via `StorefrontOrderService::findOwn*` | Cross-store isolation covered in `MiniAppStorefrontTest` |
| P-14 | Payment manual review platform-only at policy layer | `PaymentPolicy::review/reviewAny` false for non-admin; platform `before()` bypass; `PaymentService` Gate on approve/reject |
| P-15 | Subscription activation trusted-only | `StorePolicy::activateSubscription` false for owners; `StoreSubscriptionService::activate` requires trusted source + `assertTrustedActivator` |
| P-16 | Owner plan select creates pending only (no HTTP activation) | `StoreBillingController::selectPlan`; `StoreSubscriptionService::selectPlan` |
| P-17 | Platform trial reset / entitlement gift behind `PlatformAdminGate` | `PlatformTrialController`, `PlatformEntitlementController`, `PlatformStoreAdminService` |
| P-18 | Store entitlement writes gated in service | `StoreEntitlementService::grant` checks `manageEntitlements` / related store policies |
| P-19 | Feature activate/deactivate owner-only | `StorePolicy::activateFeature`; `FeatureAssignmentService` Gate |
| P-20 | Store referral management owner-only; customer rewards user-scoped | `ReferralService::resolveCurrentStore`; `CustomerRewardService` filters `user_id` + `CustomerRewardPolicy::view` |
| P-21 | Notification read/mark scoped to authenticated user's relation | `NotificationCenterService::markRead` uses `$actor->notifications()` |
| P-22 | Digital download requires paid owned order + store entitlement | `DigitalDeliveryService`; `DigitalDeliveryTest` |
| P-23 | Route-model binding re-resolved through actor-scoped services | `ProductCatalogService::findForActor`, `PaymentService::findForPayer` |
| P-24 | Role not mass-assignable | `User::$fillable` excludes `role`; explicit assignment in registration/Telegram paths |
| P-25 | Uniform deny behavior (403, minimal leakage) | Services throw `AuthorizationException`; Mini App downloads map to 404 where appropriate |
| P-26 | Focused authorization regression tests green | IdentityFoundationTest (7), StoreTenancyTest (14), PlatformAdminTest (10) |

---

## 3. FIX REQUIRED findings

**None.** No release-blocking authorization gaps identified within audit scope.

---

## 4. DEFER TO V2 findings

| ID | Finding | Severity | Evidence | Rationale for deferral |
|----|---------|----------|----------|------------------------|
| D-01 | No `NotificationPolicy`; ownership enforced only in service | Low | `NotificationCenterService` | Service-layer scoping is correct; formal policy optional hardening |
| D-02 | Customer referral HTTP routes lack explicit `Customer` role / `CartPolicy::shop` gate | Low | `CustomerReferralController` vs `CartService::resolveStoreForCustomer` | V1 single-role model limits blast radius; add explicit customer gate in hardening |
| D-03 | Store seller routes lack `role` middleware (rely on `resolveCurrentStore`) | Low | `routes/web.php` L103+ | Service/policy layer enforces; defense-in-depth enhancement |
| D-04 | `StoreProductController::archive` omits controller `authorize` | Info | Controller delegates to `ProductCatalogService::archive` Gate | Service enforces `archive` policy; controller-level authorize is consistency only |
| D-05 | Platform admin `before()` grants broad policy bypass on domain models | Info | Multiple policies | HTTP paths remain scoped; intended for trusted platform ops |
| D-06 | `php artisan test --filter=Authorization` matches no dedicated suite | Info | Test run | Consider dedicated authorization regression file in future hardening |
| D-07 | Store admin with multiple active memberships gets ambiguous `CurrentStoreResolver` | Info | `CurrentStoreResolver` L44–46 | V1 tenancy assumes single shop per seller; operational edge case |

---

## 5. Command results

| Command | Result |
|---------|--------|
| `php artisan route:list` | **PASS** — 139 routes listed |
| `php artisan test --filter=IdentityFoundationTest` | **PASS** — 7 tests, 28 assertions |
| `php artisan test --filter=StoreTenancyTest` | **PASS** — 14 tests, 35 assertions |
| `php artisan test --filter=PlatformAdminTest` | **PASS** — 10 tests, 55 assertions |
| `php artisan test --filter=Authorization` | **N/A** — no matching tests |
| `npm run build` | **Skipped** — audit did not change frontend behavior |

---

## 6. Release recommendation

**PASS** — Authorization boundaries are consistently enforced for V1: platform admin isolation, store tenancy, customer ownership, trusted subscription/payment activation paths, and service-layer Gate checks on sensitive writes. Deferred items are hardening/documentation improvements, not release blockers.
