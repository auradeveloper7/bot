# TASK-004 — Design Aura V1 Business Rules Architecture

## Goal

Design configurable V1 Business Rules Architecture only: rule groups, limits, module relationships, Platform Admin configuration surface, and Never Pay Twice reuse of existing modules. No application code.

## Allowed Files

- `tasks/TASK-004.md`
- `.project-brain/ARCHITECTURE.md`
- `.project-brain/DECISIONS.md`
- `.project-brain/PROJECT_STATUS.md`
- `.project-brain/ACTIVE_TASK.md`
- `.project-brain/COMPLETED_TASKS.md`
- `.project-brain/TASK_BOARD.md`
- `.project-brain/CHANGELOG.md`
- `.project-brain/AGENT_HANDOFF.md`

## Forbidden Changes

- Application code, UI, migrations, packages
- Store / Telegram / Product / Order / Payment / Marketplace implementation
- Creating `TASK-005.md` or later task files
- Full-repository scan or refactor
- Git commit, push, or tag
- Expanding beyond V1 scope

## Acceptance Criteria

- [x] Business Rules Architecture documented under M16 (ARCHITECTURE §2A)
- [x] Reusable rule groups cover all required business domains
- [x] Module / Never Pay Twice dependency map defined
- [x] Platform Admin configuration responsibilities defined
- [x] Decisions recorded; TASK-004 completed; Next = TASK-005 (Identity); no TASK-005 file created
- [x] No application code, UI, migrations, or packages

## Completion Report

- **Status:** Completed
- **Done:** Defined V1 rule model, hard constraints, 15 configurable rule groups (subscription through business_policies), Never Pay Twice reuse map, M16 evaluation order, Platform Admin config surface, and roadmap adjustment (Identity → TASK-005; M16 implementation → TASK-009).
- **Files touched:** `tasks/TASK-004.md`, `.project-brain/ARCHITECTURE.md`, `.project-brain/DECISIONS.md`, `.project-brain/PROJECT_STATUS.md`, `.project-brain/ACTIVE_TASK.md`, `.project-brain/COMPLETED_TASKS.md`, `.project-brain/TASK_BOARD.md`, `.project-brain/CHANGELOG.md`, `.project-brain/AGENT_HANDOFF.md`
- **Tests run:** none (design-only)
- **Deviations:** none
- **Follow-ups:** Implement engine in TASK-009 using §2A; seed numeric defaults then; activate TASK-005 (Identity) when ready
- **Completed at:** 2026-07-20
