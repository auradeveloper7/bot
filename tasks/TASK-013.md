# TASK-013 — Product Catalog Foundation

## Goal

Store-scoped product + category catalog with types/structures/statuses/stock modes, integer minor-unit money, trusted ProductCatalogService, ProductPolicy tenant isolation, M16 checks, minimal Inertia CRUD. No variants/files/images/cart.

## Allowed Files

- `tasks/TASK-013.md`
- `app/Catalog/**`
- `app/Models/Product.php`
- `app/Models/ProductCategory.php`
- `app/Models/Store.php` (relationship only)
- `app/Enums/Product*.php`
- `app/Enums/StockMode.php`
- `app/Policies/ProductPolicy.php`
- `app/Policies/StorePolicy.php` (product-related abilities only if needed)
- `app/Http/Controllers/StoreProductController.php`
- `app/Http/Requests/StoreProduct*Request.php`
- `database/migrations/*product*`
- `database/factories/ProductFactory.php`
- `database/factories/ProductCategoryFactory.php`
- `routes/web.php`
- `resources/js/Pages/Products/**`
- `resources/js/Layouts/AuthenticatedLayout.tsx` (nav only)
- `tests/Feature/Catalog/**`
- `.project-brain/PROJECT_STATUS.md`
- `.project-brain/ACTIVE_TASK.md`
- `.project-brain/COMPLETED_TASKS.md`
- `.project-brain/TASK_BOARD.md`
- `.project-brain/CHANGELOG.md`
- `.project-brain/AGENT_HANDOFF.md`
- `.project-brain/DECISIONS.md`

## Forbidden Changes

- Variants, digital files, image gallery, cart/order/payment/shipping, discounts, subscriptions
- Telegram storefront; template coupling; new packages; full-repo scan/refactor
- Commit / push / tag; future task files

## Acceptance Criteria

- [x] Product + ProductCategory models with enums and store-scoped uniqueness
- [x] Trusted create/update/publish/hide/archive lifecycle
- [x] Owner full; admin manage except archive; customer denied; no client store_id
- [x] M16 type/count/currency checks; feature entitlement check without auto-activate
- [x] Inertia list/create/edit/show; tests + build pass

## Completion Report

- **Status:** Completed
- **Done:** Product catalog foundation with integer money, lifecycle, M16 + digital_delivery entitlement check, Inertia pages
- **Tests run:** ProductCatalogTest 10 + StoreTenancyTest 14 + BusinessRuleEngineTest 13 passed; migrate:fresh OK; npm run build OK
- **Deviations:** none
- **Follow-ups:** Variants, digital files, images, inventory movements
- **Completed at:** 2026-07-20
