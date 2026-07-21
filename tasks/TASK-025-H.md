# TASK-025-H — V1 Notification Security and Integrity Audit

## Goal

Perform a focused Aura V1 Notification Security and Integrity Audit only. No application code fixes (repair completed separately).

## Allowed Files

- `tasks/TASK-025-H.md`
- `.project-brain/audits/TASK-025-H-NOTIFICATIONS.md`
- `.project-brain/PROJECT_STATUS.md`
- `.project-brain/ACTIVE_TASK.md`
- `.project-brain/TASK_BOARD.md`
- `.project-brain/CHANGELOG.md`
- `.project-brain/AGENT_CAPSULE.md`

## Forbidden Changes

- Application code, config, routes, middleware, dependencies (except repair pass)
- Email, SMS, push, or Telegram outbound notification channels
- Full test suite; commit/push/tag
- Marking TASK-025 complete

## Audit Scope (read-only)

- `.project-brain/AGENT_CAPSULE.md`
- `app/Notifications/**`
- `app/Http/Controllers/MiniApp/MiniAppNotificationsController.php`
- `app/Http/Controllers/NotificationController.php`
- `routes/web.php`
- `database/migrations/2026_07_20_000021_create_notifications_table.php`
- `tests/Feature/Notifications/NotificationFoundationTest.php`
- Dispatch call sites verified: `OrderService`, `PaymentService`, `StoreSubscriptionService`, `StoreTrialService`, `ReferralRewardService`

## Repair (2026-07-21)

- Payment notification `action_url` uses `public_reference` via named routes; Telegram-linked customers get Mini App path.
- Mini App notification list/read scoped to current store via trusted `storeId` in `NotificationCenterService`.
- Mini App notification routes rate-limited `throttle:30,1`.

## Commands Run

- `C:\php83\php.exe artisan test --filter=NotificationFoundationTest`
- `C:\php83\php.exe artisan test --filter=Notification`
- `C:\php83\php.exe artisan route:list`
- `composer audit`
- `npm run build`

## Acceptance Criteria

- [x] Audit report with PASS / FIX REQUIRED / DEFER TO V2 classifications
- [x] Release recommendation (PASS or BLOCKED)
- [x] NV-02/NV-03/NV-05/NV-06 repaired
- [x] Brain files updated; TASK-025-H complete; TASK-025-I next
- [x] TASK-025 remains incomplete

## Completion Report

- **Status:** Completed (audit + repair)
- **Release recommendation:** PASS
- **Audit artifact:** `.project-brain/audits/TASK-025-H-NOTIFICATIONS.md`
- **Tests run:** NotificationFoundationTest (11), Notification filter (11), route:list (139 routes), npm run build (pass); composer audit (network timeout)
- **Next:** TASK-025-I
- **Completed at:** 2026-07-21
