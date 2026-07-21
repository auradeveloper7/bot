# TASK-021 — Shipping Foundation

## Goal

Implement Aura V1 Shipping Foundation: one shipping profile per store (fixed_price / free_shipping / local_pickup), product `requires_shipping`, trusted ShippingService, owner pages, checkout integration with order shipping snapshots. No zones, weight, carriers, or postal APIs.

## Allowed Files

- `tasks/TASK-021.md`
- `app/Enums/ShippingMethod.php`
- `app/Models/ShippingProfile.php`
- `app/Shipping/ShippingService.php`
- `app/Shipping/ShippingQuote.php`
- `app/Policies/ShippingProfilePolicy.php`
- `app/Policies/StorePolicy.php` (viewShipping / manageShipping only)
- `app/Commerce/OrderService.php` (checkout shipping integration only)
- `app/Catalog/ProductCatalogService.php` (requires_shipping normalize only)
- `app/Models/Product.php` (requires_shipping only)
- `app/Models/Order.php` (shipping snapshot fields only)
- `app/Models/OrderItem.php` (requires_shipping snapshot only)
- `app/Models/Store.php` (shippingProfile relation only)
- `database/migrations/2026_07_20_000019_create_shipping_foundation.php`
- `database/factories/ShippingProfileFactory.php`
- `database/factories/ProductFactory.php` (requires_shipping default only)
- `database/factories/OrderFactory.php` (shipping defaults only)
- `app/Http/Controllers/StoreShippingController.php`
- `app/Http/Controllers/CustomerCartController.php` (checkout address + shipping summary only)
- `app/Http/Controllers/MiniApp/MiniAppCheckoutController.php` (checkout address + shipping summary only)
- `routes/web.php`
- `resources/js/Layouts/AuthenticatedLayout.tsx` (Shipping nav link only)
- `resources/js/Pages/Shipping/Settings.tsx`
- `resources/js/Pages/Shipping/Show.tsx`
- `resources/js/Pages/Cart/CheckoutSummary.tsx` (shipping address fields only)
- `resources/js/Pages/MiniApp/Checkout.tsx` (shipping address fields only)
- `resources/js/Pages/Orders/Show.tsx` (display shipping snapshot only)
- `tests/Feature/Shipping/ShippingFoundationTest.php`
- `tests/Feature/Commerce/CartOrderTest.php` (shipping-aware checkout only if needed)
- `tests/Feature/Payments/PaymentFoundationTest.php` (free shipping profile for checkout only)
- `tests/Feature/Storefront/MiniAppStorefrontTest.php` (free shipping profile for checkout only)
- `.project-brain/PROJECT_STATUS.md`
- `.project-brain/ACTIVE_TASK.md`
- `.project-brain/COMPLETED_TASKS.md`
- `.project-brain/TASK_BOARD.md`
- `.project-brain/CHANGELOG.md`
- `.project-brain/AGENT_HANDOFF.md`
- `.project-brain/AGENT_CAPSULE.md`
- `.project-brain/DECISIONS.md`

## Forbidden Changes

- Shipping zones, weight, carriers, postal APIs, multiple active profiles
- Repository-wide refactor; commit/push/tag; future task files (TASK-022+)
- Trusting client shipping amounts

## Acceptance Criteria

- [x] ShippingProfile one-per-store with fixed_price / free_shipping / local_pickup
- [x] Product requires_shipping flag
- [x] ShippingService calculate/validate method/address
- [x] Owner manage + admin view pages
- [x] Checkout applies shipping when needed; digital-only skips; server-side amount; order snapshots
- [x] AuthZ: owner manage, admin view, platform full, customer checkout use
- [x] Tests + migrate:fresh + npm run build

## Completion Report

- **Status:** Completed
- **Done:**
  1. Architecture: `ShippingProfile` (1:1 store) + `ShippingService`/`ShippingQuote`; methods fixed_price/free_shipping/local_pickup; product `requires_shipping`.
  2. Files: migration, models/enums/policy, OrderService checkout integration, owner Shipping pages, checkout UI address fields, ShippingFoundationTest + affected checkout tests.
  3. Checkout: quote from products requiring shipping; digital-only skips (`ship.digital_skip`); mixed applies once; amount server-side; order + item snapshots.
  4. AuthZ/security: owner manage, admin view, platform before; currency via M16 catalog; address required when profile says so; no client amount trust; tenant isolation.
  5. Validation: migrate:fresh OK; ShippingFoundationTest 6/6; CartOrder 9/9; PaymentFoundation 11/11; MiniAppStorefront 8/8; npm build OK.
  6. Blockers: none. Next: TASK-022 (not created).
- **Tests run:** ShippingFoundationTest; CartOrderTest; PaymentFoundationTest; MiniAppStorefrontTest; migrate:fresh; npm run build
- **Deviations:** none material
- **Follow-ups:** TASK-022 when assigned
- **Completed at:** 2026-07-20
