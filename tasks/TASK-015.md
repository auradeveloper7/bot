# TASK-015 — Cart and Order Foundation

## Goal

Implement Aura V1 store-scoped customer cart, cart items for simple published products, quantity validation, integer minor-unit price snapshots, order/order-item foundations with V1 statuses, trusted cart + checkout services, tenant isolation, focused tests, and minimal owner/customer Inertia surfaces. No payment, shipping, downloads, discounts, variants, or Telegram storefront UI.

## Allowed Files

- `tasks/TASK-015.md`
- `app/Commerce/CartService.php`
- `app/Commerce/OrderService.php`
- `app/Enums/OrderStatus.php`
- `app/Models/Cart.php`
- `app/Models/CartItem.php`
- `app/Models/Order.php`
- `app/Models/OrderItem.php`
- `app/Models/Product.php` (relationship only)
- `app/Models/Store.php` (relationship only)
- `app/Models/User.php` (relationship only)
- `app/Policies/CartPolicy.php`
- `app/Policies/OrderPolicy.php`
- `app/Http/Controllers/StoreOrderController.php`
- `app/Http/Controllers/CustomerCartController.php`
- `app/Http/Requests/AddCartItemRequest.php`
- `app/Http/Requests/UpdateCartItemRequest.php`
- `app/Rules/RuleCatalog.php` (`policy.order_statuses` default only)
- `database/migrations/*cart*`
- `database/migrations/*order*`
- `database/factories/CartFactory.php`
- `database/factories/CartItemFactory.php`
- `database/factories/OrderFactory.php`
- `database/factories/OrderItemFactory.php`
- `routes/web.php`
- `resources/js/Layouts/AuthenticatedLayout.tsx` (nav links only)
- `resources/js/Pages/Orders/Index.tsx`
- `resources/js/Pages/Orders/Show.tsx`
- `resources/js/Pages/Cart/Show.tsx`
- `resources/js/Pages/Cart/CheckoutSummary.tsx`
- `tests/Feature/Commerce/CartOrderTest.php`
- `.project-brain/PROJECT_STATUS.md`
- `.project-brain/ACTIVE_TASK.md`
- `.project-brain/COMPLETED_TASKS.md`
- `.project-brain/TASK_BOARD.md`
- `.project-brain/CHANGELOG.md`
- `.project-brain/AGENT_HANDOFF.md`
- `.project-brain/DECISIONS.md`

## Forbidden Changes

- Payment execution, shipping execution, digital customer downloads
- Discounts, product variants, Telegram storefront UI
- Stock movement automation, notifications
- New packages; full-repo scan/refactor; commit/push/tag; future task files

## Acceptance Criteria

- [x] Store-scoped cart per customer; items for simple published products only
- [x] Quantity validation + integer minor-unit price snapshots
- [x] Order + order items with statuses: pending, awaiting_payment, paid, processing, completed, cancelled
- [x] Trusted CartService + OrderService (checkout creates order from cart)
- [x] Tenant isolation; owner order list/details; customer cart + checkout summary
- [x] Focused tests + StoreTenancyTest + migrate:fresh + npm run build

## Completion Report

- **Status:** Completed
- **Done:** Store-scoped carts/items; price snapshots; Order/OrderItem + V1 statuses; CartService/OrderService checkout; M16 open-order/suspend/status gates; owner Orders pages; customer cart + checkout summary; tenant isolation tests
- **Tests run:** CartOrderTest 9 passed; StoreTenancyTest + ProductCatalogTest + DigitalProductFileTest + BusinessRuleEngineTest = 43 passed; migrate:fresh OK; npm run build OK
- **Deviations:** none
- **Follow-ups:** Payment execution, shipping, stock movements, digital delivery gating by order, Telegram Mini App storefront cart UI
- **Completed at:** 2026-07-20
