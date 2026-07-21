# TASK-025-E — V1 Billing Security and Integrity Audit

## Goal

Perform a focused Aura V1 billing security and integrity audit. Repair pass closed F-01 (trial/subscription entitlement overlap).

## Allowed Files

- `tasks/TASK-025-E.md`
- `.project-brain/audits/TASK-025-E-BILLING.md`
- `.project-brain/PROJECT_STATUS.md`
- `.project-brain/ACTIVE_TASK.md`
- `.project-brain/TASK_BOARD.md`
- `.project-brain/CHANGELOG.md`
- `.project-brain/AGENT_CAPSULE.md`
- `app/Billing/StoreTrialService.php`
- `app/Entitlements/StoreEntitlementService.php`
- `tests/Feature/Billing/TrialSubscriptionIsolationRepairTest.php`

## Repair (2026-07-21)

- `StoreTrialService::assertNoBlockingSubscription` — blocks trial when active subscription or suspended subscription with linked suspended entitlements exists.
- `StoreEntitlementService` — V1 source precedence; weaker trial grants preserve stronger active/suspended entitlements.
- Focused tests in `TrialSubscriptionIsolationRepairTest`.

## Commands Run

- `php artisan test --filter=SubscriptionTrialTest`
- `php artisan test --filter=StoreEntitlementTest`
- `php artisan test --filter=TrialSubscriptionIsolationRepairTest`
- `php artisan test --filter=Billing`
- `php artisan route:list`
- `composer audit`

## Acceptance Criteria

- [x] Audit report with PASS / FIX REQUIRED / DEFER TO V2 classifications
- [x] Release recommendation (PASS or BLOCKED)
- [x] F-01 repaired
- [x] Brain files updated; TASK-025-E complete; TASK-025-F next
- [x] TASK-025 remains incomplete

## Completion Report

- **Status:** Completed (audit + repair)
- **Release recommendation:** PASS
- **Audit artifact:** `.project-brain/audits/TASK-025-E-BILLING.md`
- **Tests run:** SubscriptionTrialTest (13), StoreEntitlementTest (10), TrialSubscriptionIsolationRepairTest (8)
- **Next:** TASK-025-F
- **Completed at:** 2026-07-21
