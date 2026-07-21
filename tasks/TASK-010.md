# TASK-010 — Store Profile and Settings

## Goal

Editable store profile/settings with tenant isolation, owner/admin authorization, BusinessRuleEngine language/currency validation, safe logo upload, and a minimal Inertia settings page.

## Allowed Files

- `tasks/TASK-010.md`
- `app/Tenancy/StoreSettingsService.php`
- `app/Tenancy/StoreLogoStorage.php`
- `app/Http/Controllers/StoreSettingsController.php`
- `app/Http/Controllers/Controller.php` (AuthorizesRequests trait)
- `app/Http/Requests/StoreSettingsUpdateRequest.php`
- `app/Models/Store.php`
- `app/Policies/StorePolicy.php`
- `database/migrations/*store_profile*`
- `database/factories/StoreFactory.php`
- `routes/web.php`
- `resources/js/Pages/Store/Settings.tsx`
- `resources/js/Layouts/AuthenticatedLayout.tsx` (nav link only)
- `tests/Feature/Tenancy/StoreSettingsTest.php`
- `.project-brain/PROJECT_STATUS.md`
- `.project-brain/ACTIVE_TASK.md`
- `.project-brain/COMPLETED_TASKS.md`
- `.project-brain/TASK_BOARD.md`
- `.project-brain/CHANGELOG.md`
- `.project-brain/AGENT_HANDOFF.md`
- `.project-brain/DECISIONS.md`

## Forbidden Changes

- Templates, products, orders, payments, subscriptions, Marketplace, Telegram UI
- Unrelated page redesigns; full-repo scan/refactor; new packages
- Commit / push / tag; future task files

## Acceptance Criteria

- [x] Profile fields persisted; status unchanged via settings
- [x] Tenant isolation; no trusted store_id from client for owners/admins
- [x] Owner full edit; store_admin safe fields; customer denied; platform via policy
- [x] Language/currency via BusinessRuleEngine catalogs
- [x] Safe logo upload/replace/delete
- [x] StoreSettingsTest + StoreTenancyTest pass; npm build passes

## Completion Report

- **Status:** Completed
- **Done:** Store profile fields, StoreSettingsService + logo storage, policy abilities, Inertia settings page, HTTP routes, tests
- **Tests run:** StoreSettingsTest 11 + StoreTenancyTest 14 passed; npm run build OK; migrate OK
- **Deviations:** none
- **Follow-ups:** multi-language/currency lists per shop later (M11); status transitions elsewhere
- **Completed at:** 2026-07-20
