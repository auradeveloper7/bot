# Changelog

## v1.0.0-rc1 — 2026-07-21

- Release candidate snapshot prepared: Aura V1 production-ready with FA/EN localization (TASK-001–TASK-026 complete; TASK-025 audits PASS).
- GitHub snapshot: branch `task/TASK-018-platform-admin-foundation` (not `main` — annotated tag `v1.0.0-rc1` deferred until on `main`).
- Local acceptance testing still in progress; automated `artisan test` + `npm run build` passed at snapshot time.

## Unreleased

- TASK-026 completed: V1 production deployment preparation — Production Ready; artifacts in `.project-brain/deployment/`, `docker-compose.prod.yml`, `.env.production.example`
- TASK-025-J completed: V1 release checklist audit — PASS; TASK-025 parent complete; audit at `.project-brain/audits/TASK-025-J-RELEASE-CHECKLIST.md`
- TASK-025-I completed: V1 performance and operational efficiency audit — PASS; audit at `.project-brain/audits/TASK-025-I-PERFORMANCE.md`
- TASK-025-H completed (repair): payment notification URLs use public_reference; Mini App store-scoped notifications + rate limits — PASS; audit at `.project-brain/audits/TASK-025-H-NOTIFICATIONS.md`
- TASK-025-G completed: V1 digital delivery security and integrity audit — PASS; audit at `.project-brain/audits/TASK-025-G-DIGITAL-DELIVERY.md`
- TASK-025-F completed: V1 Telegram Mini App security and integrity audit — PASS; audit at `.project-brain/audits/TASK-025-F-TELEGRAM.md`
- TASK-025-E repaired: trial/subscription isolation + entitlement source precedence — PASS; audit at `.project-brain/audits/TASK-025-E-BILLING.md`
- TASK-025-E completed: V1 billing security and integrity audit — BLOCKED (F-01 trial+active subscription); audit at `.project-brain/audits/TASK-025-E-BILLING.md`
- TASK-025-D repaired: web payment evidence + subscription payment named rate limits; TASK-026 gateway requirements recorded
- TASK-025-D completed: V1 payment security and integrity audit — PASS; audit at `.project-brain/audits/TASK-025-D-PAYMENTS.md`
- TASK-025-C completed: V1 tenant isolation audit — PASS; audit at `.project-brain/audits/TASK-025-C-TENANT-ISOLATION.md`
- TASK-025-B completed: V1 authorization audit — PASS; audit at `.project-brain/audits/TASK-025-B-AUTHORIZATION.md`
- TASK-025-A repaired: rate limits, security headers, version disclosure removal, User role mass-assignment fix — PASS
- TASK-025-A completed: V1 security baseline audit — PASS (no release blockers); audit at `.project-brain/audits/TASK-025-A-SECURITY.md`
- TASK-024 completed: Mini App digital delivery downloads + storefront polish (orders/downloads/alerts nav)
- TASK-023 completed: Internal notifications — DB channel only, dispatcher, triggers, center UI + badge
- TASK-022 repaired: customer rewards use CustomerReward (not StoreEntitlement beneficiary meta); store-side still via StoreEntitlementService
- TASK-022 completed: Referral foundation — program/codes/history, allow-listed entitlement rewards, owner + customer pages
- TASK-021 completed: Shipping foundation — one profile/store, product requires_shipping, checkout snapshots, owner shipping pages
- TASK-020 completed: Telegram Mini App storefront MVP — initData session, shared template renderer, catalog/cart/checkout/payment
- TASK-019 completed: Payment foundation — PaymentService, card-to-card review, fake gateway (tests), order/subscription payment flows, minimal Inertia pages
- TASK-018 completed: Platform Admin foundation — overview, store/plan/subscription/trial/entitlement/template/feature/rules management, platform_admin-only routes
- TASK-017 repaired: subscription activation is trusted Platform Admin only; owner select creates pending without entitlements
- TASK-017 completed: Subscription plans, store subscriptions/trials, entitlement sync, owner billing pages (no payment)
- TASK-016 completed: Store entitlements SSoT, evaluation service, feature activation reuse, owner Inertia pages
- TASK-015 completed: Cart and order foundation, price snapshots, checkout-to-order, owner/customer Inertia surfaces
- TASK-014 completed: Digital product private files, ProductFileService, M16 file limits, Inertia file management
- TASK-013 completed: Product catalog foundation, integer money, lifecycle, Inertia product pages
- TASK-012 completed: Feature system foundation, demo catalog, store assignments, Inertia feature pages
- TASK-011 completed: Template foundation, demo catalog (aura-classic/aura-bazaar), assignment service, Inertia pages
- TASK-010 completed: Store profile/settings, tenant isolation, BR language/currency checks, logo upload, Inertia page
- TASK-009 completed: M16 Business Rules engine, catalog seeder, limit/policy/binding services, feature tests
- TASK-008 completed: Mini App initData HMAC validation, store-scoped session service, focused feature tests
- TASK-007 completed: encrypted Telegram bot per store, getMe client, connection service, unique bot identity, Http::fake tests
- TASK-006 completed: Store + memberships, provisioning, tenant-isolation tests
- TASK-005 completed: Identity roles/permissions
- TASK-004 completed: Business Rules Architecture
- TASK-003 completed: Laravel 12 foundation
- TASK-002 completed: technical architecture
- TASK-001 completed: project OS bootstrap
