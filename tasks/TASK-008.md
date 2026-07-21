# TASK-008 — Telegram Mini App Foundation

## Goal

Implement Telegram Mini App initialization and WebApp `initData` validation foundation: trusted Mini App service layer and store-scoped session records. Reuse Store + TelegramBot. No public UI, webhook, products, or commerce.

## Allowed Files

- `tasks/TASK-008.md`
- `app/Telegram/MiniApp/**`
- `app/Models/TelegramMiniAppSession.php`
- `app/Models/Store.php` (relationship only)
- `database/migrations/*telegram_mini_app*`
- `database/factories/TelegramMiniAppSessionFactory.php`
- `tests/Feature/Telegram/TelegramMiniAppSessionTest.php`
- `.project-brain/PROJECT_STATUS.md`
- `.project-brain/ACTIVE_TASK.md`
- `.project-brain/COMPLETED_TASKS.md`
- `.project-brain/TASK_BOARD.md`
- `.project-brain/CHANGELOG.md`
- `.project-brain/AGENT_HANDOFF.md`
- `.project-brain/DECISIONS.md`

## Forbidden Changes

- Public Mini App / storefront controllers, routes, or UI
- Webhook / polling
- Products, orders, payments, subscriptions, templates, marketplace
- New Composer packages
- Unrelated refactors; full-repo scan; commit / push / tag; future task files

## Acceptance Criteria

- [x] HMAC WebApp `initData` validation against the store’s connected bot token
- [x] Reject invalid / expired / tampered initData; never persist bot token on sessions
- [x] Trusted `TelegramMiniAppSessionService` opens store-scoped sessions
- [x] Require connected bot + Active store; session keyed by store + telegram user
- [x] Focused feature tests pass; brain status updated
- [x] No public routes/UI/webhook

## Completion Report

- **Status:** Completed
- **Done:** `TelegramWebAppDataValidator` (HMAC fail-closed); `TelegramMiniAppSessionService` open/touch/findActive; `telegram_mini_app_sessions` unique per store+telegram user; Store relationship; D-028…D-030.
- **Tests run:** TelegramMiniAppSessionTest 9 passed; TelegramBotConnectionTest 10 + StoreTenancyTest 14 passed
- **Deviations:** none (public Mini App UI / User↔Telegram link deferred by design)
- **Follow-ups:** Public Mini App routes/UI later; optional User identity link later; webhook later
- **Completed at:** 2026-07-20
