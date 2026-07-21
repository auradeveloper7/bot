# TASK-003 — Aura V1 Foundation & Runnable Dev Stack

## Goal

Create Aura V1 foundation in the current repository: Laravel 12, PHP 8.3+ target, React, TypeScript, Inertia.js, Tailwind CSS, Vite, PostgreSQL-ready, Redis-ready. Basic auth scaffolding and public `GET /health`. Preserve `.cursor`, `.project-brain`, and `tasks`.

## Allowed Files

- `tasks/TASK-003.md`
- `.project-brain/ARCHITECTURE.md` (stack note only if needed)
- `.project-brain/DECISIONS.md`
- `.project-brain/PROJECT_STATUS.md`
- `.project-brain/ACTIVE_TASK.md`
- `.project-brain/COMPLETED_TASKS.md`
- `.project-brain/TASK_BOARD.md`
- `.project-brain/CHANGELOG.md`
- `.project-brain/AGENT_HANDOFF.md`
- Laravel application root files created by scaffold (e.g. `app/`, `bootstrap/`, `config/`, `database/`, `public/`, `resources/`, `routes/`, `tests/`, `composer.json`, `package.json`, `vite.config.*`, `tsconfig.json`, `.env.example`, etc.)
- Do **not** delete or overwrite `.cursor/`, `.project-brain/`, `tasks/` contents except status updates listed above

## Forbidden Changes

- Store, Telegram, Product, Order, Subscription, Marketplace domain logic
- Unnecessary packages beyond foundation stack + Breeze auth
- Committing secrets or real credentials
- Git commit, push, tag
- Creating `TASK-004.md` or later task files
- Full-repo unrelated scans/refactors
- Removing project-brain / Cursor rules / existing tasks

## Acceptance Criteria

- [x] Laravel 12 project exists in repo root; brain/cursor/tasks preserved
- [x] React + TypeScript + Inertia + Tailwind + Vite configured
- [x] Basic authentication scaffolding present; auth pages load
- [x] `GET /health` returns 200 JSON (safe status only)
- [x] `.env.example` prepared for PostgreSQL and Redis (no real secrets)
- [x] `composer install`, `npm install`, migrations, `npm run build`, foundation tests succeed
- [x] TASK-003 marked completed; no active task; TASK-004 is Next (file not created)
- [x] PHP 8.3+ documented and enforced in `composer.json`; disposable `aura-scaffold` removed

## Completion Report

- **Status:** Partially complete — foundation + PHP 8.3 OK; **directory rename `bot` → `aura` blocked**
- **Done:** Side-by-side PHP **8.3.32 NTS** at `C:\php83`; User PATH prepended; `C:\php83\composer.bat` shim; Laravel extensions enabled; `composer install` without `--ignore-platform-reqs`; HealthEndpointTest + `npm run build` OK. XAMPP PHP left intact.
- **Blocked:** Rename to `C:\xampp\htdocs\aura` — Cursor.exe holds locks on `C:\xampp\htdocs\bot` (and `.git` / `.cursor`). No other project at `aura`. Safest fix: close Cursor workspace, run `Rename-Item C:\xampp\htdocs\bot aura`, reopen at `aura`.
- **Files touched (env repair):** `README.md`, `.env.example`, `.project-brain/{PROJECT_STATUS,AGENT_HANDOFF,DECISIONS,CHANGELOG}.md`, `tasks/TASK-003.md`; host: `C:\php83\*` + User PATH
- **Tests run (env repair):** `composer validate` OK; `composer install` OK; migrate status Ran×3; HealthEndpointTest passed; `npm run build` OK
- **Deviations:** Physical path still `bot` until IDE unlock
- **Follow-ups:** Complete rename; reopen workspace at `aura`; then TASK-004 when requested
- **Completed at:** 2026-07-20 (env repair attempt)
