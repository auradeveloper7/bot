# TASK-022 — Referral and Rewards Foundation

## Goal

Implement Aura V1 Referral and Rewards Foundation: one referral program per store, store-scoped customer codes, referral history, allow-listed reward config. Store-side rewards via StoreEntitlementService; customer-side rewards via CustomerRewardService. No wallets, cashback, coupons, MLM, or payment integrations.

## Allowed Files

- `tasks/TASK-022.md`
- `app/Enums/ReferralStatus.php`
- `app/Enums/ReferralRewardTarget.php`
- `app/Enums/ReferralRewardSide.php`
- `app/Enums/ReferralRewardAudience.php`
- `app/Enums/CustomerRewardType.php`
- `app/Enums/CustomerRewardStatus.php`
- `app/Models/ReferralProgram.php`
- `app/Models/ReferralCode.php`
- `app/Models/Referral.php`
- `app/Models/ReferralReward.php`
- `app/Models/CustomerReward.php`
- `app/Referral/ReferralRewardConfiguration.php`
- `app/Referral/ReferralService.php`
- `app/Referral/ReferralRewardService.php`
- `app/CustomerRewards/CustomerRewardService.php`
- `app/Policies/StorePolicy.php` (viewReferrals / manageReferrals only)
- `app/Policies/CustomerRewardPolicy.php`
- `app/Models/Store.php` (referral + customerRewards relations only)
- `database/migrations/2026_07_20_000020_create_referral_foundation.php`
- `database/factories/ReferralProgramFactory.php`
- `database/factories/ReferralCodeFactory.php`
- `database/factories/ReferralFactory.php`
- `database/factories/ReferralRewardFactory.php`
- `database/factories/CustomerRewardFactory.php`
- `app/Http/Controllers/StoreReferralController.php`
- `app/Http/Controllers/CustomerReferralController.php`
- `routes/web.php`
- `resources/js/Layouts/AuthenticatedLayout.tsx` (Referrals nav link only)
- `resources/js/Pages/Referrals/Settings.tsx`
- `resources/js/Pages/Referrals/History.tsx`
- `resources/js/Pages/Referrals/Rewards.tsx`
- `resources/js/Pages/Referrals/Apply.tsx`
- `resources/js/Pages/Referrals/MyRewards.tsx`
- `tests/Feature/Referral/ReferralFoundationTest.php`
- `tests/Feature/Entitlements/StoreEntitlementTest.php` (only if grant path needs a trusted-source assertion)
- `.project-brain/PROJECT_STATUS.md`
- `.project-brain/ACTIVE_TASK.md`
- `.project-brain/COMPLETED_TASKS.md`
- `.project-brain/TASK_BOARD.md`
- `.project-brain/CHANGELOG.md`
- `.project-brain/AGENT_HANDOFF.md`
- `.project-brain/AGENT_CAPSULE.md`
- `.project-brain/DECISIONS.md`

## Forbidden Changes

- Wallets, cashback, coupons, MLM, affiliate commissions, cash rewards, payment integrations
- Telegram-specific reward logic; repository-wide refactor; commit/push/tag; future task files (TASK-023+)
- Representing customer rewards as StoreEntitlement / StoreFeature rows

## Acceptance Criteria

- [x] One ReferralProgram per store; codes store-scoped; one code per customer
- [x] Referral history with pending/completed/rewarded/cancelled
- [x] Store-side rewards granted only via StoreEntitlementService
- [x] Customer-side rewards granted only via CustomerRewardService (CustomerReward model)
- [x] ReferralReward references StoreEntitlement XOR CustomerReward (no beneficiary-meta AuthZ)
- [x] One reward per side per successful referral; idempotent grants
- [x] Owner manage / admin view / customer apply once / platform full
- [x] Cross-customer and cross-store customer reward isolation
- [x] Tests + migrate:fresh + npm run build

## Completion Report

- **Status:** Completed (repaired)
- **Done:** Split store vs customer reward ownership; CustomerReward + CustomerRewardService; ReferralReward dual FK; referrer→StoreEntitlement, referred→CustomerReward; My Rewards page; AuthZ isolation; tests green
- **Tests run:** ReferralFoundationTest (7), StoreEntitlementTest (10), migrate:fresh, npm run build — all passed
- **Deviations:** Referrer side is always store entitlement; referred side is always CustomerReward (audience by side, not by config flag)
- **Follow-ups:** TASK-023 (not created)
- **Completed at:** 2026-07-20
- **Repaired at:** 2026-07-20
