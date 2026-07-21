# TASK-025-H — V1 Notification Security and Integrity Audit

**Date:** 2026-07-21  
**Scope:** Focused read-only audit of internal database notifications: ownership, tenant/customer isolation, dispatch integrity, payload safety, trigger correctness, and Mini App access.  
**Repair:** Payment action URLs and Mini App store isolation (2026-07-21).  
**Release recommendation:** **PASS**

---

## 1. Audit scope

| Area | Files / commands reviewed |
|------|---------------------------|
| Dispatcher | `app/Notifications/NotificationDispatcher.php` |
| Center / payload | `NotificationCenterService.php`, `NotificationPayload.php`, `InternalDatabaseNotification.php` |
| HTTP | `MiniAppNotificationsController.php`, `NotificationController.php` |
| Routes | `routes/web.php` (manager + Mini App notification routes) |
| DB | `2026_07_20_000021_create_notifications_table.php` |
| Triggers (spot-check) | `OrderService`, `PaymentService`, `StoreSubscriptionService`, `StoreTrialService`, `ReferralRewardService` |
| Tests | `tests/Feature/Notifications/NotificationFoundationTest.php` (11 tests after repair) |
| Commands | `C:\php83\php.exe artisan test --filter=NotificationFoundationTest`, `Notification`, `route:list`, `composer audit`, `npm run build` |

**Out of scope (V1):** email, SMS, push, Telegram outbound channels.

---

## 2. PASS findings

| ID | Finding | Evidence |
|----|---------|----------|
| NF-01 | Database-only channel; no mail/SMS/Telegram | `InternalDatabaseNotification::via` → `['database']` |
| NF-02 | Allow-listed payload keys with validation | `NotificationPayload::ROOT_KEYS`, `assertSafe()`, `fromDatabaseArray()` |
| NF-03 | `action_url` restricted to relative `/` paths | `assertSafe()` L102–114 |
| NF-04 | `reference_type` restricted to lowercase snake_case | `assertSafe()` L116–122 |
| NF-05 | Dispatch deferred until after DB commit | `safeAfterCommit` L310–332 |
| NF-06 | Dispatch failures swallowed; business state preserved | try/catch + `Log::warning` |
| NF-07 | Multi-recipient partial failure isolated | `dispatchMany` per-recipient try/catch |
| NF-08 | Deleted recipients skipped at dispatch | `dispatch()` L38–41 |
| NF-09 | New-order alerts to store owner + active admins only | `storeStaffRecipients()` |
| NF-10 | Customers excluded from staff order notifications | `NotificationFoundationTest` |
| NF-11 | Platform admin excluded from tenant order alerts | `test_platform_admin_does_not_auto_receive_tenant_order_notifications` |
| NF-12 | Payment outcome notifies payer (store orders) | `notifyPaymentOutcome` StoreOrder branch |
| NF-13 | Subscription payment notifies store owner only | PlatformSubscription branch |
| NF-14 | Only Succeeded/Failed statuses trigger payment alerts | L105–112 |
| NF-15 | Digital delivery alert after paid digital order | `PaymentService` L614–618 |
| NF-16 | Digital message reflects entitlement; no paths leaked | `notifyDigitalOrderPaid`; `actionUrl: null` |
| NF-17 | Subscription events allow-listed; owner-only | `notifySubscriptionEvent` |
| NF-18 | Trial events allow-listed; owner-only | `notifyTrialEvent` |
| NF-19 | Referral reward notifies referrer and referred | `notifyReferralRewarded` |
| NF-20 | List/read scoped to actor's notifications relation | `NotificationCenterService` |
| NF-21 | Cross-user mark-read denied | test L114–116 |
| NF-22 | Mark-all-read scoped to current user | `test_mark_all_read_is_scoped_to_current_user` |
| NF-23 | Manager routes behind `auth`, `verified` | `routes/web.php` L103 |
| NF-24 | Mini App routes behind `auth`, `verified`, `miniapp` | L52, L79–86 |
| NF-25 | Mini App requires storefront session | `requireContext` |
| NF-26 | No user API to spoof notifications | Only `NotificationDispatcher` writes |
| NF-27 | Order action URL tenant-authorized at destination | `StoreOrderController::show` + `findForOwner` |
| NF-28 | Referral URLs map to auth customer routes | `/shop/{store}/referral`, `/rewards` |
| NF-29 | Billing action URLs map to owner routes | `/store/billing/subscription`, `/trial` |
| NF-30 | Standard Laravel notifications table | Migration UUID + morph notifiable |
| NF-31 | Queued database delivery | `ShouldQueue` on `InternalDatabaseNotification` |
| NF-32 | Payment action URL uses `public_reference` (repaired) | `customerPaymentActionUrl()`; `test_payment_notification_action_url_uses_public_reference` |
| NF-33 | Telegram customers get Mini App payment URL (repaired) | `route('miniapp.payments.show', …)`; `test_telegram_customer_payment_notification_uses_mini_app_route` |
| NF-34 | Mini App list/unread scoped to current store (repaired) | `listForUser`/`unreadCount`/`markAllRead` with `storeId`; `test_mini_app_lists_only_current_store_notifications` |
| NF-35 | Mini App mark-read rejects other-store notification (repaired) | `markRead` store check + `abort(404)`; `test_mini_app_cannot_mark_other_store_notification_read` |
| NF-36 | Web center shows all user notifications (repaired) | `test_web_notification_center_still_lists_all_user_notifications` |
| NF-37 | Mini App notification routes rate-limited | `throttle:30,1` on L79–86 |
| NF-38 | Regression tests green | 11 tests, 90 assertions |

---

## 3. FIX REQUIRED findings

**None** (NV-02, NV-03, NV-05, NV-06 repaired 2026-07-21).

---

## 4. DEFER TO V2 findings

| ID | Finding | Severity | Evidence | Rationale |
|----|---------|----------|----------|-----------|
| NV-01 | No email/SMS/push/Telegram outbound | Info | Database channel only | V1 limitation |
| NV-04 | Digital delivery has no `action_url` | Info | `actionUrl: null` | UX gap |
| NV-07 | Foreign mark-read on web center returns 403 | Info | `AuthorizationException` | Optional hardening |
| NV-08 | `reference_id` exposes internal IDs to recipient | Info | Payload field | Recipient authorized at destination |
| NV-09 | No retention/expiry policy | Info | Standard persistence | Operational V2 |

---

## 5. Command results

| Command | Result |
|---------|--------|
| `C:\php83\php.exe artisan test --filter=NotificationFoundationTest` | **PASS** — 11 tests, 90 assertions |
| `C:\php83\php.exe artisan test --filter=Notification` | **PASS** — 11 tests, 90 assertions |
| `C:\php83\php.exe artisan route:list` | **PASS** — 139 routes |
| `composer audit` | **NOT RUN** — packagist.org connection timeout |
| `npm run build` | **PASS** |

---

## 6. Release recommendation

**PASS** — Internal notifications are database-only with allow-listed payloads, after-commit dispatch with failure isolation, strict per-user read/list scoping, Mini App store isolation, correct payment action URLs via `public_reference`, and verified trigger integrity. Deferred items are V1 channel/UX limits or V2 hardening, not release blockers.
