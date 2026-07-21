# TASK-007 — Secure Telegram Bot Connection Foundation

## Goal

Implement one encrypted Telegram bot connection per store, getMe validation via Laravel HTTP client, trusted connect/revalidate/disconnect service, platform-wide unique bot identity, and focused Http::fake tests. No public routes/UI/webhook/Mini App.

## Allowed Files

- `tasks/TASK-007.md`
- `app/Enums/TelegramBotConnectionStatus.php`
- `app/Models/TelegramBot.php`
- `app/Models/Store.php` (relationship only)
- `app/Policies/StorePolicy.php` (bot abilities only)
- `app/Telegram/**`
- `database/migrations/*telegram*`
- `database/factories/TelegramBotFactory.php`
- `tests/Feature/Telegram/**`
- `.project-brain/PROJECT_STATUS.md`
- `.project-brain/ACTIVE_TASK.md`
- `.project-brain/COMPLETED_TASKS.md`
- `.project-brain/TASK_BOARD.md`
- `.project-brain/CHANGELOG.md`
- `.project-brain/AGENT_HANDOFF.md`
- `.project-brain/DECISIONS.md`

## Forbidden Changes

- Public controllers/routes/UI; webhook/polling; Mini App; Product/Order/etc.
- Telegram packages; unrelated refactors; full-repo scan; commit/push/tag; future task files

## Acceptance Criteria

- [x] Encrypted token; never exposed in array/JSON
- [x] One bot per store; unique telegram_bot_id platform-wide
- [x] Trusted service + authorization; Http::fake tests pass with StoreTenancyTest
- [x] TASK-007 completed; Next = TASK-008; no TASK-008 file

## Completion Report

- **Status:** Completed
- **Done:** TelegramBot + encrypted token, getMe client, connection service (connect/revalidate/disconnect), StorePolicy manageBot/viewBotStatus, uniqueness constraints, Http::fake tests.
- **Tests run:** TelegramBotConnectionTest 10 passed; StoreTenancyTest 14 passed; migrate:fresh OK
- **Deviations:** none (webhook/Mini App deferred by design)
- **Follow-ups:** Public routes/UI later; webhook configuration later
- **Completed at:** 2026-07-20
