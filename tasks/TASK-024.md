# TASK-024 — Aura V1 Telegram Store Experience

## Goal

Complete V1 Mini App customer experience: trusted digital delivery downloads, polished storefront pages, order/payment/shipping/download clarity. No new major modules.

## Allowed Files

- `tasks/TASK-024.md`
- `app/Storefront/DigitalDeliveryService.php`
- `app/Storefront/StorefrontOrderService.php`
- `app/Http/Controllers/MiniApp/MiniAppDownloadsController.php`
- `app/Http/Controllers/MiniApp/MiniAppOrderController.php`
- `app/Http/Controllers/MiniApp/MiniAppNotificationsController.php`
- `routes/web.php`
- `resources/js/Layouts/MiniAppStorefrontLayout.tsx`
- `resources/js/Pages/MiniApp/Home.tsx`
- `resources/js/Pages/MiniApp/Catalog.tsx`
- `resources/js/Pages/MiniApp/Product.tsx`
- `resources/js/Pages/MiniApp/Cart.tsx`
- `resources/js/Pages/MiniApp/Checkout.tsx`
- `resources/js/Pages/MiniApp/Order.tsx`
- `resources/js/Pages/MiniApp/Orders.tsx`
- `resources/js/Pages/MiniApp/Downloads.tsx`
- `resources/js/Pages/MiniApp/Notifications.tsx`
- `resources/js/Pages/MiniApp/Pay.tsx`
- `resources/js/Pages/MiniApp/PaymentStatus.tsx`
- `tests/Feature/Storefront/DigitalDeliveryTest.php`
- `tests/Feature/Storefront/MiniAppStorefrontTest.php` (only if nav/route assertions need updates)
- `.project-brain/PROJECT_STATUS.md`
- `.project-brain/ACTIVE_TASK.md`
- `.project-brain/COMPLETED_TASKS.md`
- `.project-brain/TASK_BOARD.md`
- `.project-brain/CHANGELOG.md`
- `.project-brain/AGENT_HANDOFF.md`
- `.project-brain/AGENT_CAPSULE.md`
- `.project-brain/DECISIONS.md`

## Forbidden Changes

- Signed public URLs, DRM, download-count limits, variants, refunds, marketing
- Email/SMS/Telegram outbound, webhooks, real gateway, owner/platform redesign
- Repository-wide refactor; commit/push/tag; TASK-025+ files

## Acceptance Criteria

- [x] DigitalDeliveryService: ownership + paid + item + entitlement checks; stream download
- [x] Uniform deny (404) for unauthorized/missing
- [x] My Downloads Mini App page + rate-limited download route
- [x] Storefront nav: home, products, cart, orders, downloads, notifications
- [x] Order page: timeline, payment, shipping when required, digital eligibility
- [x] Empty/loading/validation/success/failure states on Mini App pages
- [x] Tests green + npm run build

## Completion Report

- **Status:** Completed
- **Done:** DigitalDeliveryService + Mini App downloads; orders list; notifications in Mini App; storefront polish + shared nav; safe order timeline/payment/shipping/digital states
- **Tests run:** DigitalDeliveryTest (3), MiniAppStorefrontTest (8), DigitalProductFileTest (6), PaymentFoundationTest (11), CartOrderTest (9), NotificationFoundationTest (6), npm run build — all passed (no schema migration)
- **Deviations:** none material
- **Follow-ups:** TASK-025 (not created)
- **Completed at:** 2026-07-20
