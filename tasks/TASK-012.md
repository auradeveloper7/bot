# TASK-012 — Feature System Foundation

## Goal

Feature + category models, StoreFeature assignment, typed configuration schema, platform admin management, store owner visibility/activation for free features, M16 integration, demo catalog, minimal Inertia pages. Independent from templates. No payments.

## Allowed Files

- `tasks/TASK-012.md`
- `app/Features/**`
- `app/Models/Feature.php`
- `app/Models/FeatureCategory.php`
- `app/Models/StoreFeature.php`
- `app/Models/Store.php` (relationship only)
- `app/Enums/FeatureStatus.php`
- `app/Policies/StorePolicy.php` (feature abilities only)
- `app/Policies/FeaturePolicy.php`
- `app/Http/Controllers/StoreFeatureController.php`
- `app/Http/Requests/ActivateStoreFeatureRequest.php`
- `app/Rules/RuleCatalog.php` (feature rule defaults only)
- `database/migrations/*feature*`
- `database/seeders/DemoFeatureSeeder.php`
- `database/factories/FeatureFactory.php`
- `database/factories/FeatureCategoryFactory.php`
- `routes/web.php`
- `resources/js/Pages/Features/**`
- `resources/js/Layouts/AuthenticatedLayout.tsx` (nav only)
- `tests/Feature/Features/**`
- `.project-brain/PROJECT_STATUS.md`
- `.project-brain/ACTIVE_TASK.md`
- `.project-brain/COMPLETED_TASKS.md`
- `.project-brain/TASK_BOARD.md`
- `.project-brain/CHANGELOG.md`
- `.project-brain/AGENT_HANDOFF.md`
- `.project-brain/DECISIONS.md`

## Forbidden Changes

- Payments, products, orders, Marketplace, Telegram, template coupling
- New packages; full-repo scan/refactor; commit/push/tag; future task files

## Acceptance Criteria

- [x] Feature/category/StoreFeature models + statuses
- [x] Typed configuration schema; platform admin CRUD
- [x] Owner catalog/details/activate free; admin view; customer denied
- [x] M16 catalog + max active entitlements checks
- [x] Demo seeder; Inertia pages; tests + build pass

## Completion Report

- **Status:** Completed
- **Done:** Feature system foundation, demo catalog (3 features / 2 categories), assignment service, Inertia catalog/active/details, M16 `feature.catalog`
- **Tests run:** FeatureFoundationTest 10 + StoreTenancyTest 14 + BusinessRuleEngineTest 13 passed; migrate:fresh OK; npm run build OK
- **Deviations:** none
- **Follow-ups:** Payment/subscription activation for paid features; capability wizards (M15); Marketplace packages
- **Completed at:** 2026-07-20
