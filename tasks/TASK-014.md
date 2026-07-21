# TASK-014 — Digital Product Files Foundation

## Goal

Attach multiple private files to digital products with ProductFileService (upload/list/replace/delete), M16 file limits, digital_delivery entitlement, tenant isolation, minimal Inertia management, safe download foundation (no public access / signed URLs / orders).

## Allowed Files

- `tasks/TASK-014.md`
- `app/Catalog/ProductFileService.php`
- `app/Catalog/DigitalFileDownload.php`
- `app/Models/DigitalProductFile.php`
- `app/Models/Product.php` (relationship only)
- `app/Policies/ProductPolicy.php` (file abilities only)
- `app/Http/Controllers/StoreProductFileController.php`
- `app/Http/Requests/StoreProductFileRequest.php`
- `database/migrations/*digital_product_file*`
- `database/factories/DigitalProductFileFactory.php`
- `routes/web.php`
- `resources/js/Pages/Products/Files.tsx`
- `resources/js/Pages/Products/Show.tsx` (link to files only)
- `tests/Feature/Catalog/DigitalProductFileTest.php`
- `.project-brain/PROJECT_STATUS.md`
- `.project-brain/ACTIVE_TASK.md`
- `.project-brain/COMPLETED_TASKS.md`
- `.project-brain/TASK_BOARD.md`
- `.project-brain/CHANGELOG.md`
- `.project-brain/AGENT_HANDOFF.md`
- `.project-brain/DECISIONS.md`

## Forbidden Changes

- Payments, cart, orders, Telegram storefront, public/CDN/cloud storage, DRM, streaming, signed URLs
- New packages; full-repo scan/refactor; commit/push/tag; future task files

## Acceptance Criteria

- [x] DigitalProductFile model; private storage under local disk
- [x] ProductFileService upload/list/replace/delete + download foundation
- [x] M16 max files/size/mime; digital_delivery required; tenant isolation
- [x] Inertia file management; tests + build pass; no path exposure

## Completion Report

- **Status:** Completed
- **Done:** Private multi-file digital attachments, ProductFileService, M16 file limits, digital_delivery gate, tenant isolation, owner Inertia upload/list/delete, stream download foundation
- **Tests run:** DigitalProductFileTest 6 + StoreTenancyTest + BusinessRuleEngineTest = 33 passed; migrate:fresh OK; npm run build OK
- **Deviations:** none
- **Follow-ups:** Order-gated delivery, signed URLs, download limits, replace UI form
- **Completed at:** 2026-07-20
