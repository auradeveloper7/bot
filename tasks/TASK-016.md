# TASK-016 — Store Entitlements Foundation

## Goal

Implement Aura V1 store entitlements as the single source of truth for store capabilities: StoreEntitlement model, types/statuses, StoreEntitlementService, EntitlementEvaluationService, time-based and unlimited entitlements, M16 + Feature integration, store-scoped resolution, minimal owner Inertia pages. No payment, billing, referrals, marketplace purchases, or Telegram changes.

## Allowed Files

- `tasks/TASK-016.md`
- `app/Entitlements/StoreEntitlementService.php`
- `app/Entitlements/EntitlementEvaluationService.php`
- `app/Enums/EntitlementType.php`
- `app/Enums/EntitlementStatus.php`
- `app/Models/StoreEntitlement.php`
- `app/Models/Feature.php` (relationship only)
- `app/Models/Store.php` (relationship only)
- `app/Policies/StoreEntitlementPolicy.php`
- `app/Policies/StorePolicy.php` (entitlement abilities only)
- `app/Features/FeatureAssignmentService.php` (reuse entitlements for activate/deactivate/active checks)
- `app/Catalog/ProductCatalogService.php` (digital_delivery check via entitlements only)
- `app/Catalog/ProductFileService.php` (digital_delivery check via entitlements only)
- `app/Http/Controllers/StoreEntitlementController.php`
- `app/Http/Controllers/StoreFeatureController.php` (active state via entitlements only)
- `database/migrations/*store_entitlement*`
- `database/factories/StoreEntitlementFactory.php`
- `routes/web.php`
- `resources/js/Layouts/AuthenticatedLayout.tsx` (nav link only)
- `resources/js/Pages/Entitlements/Index.tsx`
- `resources/js/Pages/Entitlements/Show.tsx`
- `tests/Feature/Entitlements/StoreEntitlementTest.php`
- `.project-brain/PROJECT_STATUS.md`
- `.project-brain/ACTIVE_TASK.md`
- `.project-brain/COMPLETED_TASKS.md`
- `.project-brain/TASK_BOARD.md`
- `.project-brain/CHANGELOG.md`
- `.project-brain/AGENT_HANDOFF.md`
- `.project-brain/DECISIONS.md`

## Forbidden Changes

- Payment, billing, coupons, referral rewards, marketplace purchases
- Telegram changes; new packages; full-repo refactor; commit/push/tag; future task files

## Acceptance Criteria

- [x] StoreEntitlement + types/statuses; grant/evaluate/lifecycle services
- [x] Time-based + unlimited duration; M16 max active entitlements; feature activation reuses entitlements
- [x] Tenant isolation; owner active list + details pages
- [x] Tests + StoreTenancyTest + migrate:fresh + npm run build

## Completion Report

- **Status:** Completed
- **Done:** StoreEntitlement SSoT; types/statuses; grant/evaluate/lifecycle; feature activation grants entitlements; digital_delivery via evaluator; owner Inertia pages; tenant isolation
- **Tests run:** StoreEntitlementTest 10 + FeatureFoundationTest 10 + StoreTenancyTest + BusinessRuleEngineTest = 47 passed; migrate:fresh OK; npm run build OK
- **Deviations:** none
- **Follow-ups:** Payment/subscription grant paths, marketplace purchase → entitlement, referral gift entitlements, capability→M16 overlay from active entitlements
- **Completed at:** 2026-07-20
