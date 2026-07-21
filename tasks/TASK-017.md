# TASK-017 — Subscription and Trial Foundation

## Goal

Implement Aura V1 subscription plans, store subscriptions, and store trials without payment execution. Platform admin manages plans; owners view plans and manage trial/subscription lifecycle; entitlements granted/revoked via StoreEntitlementService only. Reuse M16 trial/subscription rules and currency catalog.

## Allowed Files

- `tasks/TASK-017.md`
- `app/Billing/PlanConfiguration.php`
- `app/Billing/SubscriptionPlanService.php`
- `app/Billing/StoreSubscriptionService.php`
- `app/Billing/StoreTrialService.php`
- `app/Enums/PlanStatus.php`
- `app/Enums/BillingPeriod.php`
- `app/Enums/SubscriptionStatus.php`
- `app/Enums/TrialStatus.php`
- `app/Models/SubscriptionPlan.php`
- `app/Models/StoreSubscription.php`
- `app/Models/StoreTrial.php`
- `app/Models/StoreTrialEligibility.php`
- `app/Models/Store.php` (relationships only)
- `app/Policies/SubscriptionPlanPolicy.php`
- `app/Policies/StorePolicy.php` (subscription/trial abilities only)
- `app/Entitlements/StoreEntitlementService.php` (trusted grant/transition helpers for billing sources only)
- `app/Http/Controllers/StoreBillingController.php`
- `database/migrations/*subscription*`
- `database/migrations/*trial*`
- `database/factories/SubscriptionPlanFactory.php`
- `database/factories/StoreSubscriptionFactory.php`
- `database/factories/StoreTrialFactory.php`
- `routes/web.php`
- `resources/js/Layouts/AuthenticatedLayout.tsx` (nav links only)
- `resources/js/Pages/Billing/Plans.tsx`
- `resources/js/Pages/Billing/Subscription.tsx`
- `resources/js/Pages/Billing/Trial.tsx`
- `tests/Feature/Billing/SubscriptionTrialTest.php`
- `.project-brain/PROJECT_STATUS.md`
- `.project-brain/ACTIVE_TASK.md`
- `.project-brain/COMPLETED_TASKS.md`
- `.project-brain/TASK_BOARD.md`
- `.project-brain/CHANGELOG.md`
- `.project-brain/AGENT_HANDOFF.md`
- `.project-brain/AGENT_CAPSULE.md`
- `.project-brain/DECISIONS.md`

## Forbidden Changes

- Payment gateway, invoices, card-to-card, auto-renewal, coupons, referrals, marketplace purchases
- Telegram changes; direct StoreFeature writes; new packages; full-repo refactor; commit/push/tag; future task files

## Acceptance Criteria

- [x] Plans/subscriptions/trials with required fields and statuses
- [x] Trusted services; entitlement grant/revoke via StoreEntitlementService
- [x] M16 trial rules + currency catalog; one trial per store with admin reset
- [x] Owner plans/subscription/trial pages; admin view-only; customer denied
- [x] Tests + migrate:fresh + npm run build

## Completion Report

- **Status:** Completed (repaired)
- **Done:** Trusted-only subscription activation; owner select/replace pending without entitlements; removed owner HTTP activate; platform activate grants once
- **Tests run:** SubscriptionTrialTest 13 + StoreEntitlementTest 10 = 23 passed; npm run build OK
- **Deviations:** none
- **Follow-ups:** Payment service trusted source wiring when gateway exists
- **Completed at:** 2026-07-20
- **Repair:** Owner must not activate paid subscriptions (2026-07-20)
