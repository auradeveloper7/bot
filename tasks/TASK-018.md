# TASK-018 — Platform Admin Foundation

## Goal

Implement Aura V1 Platform Admin foundation: overview dashboard, store/subscription/trial/entitlement/template/feature/rules management, store status, trial eligibility reset, trusted entitlement gifting. platform_admin only. Reuse existing trusted services. No payment, Telegram admin UI, marketplace, or notifications.

## Allowed Files

- `tasks/TASK-018.md`
- `app/Platform/PlatformOverviewService.php`
- `app/Platform/PlatformStoreAdminService.php`
- `app/Platform/PlatformAdminGate.php`
- `app/Http/Middleware/EnsurePlatformAdmin.php`
- `app/Http/Controllers/Platform/PlatformOverviewController.php`
- `app/Http/Controllers/Platform/PlatformStoreController.php`
- `app/Http/Controllers/Platform/PlatformPlanController.php`
- `app/Http/Controllers/Platform/PlatformSubscriptionController.php`
- `app/Http/Controllers/Platform/PlatformTrialController.php`
- `app/Http/Controllers/Platform/PlatformEntitlementController.php`
- `app/Http/Controllers/Platform/PlatformTemplateController.php`
- `app/Http/Controllers/Platform/PlatformFeatureController.php`
- `app/Http/Controllers/Platform/PlatformRuleController.php`
- `app/Billing/SubscriptionPlanService.php` (listAllForPlatform only)
- `bootstrap/app.php` (middleware alias only)
- `routes/web.php`
- `resources/js/Layouts/AuthenticatedLayout.tsx` (Platform nav link only)
- `resources/js/Components/PlatformNav.tsx`
- `resources/js/types/index.d.ts` (User.role only)
- `resources/js/Pages/Platform/Overview.tsx`
- `resources/js/Pages/Platform/Stores/Index.tsx`
- `resources/js/Pages/Platform/Stores/Show.tsx`
- `resources/js/Pages/Platform/Plans/Index.tsx`
- `resources/js/Pages/Platform/Subscriptions/Index.tsx`
- `resources/js/Pages/Platform/Trials/Index.tsx`
- `resources/js/Pages/Platform/Entitlements/Index.tsx`
- `resources/js/Pages/Platform/Templates/Index.tsx`
- `resources/js/Pages/Platform/Features/Index.tsx`
- `resources/js/Pages/Platform/Rules/Index.tsx`
- `tests/Feature/Platform/PlatformAdminTest.php`
- `.project-brain/PROJECT_STATUS.md`
- `.project-brain/ACTIVE_TASK.md`
- `.project-brain/COMPLETED_TASKS.md`
- `.project-brain/TASK_BOARD.md`
- `.project-brain/CHANGELOG.md`
- `.project-brain/AGENT_HANDOFF.md`
- `.project-brain/AGENT_CAPSULE.md`
- `.project-brain/DECISIONS.md`

## Forbidden Changes

- Payment, financial reporting, Telegram management UI, ads, marketplace, notifications
- Direct capability DB mutations; new packages; full-repo refactor; commit/push/tag; future task files

## Acceptance Criteria

- [x] Platform overview with required counts
- [x] Store/plan/subscription/trial/entitlement/template/feature/rules management via trusted services
- [x] platform_admin only; non-admins forbidden
- [x] Tests + npm run build

## Completion Report

- **Status:** Completed
- **Done:**
  1. Architecture: `PlatformAdminGate` + `EnsurePlatformAdmin` middleware; services `PlatformOverviewService` / `PlatformStoreAdminService`; controllers under `app/Http/Controllers/Platform/`; routes `/platform/*`.
  2. Files: Platform services/middleware/controllers, web routes, Inertia Platform pages + PlatformNav, AuthenticatedLayout link, PlatformAdminTest, brain updates.
  3. Managed modules: stores (status/trial reset/gift/activate), plans, subscriptions, trials, entitlements, templates, features, business rules, overview.
  4. Security: auth+verified+platform_admin; gate asserts role+PlatformAccess; service-level auth via existing policies; tenant isolation preserved; no direct capability DB mutations.
  5. Tests: PlatformAdminTest 10/10; SubscriptionTrial/StoreEntitlement/Feature/Template/Rules/Tenancy/Settings 81/81; `npm run build` OK.
  6. Blockers: none. Next: TASK-019 (not created).
- **Tests run:** `PlatformAdminTest`; affected module filters listed above; `npm run build`
- **Deviations:** none material
- **Follow-ups:** TASK-019 when assigned
- **Completed at:** 2026-07-20
