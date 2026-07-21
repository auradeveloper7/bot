# TASK-020 — Telegram Mini App Storefront MVP

## Goal

Implement Aura V1 Telegram Mini App Storefront MVP: initData-validated customer session, published catalog, cart/checkout/payment via existing trusted services, shared template renderer. No shipping, downloads, notifications, or real gateway.

## Allowed Files

- `tasks/TASK-020.md`
- `database/migrations/2026_07_20_000018_add_telegram_customer_identity.php`
- `app/Models/User.php` (telegram_user_id only)
- `app/Models/TelegramMiniAppSession.php` (customer_user_id only)
- `app/Storefront/TelegramCustomerIdentityService.php`
- `app/Storefront/StorefrontBootstrapService.php`
- `app/Storefront/StorefrontContextService.php`
- `app/Storefront/StorefrontCatalogService.php`
- `app/Storefront/StorefrontOrderService.php`
- `app/Http/Middleware/EnsureMiniAppStorefront.php`
- `app/Http/Controllers/MiniApp/MiniAppSessionController.php`
- `app/Http/Controllers/MiniApp/MiniAppHomeController.php`
- `app/Http/Controllers/MiniApp/MiniAppCatalogController.php`
- `app/Http/Controllers/MiniApp/MiniAppProductController.php`
- `app/Http/Controllers/MiniApp/MiniAppCartController.php`
- `app/Http/Controllers/MiniApp/MiniAppCheckoutController.php`
- `app/Http/Controllers/MiniApp/MiniAppPaymentController.php`
- `app/Http/Controllers/MiniApp/MiniAppOrderController.php`
- `bootstrap/app.php` (middleware alias only)
- `routes/web.php`
- `resources/js/Layouts/MiniAppStorefrontLayout.tsx`
- `resources/js/Pages/MiniApp/Boot.tsx`
- `resources/js/Pages/MiniApp/Home.tsx`
- `resources/js/Pages/MiniApp/Catalog.tsx`
- `resources/js/Pages/MiniApp/Product.tsx`
- `resources/js/Pages/MiniApp/Cart.tsx`
- `resources/js/Pages/MiniApp/Checkout.tsx`
- `resources/js/Pages/MiniApp/Pay.tsx`
- `resources/js/Pages/MiniApp/PaymentStatus.tsx`
- `resources/js/Pages/MiniApp/Order.tsx`
- `tests/Feature/Storefront/MiniAppStorefrontTest.php`
- `.project-brain/PROJECT_STATUS.md`
- `.project-brain/ACTIVE_TASK.md`
- `.project-brain/COMPLETED_TASKS.md`
- `.project-brain/TASK_BOARD.md`
- `.project-brain/CHANGELOG.md`
- `.project-brain/AGENT_HANDOFF.md`
- `.project-brain/AGENT_CAPSULE.md`
- `.project-brain/DECISIONS.md`

## Forbidden Changes

- Real payment provider; shipping; customer digital downloads; notifications; webhook/polling
- Product variants; new UI libraries; owner/Platform Admin page refactors
- Trusting client store_id/customer_id/amount/currency/price/order status
- Full-repo scan/refactor; commit/push/tag; future task files (TASK-021+)

## Acceptance Criteria

- [x] Public Mini App routes by store slug; initData validated before session
- [x] Store resolved only when active + bot connected + valid session
- [x] Telegram customer identity linked/created from validated initData only
- [x] Storefront pages: home, catalog, product, cart, checkout, pay, order/payment status
- [x] Shared template renderer; appearance only; store branding respected
- [x] Published products only; no private digital file exposure
- [x] Cart/Order/Payment via trusted services; BR payment methods
- [x] Tenant/customer isolation; rate limits on session + checkout
- [x] Tests + npm run build; migrate:fresh if schema changed

## Completion Report

- **Status:** Completed
- **Done:**
  1. Architecture: `/m/{store:slug}` + `StorefrontBootstrapService` / Context / Catalog / Order services; `EnsureMiniAppStorefront`; shared `MiniAppStorefrontLayout`.
  2. Files: migration (telegram identity), storefront services, Mini App controllers/pages, middleware, routes, MiniAppStorefrontTest, brain updates.
  3. Session: validate initData via existing Mini App session service → link/create customer from validated Telegram user → Laravel auth + session bind.
  4. Catalog: published simple products only; safe payloads; digital gated by `digital_delivery` entitlement; no file paths.
  5. Cart/checkout/pay: CartService + OrderService + PaymentService; methods via M16 pay.* rules; order_number / payment public_reference.
  6. Isolation: cross-store/cross-customer 404; missing == unauthorized.
  7. Validation: migrate:fresh OK; MiniAppStorefrontTest 8/8; TelegramMiniAppSession 9/9; PaymentFoundation 11/11; CartOrder 9/9; npm build OK.
  8. Blockers: none. Next: TASK-021 (not created).
- **Tests run:** `MiniAppStorefrontTest`; `TelegramMiniAppSessionTest`; `PaymentFoundationTest`; `CartOrderTest`; `migrate:fresh`; `npm run build`
- **Deviations:** none material
- **Follow-ups:** TASK-021 when assigned
- **Completed at:** 2026-07-20
