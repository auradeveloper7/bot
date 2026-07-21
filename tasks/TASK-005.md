# TASK-005 — Aura V1 Identity Foundation

## Goal

Implement V1 Identity domain only: roles (`platform_admin`, `store_owner`, `store_admin`, `customer`), reusable permission foundations, seller=one-store constraint boundary, compatible with Business Rules Architecture. Reuse Laravel Breeze auth.

## Allowed Files

- `tasks/TASK-005.md`
- `app/Enums/Role.php`
- `app/Enums/Permission.php`
- `app/Identity/**`
- `app/Models/User.php`
- `app/Providers/AppServiceProvider.php`
- `app/Http/Controllers/Auth/RegisteredUserController.php`
- `app/Http/Middleware/EnsureUserHasRole.php`
- `bootstrap/app.php` (middleware alias only)
- `database/migrations/*_add_role_to_users_table.php`
- `database/factories/UserFactory.php`
- `tests/Feature/Identity/**`
- `.project-brain/PROJECT_STATUS.md`
- `.project-brain/ACTIVE_TASK.md`
- `.project-brain/COMPLETED_TASKS.md`
- `.project-brain/TASK_BOARD.md`
- `.project-brain/CHANGELOG.md`
- `.project-brain/AGENT_HANDOFF.md`
- `.project-brain/DECISIONS.md`

## Forbidden Changes

- Store, Telegram, Product, Order, Subscription, Marketplace implementation
- UI redesign
- Future-version features / overengineering
- Repository-wide refactor
- Git commit, push, tag
- Creating TASK-006+ files

## Acceptance Criteria

- [x] Roles and permissions foundation implemented
- [x] Migration adds role; seller one-store constraint exposed for Tenancy
- [x] Registration defaults to `customer`
- [x] Identity tests pass; Auth tests green
- [x] TASK-005 completed; Next = TASK-006; no TASK-006 file created

## Completion Report

- **Status:** Completed
- **Done:** V1 roles + permissions map, Gates, `role` middleware, `users.role` migration, registration defaults to `customer`, `SellerStoreConstraint` (max 1 shop) for Tenancy handoff.
- **Files touched:** see report below
- **Tests run:** IdentityFoundationTest 7 passed; Auth 18 passed; HealthEndpointTest passed
- **Deviations:** none; frontend untouched (npm build not required)
- **Follow-ups:** Tenancy (TASK-006) must call `SellerStoreConstraint::canCreateShop` when creating shops; bind `store_admin`/`store_owner` to shop_id
- **Completed at:** 2026-07-20
