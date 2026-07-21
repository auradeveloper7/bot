# Completed Tasks

## TASK-024 — Aura V1 Telegram Store Experience

- **Completed:** 2026-07-20
- **Summary:** Trusted DigitalDeliveryService for paid customer downloads; My Downloads + orders/alerts in Mini App; storefront polish with shared template renderer; safe order timeline/payment/shipping/digital states.
- **Report:** see `tasks/TASK-024.md`

## TASK-023 — Internal Notifications Foundation

- **Completed:** 2026-07-20
- **Summary:** Database-backed Laravel notifications; trusted NotificationDispatcher; order/payment/subscription/trial/referral/digital triggers; read/unread center + nav badge; failure-isolated from business txs.
- **Report:** see `tasks/TASK-023.md`

## TASK-022 — Referral and Rewards Foundation

- **Completed:** 2026-07-20
- **Repaired:** 2026-07-20
- **Summary:** One ReferralProgram per store; store-scoped codes; referral history; referrer→StoreEntitlement, referred→CustomerReward; CustomerRewardService; My Rewards; AuthZ isolation.
- **Report:** see `tasks/TASK-022.md`

## TASK-021 — Shipping Foundation

- **Completed:** 2026-07-20
- **Summary:** One ShippingProfile per store (fixed_price / free_shipping / local_pickup), product requires_shipping, ShippingService calculate/validate, owner settings pages, checkout order shipping snapshots.
- **Report:** see `tasks/TASK-021.md`

## TASK-020 — Telegram Mini App Storefront MVP

- **Completed:** 2026-07-20
- **Summary:** Mini App storefront at `/m/{store:slug}` with validated Telegram initData session, customer identity link, shared template renderer, published catalog, cart/checkout/payment via trusted services, tenant/customer isolation.
- **Report:** see `tasks/TASK-020.md`

## TASK-019 — Payment Foundation

- **Completed:** 2026-07-20
- **Summary:** Payment model + PaymentService for store orders and platform subscriptions; card-to-card evidence/review; FakePaymentGateway for tests; order/subscription success via OrderService and StoreSubscriptionService; minimal payer/owner/platform pages.
- **Report:** see `tasks/TASK-019.md`

## TASK-018 — Platform Admin Foundation

- **Completed:** 2026-07-20
- **Summary:** Platform Admin console (`/platform`): overview counts, store status, subscription activate, trial reset, entitlement gift, plans/templates/features/rules management; `platform_admin` middleware + PlatformAdminGate; trusted services only.
- **Report:** see `tasks/TASK-018.md`

## TASK-017 — Subscription and Trial Foundation

- **Completed:** 2026-07-20
- **Summary:** Subscription plans + store subscriptions/trials without payment; PlanConfiguration allow-list; entitlement grant/revoke via StoreEntitlementService; M16 trial rules; owner billing Inertia pages.
- **Report:** see `tasks/TASK-017.md`

## TASK-016 — Store Entitlements Foundation

- **Completed:** 2026-07-20
- **Summary:** StoreEntitlement as SSoT for capabilities; types/statuses; grant + evaluation services; time-based/unlimited; feature activation reuses entitlements; M16 max active; owner Inertia list/details.
- **Report:** see `tasks/TASK-016.md`

## TASK-015 — Cart and Order Foundation

- **Completed:** 2026-07-20
- **Summary:** Store-scoped customer cart, simple published product lines with integer price snapshots, order/order-item foundation with V1 statuses, trusted CartService/OrderService checkout, tenant isolation, minimal owner orders + customer cart/checkout Inertia pages.
- **Report:** see `tasks/TASK-015.md`

## TASK-014 — Digital Product Files Foundation

- **Completed:** 2026-07-20
- **Summary:** Private multi-file attachments for digital products, ProductFileService, M16 file limits, digital_delivery entitlement, tenant isolation, owner Inertia pages, download foundation (no public URLs).
- **Report:** see `tasks/TASK-014.md`

## TASK-013 — Product Catalog Foundation

- **Completed:** 2026-07-20
- **Summary:** Store-scoped products/categories, integer minor-unit money, lifecycle publish/hide/archive, M16 + digital_delivery entitlement checks, Inertia CRUD.
- **Report:** see `tasks/TASK-013.md`

## TASK-012 — Feature System Foundation

- **Completed:** 2026-07-20
- **Summary:** Feature categories + features + store assignments, typed config schema, platform admin services, owner free activation, M16 catalog/limits, demo seeder, Inertia pages.
- **Report:** see `tasks/TASK-012.md`

## TASK-011 — Template Foundation and Demo Catalog

- **Completed:** 2026-07-20
- **Summary:** Templates + one active store assignment, platform admin services, owner select / admin view-only, appearance schema v1, two demo templates, Inertia catalog/preview/current.
- **Report:** see `tasks/TASK-011.md`

## TASK-010 — Store Profile and Settings

- **Completed:** 2026-07-20
- **Summary:** Editable store profile, tenant-isolated settings service, owner/admin auth, BR language/currency validation, safe logo upload, Inertia settings page.
- **Report:** see `tasks/TASK-010.md`

## TASK-009 — Business Rules Engine Foundation

- **Completed:** 2026-07-20
- **Summary:** M16 evaluator, 16 rule groups catalog/seed, resolution order, limit/policy/binding services, Never Pay Twice usage provider. No UI/commerce.
- **Report:** see `tasks/TASK-009.md`

## TASK-008 — Telegram Mini App Foundation

- **Completed:** 2026-07-20
- **Summary:** WebApp initData HMAC validation, trusted Mini App session service, store-scoped sessions (Active store + Connected bot). No public UI/webhook.
- **Report:** see `tasks/TASK-008.md`

## TASK-007 — Secure Telegram Bot Connection Foundation

- **Completed:** 2026-07-20
- **Summary:** Encrypted bot token per store, getMe client, connect/revalidate/disconnect service, unique bot identity, Http::fake tests. No webhook/UI.
- **Report:** see `tasks/TASK-007.md`

## TASK-006 — Aura V1 Store & Tenant-Isolation Foundation

- **Completed:** 2026-07-20
- **Summary:** Store, memberships, provisioning, policies, isolation tests.
- **Report:** see `tasks/TASK-006.md`

## TASK-005 — Aura V1 Identity Foundation

- **Completed:** 2026-07-20
- **Report:** see `tasks/TASK-005.md`

## TASK-004 — Business Rules Architecture

- **Completed:** 2026-07-20
- **Report:** see `tasks/TASK-004.md`

## TASK-003 — Foundation stack

- **Completed:** 2026-07-20
- **Report:** see `tasks/TASK-003.md`

## TASK-002 — Technical architecture

- **Completed:** 2026-07-20
- **Report:** see `tasks/TASK-002.md`

## TASK-001 — Project OS

- **Completed:** 2026-07-20
- **Report:** see `tasks/TASK-001.md`
