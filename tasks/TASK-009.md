# TASK-009 — Business Rules Engine Foundation

## Goal

Implement Aura V1 M16 Business Rules evaluation engine: rule groups/definitions/bindings, resolution order per ARCHITECTURE §2A, reusable limit/policy services, trusted service layer only. Never Pay Twice.

## Allowed Files

- `tasks/TASK-009.md`
- `app/Rules/**`
- `app/Models/RuleGroup.php`
- `app/Models/RuleDefinition.php`
- `app/Models/RuleBinding.php`
- `app/Enums/Rule*.php`
- `database/migrations/*rule*`
- `database/seeders/RuleCatalogSeeder.php`
- `database/factories/Rule*.php`
- `tests/Feature/Rules/**`
- `.project-brain/PROJECT_STATUS.md`
- `.project-brain/ACTIVE_TASK.md`
- `.project-brain/COMPLETED_TASKS.md`
- `.project-brain/TASK_BOARD.md`
- `.project-brain/CHANGELOG.md`
- `.project-brain/AGENT_HANDOFF.md`
- `.project-brain/DECISIONS.md`

## Forbidden Changes

- Store UI, Products, Orders, Payments/Subscription/Marketplace/Templates implementation
- Telegram changes; new Composer packages; full-repo scan/refactor
- Commit / push / tag; future task files

## Acceptance Criteria

- [x] Generic reusable evaluator with §2A resolution order
- [x] All V1 rule groups seeded as definitions + platform defaults
- [x] Hard constraints fail-closed and non-overridable
- [x] Usage via provider only (Never Pay Twice)
- [x] Trusted binding service; no public UI
- [x] Business Rules tests pass; brain updated; Next = TASK-010

## Completion Report

- **Status:** Completed
- **Done:** M16 engine + catalog (16 groups), resolution order, limit/policy services, binding service, migrations, seeder, D-031…D-033
- **Tests run:** BusinessRuleEngineTest 13 passed; migrate OK
- **Deviations:** none (owner-module usage readers deferred; Null/Array providers for wiring)
- **Follow-ups:** Wire real usage providers when M04/M07/etc. exist; Admin UI bindings later
- **Completed at:** 2026-07-20
