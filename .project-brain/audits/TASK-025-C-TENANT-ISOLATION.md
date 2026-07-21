# TASK-025-C — V1 Tenant Isolation Audit

**Date:** 2026-07-21  
**Scope:** Focused read-only audit of cross-store/cross-customer data paths across V1 modules, route binding, client-supplied IDs, DB constraints, and uniform deny behavior.  
**Release recommendation:** **PASS**

---

## 1. Audit scope

| Area | Files / commands reviewed |
|------|---------------------------|
| Tenancy core | `CurrentStoreResolver`, `StoreProvisioningService`, `StoreSettingsService`, `Store.php`, `StoreMembership.php` |
| Store settings | `StoreSettingsService` (no client `store_id`; status not writable) |
| Templates | `TemplateAssignmentService`, `TemplateFoundationTest` |
| Features & entitlements | `FeatureAssignmentService`, `StoreEntitlementService`, `FeatureFoundationTest`, `StoreEntitlementTest` |
| Products & categories | `ProductCatalogService`, `StorefrontCatalogService`, `ProductCatalogTest` |
| Digital files | `ProductFileService`, `DigitalProductFileTest`, `DigitalDeliveryService` |
| Cart & orders | `CartService`, `OrderService`, `CartOrderTest` |
| Payments | `PaymentService`, `PaymentFoundationTest` |
| Shipping | `ShippingService`, shipping migration (one profile/store) |
| Subscriptions & trials | `StoreSubscriptionService`, `StoreTrialService`, `SubscriptionTrialTest` |
| Referral & rewards | `ReferralService`, `CustomerRewardService`, `ReferralFoundationTest` |
| Notifications | `NotificationCenterService`, `NotificationFoundationTest` |
| Mini App sessions | `StorefrontContextService`, `TelegramMiniAppSessionService`, `MiniAppStorefrontTest` |
| Digital delivery | `DigitalDeliveryService`, `MiniAppDownloadsController`, `DigitalDeliveryTest` |
| Platform Admin | `PlatformStoreAdminService`, platform routes; intentional cross-tenant reads |
| Route surface | `routes/web.php`, `php artisan route:list` (139 routes) |
| DB constraints | stores `unique(owner_user_id)`, `unique(slug)`; carts `unique(store_id, customer_user_id)`; orders `unique(store_id, order_number)`; referrals/rewards FK+unique; payments `unique(store_id, idempotency_key)` |

---

## 2. PASS findings

| ID | Finding | Evidence |
|----|---------|----------|
| P-01 | One store per owner enforced atomically | `StoreProvisioningService`, `unique(owner_user_id)`; `StoreTenancyTest` |
| P-02 | Store admin membership scoped and revocable | `StoreMembership` unique `(store_id, user_id)`; `assignAdmin`/`revokeAdmin`; `StoreTenancyTest` |
| P-03 | Seller routes never trust client `store_id` | `CurrentStoreResolver::resolve()` + per-service `resolveCurrentStore()` |
| P-04 | Cross-store seller access denied uniformly (403) | `resolveAccessibleOrDeny`; `StoreTenancyTest` |
| P-05 | Store settings writes scoped to actor store; status immutable via settings | `StoreSettingsService::filterPayload`, `updateForStore` |
| P-06 | Template assignment store-scoped | `TemplateAssignmentService` `where('store_id', $store->id)`; `TemplateFoundationTest` |
| P-07 | Feature/entitlement reads/writes store-scoped | `FeatureAssignmentService`, `StoreEntitlementService::findForActor`; tenant tests |
| P-08 | Product/catalog operations scoped via `findForActor` | `ProductCatalogService` `where('store_id', $store->id)`; `ProductCatalogTest` |
| P-09 | Storefront catalog published-only per route store slug | `StorefrontCatalogService::findPublished` filters `store_id` |
| P-10 | Digital files scoped by `store_id` + product ownership | `ProductFileService`; private path prefix `stores/{store_id}/...`; `DigitalProductFileTest` |
| P-11 | Cart one-per-customer-per-store; cross-store product rejected | `unique(store_id, customer_user_id)`; `CartService::assertPurchasableProduct`; `CartOrderTest` |
| P-12 | Orders listed/found by owner store_id | `OrderService::listForOwner`, `findForOwner`; `StoreOrderController` re-resolves |
| P-13 | Customer checkout/payment ownership enforced | `OrderPolicy::payOrder`, `PaymentService::findForPayer`; `PaymentFoundationTest` |
| P-14 | Mini App session bound to store + telegram user + DB session row | `StorefrontContextService::requireContext` |
| P-15 | Mini App orders/payments scoped by store + customer | `StorefrontOrderService::findOwn*`; `MiniAppStorefrontTest` cross-store/customer |
| P-16 | Digital downloads require owned paid order + store file match | `DigitalDeliveryService::openDownload`; `DigitalDeliveryTest` |
| P-17 | Referral codes/referrals unique per store; rewards user-scoped | referral migrations; `ReferralFoundationTest` |
| P-18 | CustomerReward list/find filtered by `store_id` + `user_id` | `CustomerRewardService`; `ReferralFoundationTest` |
| P-19 | Notifications scoped to actor relation only | `NotificationCenterService`; platform admin excluded from tenant order notifications |
| P-20 | Subscription/trial operations scoped via `resolveCurrentStore` + store_id checks | `StoreSubscriptionService::transition`; `SubscriptionTrialTest` |
| P-21 | Platform Admin cross-tenant access intentional and gated | `platform_admin` middleware + `PlatformAdminGate`; not a leak |
| P-22 | Client `store_id` on platform gift uses server lookup + admin gate only | `PlatformEntitlementController::gift` |
| P-23 | Payment idempotency scoped per store | `unique(store_id, idempotency_key)` migration |
| P-24 | Tenant-focused regression tests green | 52 tests across StoreTenancy, MiniApp, DigitalDelivery, Payment, Referral, Tenant filter |

---

## 3. FIX REQUIRED findings

**None.** No release-blocking cross-store or cross-customer data exposure identified within audit scope.

---

## 4. DEFER TO V2 findings

| ID | Finding | Severity | Evidence | Rationale for deferral |
|----|---------|----------|----------|------------------------|
| D-01 | Route-model binding resolves globally before service re-scope | Info | `{product}`, `{order}`, `{entitlement}`, `{payment}` routes | Services/policies re-resolve with `store_id`/ownership; no exploitable leak found |
| D-02 | Store admin with multiple active memberships gets null `CurrentStoreResolver` | Info | `CurrentStoreResolver` L44–46 | V1 assumes single-shop sellers; operational edge case |
| D-03 | Customer web routes keyed by `{store}` slug without explicit Customer role gate | Low | `CustomerCartController`, `CustomerReferralController` | V1 single-role model; cart service enforces `Role::Customer` on mutations |
| D-04 | Mixed 403 vs 404 deny surfaces (store 403, Mini App sensitive 404) | Info | `DigitalDeliveryService`, `StorefrontOrderService` | Intentional anti-enumeration on customer storefront; not a tenant leak |
| D-05 | No global Eloquent tenant scope trait | Info | Per-service `store_id` filters | Explicit scoping is consistent; global scope is V2 hardening |

---

## 5. Command results

| Command | Result |
|---------|--------|
| `php artisan test --filter=StoreTenancyTest` | **PASS** — 14 tests, 35 assertions |
| `php artisan test --filter=MiniAppStorefrontTest` | **PASS** — 8 tests, 89 assertions |
| `php artisan test --filter=DigitalDeliveryTest` | **PASS** — 3 tests, 82 assertions |
| `php artisan test --filter=PaymentFoundationTest` | **PASS** — 11 tests, 62 assertions |
| `php artisan test --filter=ReferralFoundationTest` | **PASS** — 7 tests, 88 assertions |
| `php artisan test --filter=Tenant` | **PASS** — 9 tests, 34 assertions |
| `php artisan route:list` | **PASS** — 139 routes |
| `npm run build` | **Skipped** — audit did not change frontend behavior |

---

## 6. Release recommendation

**PASS** — Tenant isolation is consistently enforced: seller paths resolve actor store without trusting client IDs, customer paths scope by store+customer, Mini App sessions bind store/telegram/session triple, digital assets stay private per store, and DB uniqueness/FK constraints support isolation. Deferred items are defense-in-depth or operational edge cases, not release blockers.
