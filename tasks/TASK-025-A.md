# TASK-025-A — V1 Security Baseline Audit & Repair

## Goal

Perform V1 security baseline audit and remediate release-blocking findings from the audit deferrals (rate limits, security headers, version disclosure, User role mass assignment).

## Allowed Files

- `tasks/TASK-025-A.md`
- `.project-brain/audits/TASK-025-A-SECURITY.md`
- `.project-brain/PROJECT_STATUS.md`
- `.project-brain/ACTIVE_TASK.md`
- `.project-brain/TASK_BOARD.md`
- `.project-brain/CHANGELOG.md`
- `.project-brain/AGENT_CAPSULE.md`
- `app/Providers/AppServiceProvider.php`
- `app/Http/Middleware/SecurityHeaders.php`
- `app/Models/User.php`
- `app/Http/Controllers/Auth/RegisteredUserController.php`
- `app/Storefront/TelegramCustomerIdentityService.php`
- `database/factories/UserFactory.php`
- `bootstrap/app.php`
- `routes/auth.php`
- `routes/web.php`
- `resources/js/Pages/Welcome.tsx`
- `tests/Feature/Security/SecurityBaselineRepairTest.php`

## Forbidden Changes

- Broad mass-assignment audit; unrelated auth refactor; dependency updates; new features
- Commit/push/tag; marking parent TASK-025 complete; starting TASK-025-B

## Acceptance Criteria

- [x] Named rate limits on registration, password reset, web checkout/pay, Mini App evidence
- [x] Global security headers middleware (CSP, HSTS production+HTTPS, Permissions-Policy)
- [x] Welcome response omits Laravel/PHP versions
- [x] `role` removed from `User::$fillable`; trusted paths assign explicitly
- [x] Focused repair tests + related regression suites green
- [x] Audit artifact and brain files updated
- [x] Release recommendation PASS

## Completion Report

- **Status:** Completed (repaired)
- **Release recommendation:** PASS
- **Audit artifact:** `.project-brain/audits/TASK-025-A-SECURITY.md`
- **Tests run:** SecurityBaselineRepairTest (10 passed), HealthEndpointTest (1 passed), auth/payment/cart/miniapp/identity (53 passed), npm run build (success)
- **Next:** TASK-025-B (remaining non-blocking deferrals)
- **Completed at:** 2026-07-21
