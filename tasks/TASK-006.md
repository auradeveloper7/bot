# TASK-006 — Aura V1 Store & Tenant-Isolation Foundation

## Goal

Implement Store model, one-owner / one-store-per-owner enforcement, store_admin memberships, status/slug, current-store resolution, policies, trusted provisioning service, and tenant-isolation tests. No Telegram tokens, products, UI, or packages.

## Allowed Files

- `tasks/TASK-006.md`
- `app/Enums/StoreStatus.php`
- `app/Enums/StoreMembershipStatus.php`
- `app/Models/Store.php`
- `app/Models/StoreMembership.php`
- `app/Models/User.php` (relations only)
- `app/Policies/StorePolicy.php`
- `app/Tenancy/**`
- `app/Providers/AppServiceProvider.php` (policy registration if needed)
- `database/migrations/*stores*`
- `database/migrations/*store_memberships*`
- `database/factories/StoreFactory.php`
- `database/factories/StoreMembershipFactory.php`
- `tests/Feature/Tenancy/**`
- `.project-brain/PROJECT_STATUS.md`
- `.project-brain/ACTIVE_TASK.md`
- `.project-brain/COMPLETED_TASKS.md`
- `.project-brain/TASK_BOARD.md`
- `.project-brain/CHANGELOG.md`
- `.project-brain/AGENT_HANDOFF.md`
- `.project-brain/DECISIONS.md`

## Forbidden Changes

- Telegram token storage; Product/Order/Subscription/Payment/Template/Marketplace
- Store-management UI; tenancy/permission packages; global scopes hiding Platform Admin data
- Unrelated Identity refactor; full-repo scan; commit/push/tag; future task files

## Acceptance Criteria

- [x] Store + memberships with DB constraints
- [x] One store per store_owner (constraint + SellerStoreConstraint)
- [x] Policies + current-store resolution + provisioning service
- [x] Tenancy + IdentityFoundation tests pass
- [x] TASK-006 completed; Next = TASK-007; no TASK-007 file

## Completion Report

- **Status:** Completed
- **Done:** Stores with unique owner + slug; memberships for store_admin; statuses; `StoreProvisioningService` (atomic create + assign/revoke admin); `CurrentStoreResolver`; `StorePolicy` (platform admin via `before`, no global scope); tenant-isolation tests.
- **Files touched:** see completion report output
- **Tests run:** StoreTenancyTest 14 passed; IdentityFoundationTest 7 passed; migrate:fresh OK
- **Deviations:** Bot token storage deferred (explicitly out of this task scope)
- **Follow-ups:** TASK-007 (Telegram) for bot token binding; wire HTTP routes later without public create
- **Completed at:** 2026-07-20
