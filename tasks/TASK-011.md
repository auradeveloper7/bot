# TASK-011 — Template Foundation and Demo Catalog

## Goal

Template model/catalog, one active assignment per store, platform admin CRUD/publish, owner select/preview, store_admin view-only, appearance-only configuration schema, two seeded demo templates, minimal Inertia pages, focused tests.

## Allowed Files

- `tasks/TASK-011.md`
- `app/Templates/**`
- `app/Models/Template.php`
- `app/Models/StoreTemplateAssignment.php`
- `app/Models/Store.php` (relationship only)
- `app/Enums/TemplateStatus.php`
- `app/Policies/StorePolicy.php` (template abilities only)
- `app/Policies/TemplatePolicy.php`
- `app/Http/Controllers/StoreTemplateController.php`
- `app/Http/Requests/AssignStoreTemplateRequest.php`
- `app/Rules/RuleCatalog.php` (template rule defaults only)
- `database/migrations/*template*`
- `database/seeders/DemoTemplateSeeder.php`
- `database/factories/TemplateFactory.php`
- `routes/web.php`
- `resources/js/Pages/Templates/**`
- `resources/js/Components/TemplateAppearancePreview.tsx`
- `resources/js/Layouts/AuthenticatedLayout.tsx` (nav only)
- `tests/Feature/Templates/**`
- `.project-brain/PROJECT_STATUS.md`
- `.project-brain/ACTIVE_TASK.md`
- `.project-brain/COMPLETED_TASKS.md`
- `.project-brain/TASK_BOARD.md`
- `.project-brain/CHANGELOG.md`
- `.project-brain/AGENT_HANDOFF.md`
- `.project-brain/DECISIONS.md`

## Forbidden Changes

- Products, orders, payments, subscriptions, Marketplace, feature activation via templates
- Separate frontend codebases; new packages; full-repo scan/refactor
- Commit / push / tag; future task files

## Acceptance Criteria

- [x] Template statuses + fields; one active assignment per store
- [x] Platform admin trusted create/update/publish
- [x] Owner catalog/preview/select; admin view current only; customer denied
- [x] Appearance-only schema; M16 catalog/availability checks
- [x] Two seeded demo templates; Inertia pages; tests + build pass

## Completion Report

- **Status:** Completed
- **Done:** Template + assignment models, typed appearance schema, admin/assignment services, demo seeds (aura-classic, aura-bazaar), Inertia catalog/preview/current, M16 catalog defaults updated
- **Tests run:** TemplateFoundationTest 10 + StoreTenancyTest 14 + BusinessRuleEngineTest 13 passed; migrate:fresh OK; npm run build OK
- **Deviations:** none
- **Follow-ups:** Paid template purchase flow later (Marketplace); Mini App rendering of assigned template later
- **Completed at:** 2026-07-20
