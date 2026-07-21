# TASK-023 — Internal Notifications Foundation

## Goal

Aura V1 internal notifications: database-backed only, trusted NotificationDispatcher, safe payloads, read/unread, minimal UI + badge. Domain triggers after successful state changes; notification failures never roll back business transactions.

## Allowed Files

- `tasks/TASK-023.md`
- `app/Enums/NotificationCategory.php`
- `app/Enums/NotificationAudience.php`
- `app/Notifications/NotificationPayload.php`
- `app/Notifications/InternalDatabaseNotification.php`
- `app/Notifications/NotificationDispatcher.php`
- `app/Notifications/NotificationCenterService.php`
- `app/Http/Controllers/NotificationController.php`
- `app/Http/Middleware/HandleInertiaRequests.php`
- `database/migrations/2026_07_20_000021_create_notifications_table.php`
- `routes/web.php`
- `resources/js/types/index.d.ts`
- `resources/js/Layouts/AuthenticatedLayout.tsx`
- `resources/js/Pages/Notifications/Index.tsx`
- `app/Commerce/OrderService.php` (dispatch hooks only)
- `app/Payments/PaymentService.php` (dispatch hooks only)
- `app/Billing/StoreSubscriptionService.php` (dispatch hooks only)
- `app/Billing/StoreTrialService.php` (dispatch hooks only)
- `app/Referral/ReferralRewardService.php` (dispatch hooks only)
- `tests/Feature/Notifications/NotificationFoundationTest.php`
- `.project-brain/PROJECT_STATUS.md`
- `.project-brain/ACTIVE_TASK.md`
- `.project-brain/COMPLETED_TASKS.md`
- `.project-brain/TASK_BOARD.md`
- `.project-brain/CHANGELOG.md`
- `.project-brain/AGENT_HANDOFF.md`
- `.project-brain/AGENT_CAPSULE.md`
- `.project-brain/DECISIONS.md`

## Forbidden Changes

- Email, SMS, Telegram outbound, push, external providers, preferences, marketing
- Business-action notifications; repository-wide refactor; commit/push/tag; TASK-024+ files

## Acceptance Criteria

- [x] Database notifications with safe payload schema
- [x] Audiences + categories as specified
- [x] Trusted dispatcher; failures isolated from business txs
- [x] Read one / read all; own-notifications-only AuthZ
- [x] Minimal center UI + unread badge
- [x] Triggers: order, payment, subscription/trial, referral, digital paid
- [x] Tests + migrate:fresh + npm run build

## Completion Report

- **Status:** Completed
- **Done:** Laravel DB notifications; NotificationDispatcher + center service; order/payment/subscription/trial/referral/digital triggers; Index UI + nav badge; AuthZ own-only
- **Tests run:** NotificationFoundationTest (6), PaymentFoundationTest (11), SubscriptionTrialTest (13), CartOrderTest (9), ReferralFoundationTest (7), StoreEntitlementTest (10), migrate:fresh, npm run build — all passed
- **Deviations:** Digital delivery action_url omitted (no customer digital download page in V1); payment rejected uses Failed status notification path
- **Follow-ups:** TASK-024 (not created)
- **Completed at:** 2026-07-20
