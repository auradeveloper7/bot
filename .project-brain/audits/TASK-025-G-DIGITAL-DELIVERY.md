# TASK-025-G — V1 Digital Delivery Security and Integrity Audit

**Date:** 2026-07-21  
**Scope:** Focused read-only audit of private digital file storage, upload validation, manager/customer download authorization, tenant isolation, order eligibility, and anti-enumeration behavior.  
**Release recommendation:** **PASS**

---

## 1. Audit scope

| Area | Files / commands reviewed |
|------|---------------------------|
| Customer delivery | `app/Storefront/DigitalDeliveryService.php` |
| Manager uploads/downloads | `app/Catalog/ProductFileService.php` |
| Models | `DigitalProductFile`, `Product`, `Order`, `OrderItem` |
| HTTP | `MiniAppDownloadsController`, `StoreProductFileController` |
| Policy / request | `ProductPolicy::manageFiles`, `StoreProductFileRequest` |
| Config / routes | `config/filesystems.php`, `routes/web.php` |
| DB | `2026_07_20_000011_create_digital_product_files_table.php` |
| Safe payloads | `DigitalProductFile::toSafePayload`, `StorefrontCatalogService` |
| Framework serve gate | `Illuminate\Filesystem\ServeFile` (signature check on `local` disk) |
| Tests | `DigitalProductFileTest`, `DigitalDeliveryTest`, `MiniAppStorefrontTest` |
| Commands | `php artisan test --filter=DigitalProductFileTest`, `DigitalDeliveryTest`, `MiniAppStorefrontTest`, `Digital`, `route:list`, `composer audit` |

**Path notes:** Task listed `app/DigitalDelivery/**` and `app/Products/ProductFileService.php`; implementation lives at `app/Storefront/DigitalDeliveryService.php` and `app/Catalog/ProductFileService.php`. Tests at `tests/Feature/Catalog/DigitalProductFileTest.php`.

---

## 2. PASS findings

| ID | Finding | Evidence |
|----|---------|----------|
| DD-01 | Private `local` disk root under `storage/app/private` | `config/filesystems.php` L33–38; `ProductFileService::DISK`, `DigitalDeliveryService::DISK` = `local` |
| DD-02 | Digital files not on `public` disk or web symlink | Upload uses `storeAs(..., 'local')`; no `public` disk usage in file services |
| DD-03 | Laravel `storage/{path}` serve route requires signature on private disk | `ServeFile::hasValidSignature` L55–60; `local` disk has no `visibility: public`; unsigned GET rejected |
| DD-04 | `storage_path` hidden from model serialization and safe payloads | `DigitalProductFile::$hidden`; `toSafePayload()` / `toArray()` omit path; tests assert omission |
| DD-05 | Storefront catalog payloads omit file paths | `StorefrontCatalogService::toSafePayload`; `MiniAppStorefrontTest::test_safe_payload_omits_private_file_paths` |
| DD-06 | Upload MIME enforced via business rules | `ProductFileService::assertFileValid` → `file.allowed_mime_types`; `DigitalProductFileTest::test_mime_and_max_files_via_business_rules` |
| DD-07 | Upload size enforced via business rules | `file.max_size_mb` in `assertFileValid`; HTTP `max:51200` in `StoreProductFileRequest` |
| DD-08 | Per-product file count limit enforced | `file.max_files_per_digital_product`; tested |
| DD-09 | Per-store total storage limit enforced | `file.max_total_storage_mb` in `assertTotalStorage` |
| DD-10 | Files only on digital products with active `digital_delivery` entitlement | `resolveDigitalProduct`, `assertDigitalDeliveryEntitlement`; `test_requires_digital_delivery_and_digital_product` |
| DD-11 | Deterministic tenant-scoped storage directory | `stores/{store_id}/products/{product_id}/files/` in `directory()` |
| DD-12 | Path-prefix validation and `..` rejection (manager) | `ProductFileService::pathBelongsToProduct` L331–337 |
| DD-13 | Path-prefix validation and `..` rejection (customer) | `DigitalDeliveryService::pathBelongsToProduct` L265–271 |
| DD-14 | Storage deletion bounded to product prefix | `deleteStoragePathIfOwned` refuses out-of-prefix paths |
| DD-15 | Manager authorization via `manageFiles` policy + tenant product resolve | `ProductPolicy::manageFiles`; `catalog->findForActor`; `test_tenant_isolation_and_customer_denied` |
| DD-16 | Manager routes behind `auth`, `verified` | `routes/web.php` L103 |
| DD-17 | Customer download requires Mini App session context | `MiniAppDownloadsController` → `StorefrontContextService::requireContext` |
| DD-18 | Customer download requires order ownership | `openDownload` L154–163, `assertOrderOwned` L206–211 |
| DD-19 | Paid-order eligibility: Paid, Processing, Completed only | `ELIGIBLE_ORDER_STATUSES`; `assertOrderPaidEligible`; unpaid → 404 in tests |
| DD-20 | Cancelled / awaiting-payment orders denied | `availabilityForOrder` cancelled branch; unpaid download `assertNotFound` |
| DD-21 | Order item must match digital product on file | `orderIncludesDigitalProduct`; wrong-product file `assertNotFound` |
| DD-22 | File `store_id` must match route store | `openDownload` L172–174; cross-store download `assertNotFound` |
| DD-23 | Cross-customer download denied | Foreign customer test in `DigitalDeliveryTest` |
| DD-24 | Cross-store download denied | Foreign store test in `DigitalDeliveryTest` |
| DD-25 | Active `digital_delivery` entitlement required for customer download | `isEntitlementActive` in `openDownload` and `listForCustomer` |
| DD-26 | Mixed physical/digital orders expose only digital files | `test_mixed_order_only_exposes_purchased_digital_files` |
| DD-27 | Missing storage file returns uniform denial (404) | `Storage::exists` check → `AuthorizationException` → `abort(404)` |
| DD-28 | Replace is transactional with row lock; old storage removed after DB update | `replace()` L89–110; `test_upload_list_replace_delete_keeps_private_storage` |
| DD-29 | Delete removes DB row then owned storage path | `delete()` L119–130 |
| DD-30 | Filename sanitization for download name | `sanitizeOriginalName`: basename, null-byte strip, length cap |
| DD-31 | Customer download response headers safe | `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`, `Content-Length` |
| DD-32 | Customer download rate limited | `throttle:30,1` on `miniapp.downloads.file` |
| DD-33 | Missing vs unauthorized anti-enumeration on customer download | `AuthorizationException` → `abort(404)` uniformly |
| DD-34 | Customer denied manager file HTTP surface | `test_customer_http_forbidden` |
| DD-35 | DB enforces `storage_path` uniqueness and store/product FK cascades | Migration L13–25 |
| DD-36 | No public/signed customer URLs; authorized stream only | `response()->streamDownload` via `readStream`; no `Storage::url` for digital files |
| DD-37 | Regression tests green | See command results |
| DD-38 | Composer dependencies clean | `composer audit`: 0 advisories |

---

## 3. FIX REQUIRED findings

**None.** No path found for unpaid, cross-customer, cross-store, or non-purchased file access within audit scope.

---

## 4. DEFER TO V2 findings

| ID | Finding | Severity | Evidence | Rationale for deferral |
|----|---------|----------|----------|------------------------|
| DV-01 | No DRM or content encryption | Info | Stream serves raw bytes | Explicit V1 out-of-scope per task rules |
| DV-02 | No CDN / cloud object storage | Info | Local disk only | V1 constraint; not a security bypass |
| DV-03 | No per-customer signed temporary download URLs | Info | Auth-gated `streamDownload` only | V1 design; Laravel serve route already signature-gated for direct disk access |
| DV-04 | No download-count or per-link expiry limits | Low | No counters on `DigitalProductFile` | Task rules: V2 limitation, not release failure |
| DV-05 | Entitlement checked at request start only, not mid-stream | Low | `openDownload` single check | Acceptable V1; re-check on long streams is V2 hardening |
| DV-06 | Manager download route not rate-limited | Low | `store.products.files.download` has no throttle | Abuse hardening; manager auth still required |
| DV-07 | Manager download lacks `Cache-Control: private` headers | Info | `StoreProductFileController::download` L85–87 | Manager-only surface; customer path has full headers |
| DV-08 | Post-purchase file delete/replace changes customer access | Info | Replace deletes old path; delete removes file | Expected catalog behavior, not authorization bypass |
| DV-09 | Possible orphaned disk object if DB write fails after `storeAs` inside transaction | Low | `upload()` transaction does not rollback filesystem | Operational edge case; paths are non-guessable UUIDs |
| DV-10 | Customer web shop has no download route (Mini App only) | Info | Downloads only under `m/{store}/…` | V1 delivery channel per product rules |

---

## 5. Command results

| Command | Result |
|---------|--------|
| `php artisan test --filter=DigitalProductFileTest` | **PASS** — 6 tests, 35 assertions |
| `php artisan test --filter=DigitalDeliveryTest` | **PASS** — 3 tests, 82 assertions |
| `php artisan test --filter=MiniAppStorefrontTest` | **PASS** — 8 tests, 89 assertions |
| `php artisan test --filter=Digital` | **PASS** — 13 tests, 132 assertions |
| `php artisan route:list` | **PASS** — 139 routes |
| `composer audit` | **PASS** — 0 security advisories |

---

## 6. Release recommendation

**PASS** — Digital files are stored on a private local disk with signature-gated framework serve routes, upload validation and business-rule limits are enforced, manager access is tenant-scoped via policy, and customer downloads require Mini App session, order ownership, paid eligibility, product match, and active digital-delivery entitlement with uniform 404 on failure. Deferred items are V1 scope limits or V2 hardening, not release blockers.
