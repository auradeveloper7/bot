# Phase 9 — Telegram Operational Notifications

Operational Telegram alerts for store owners and customers inside the existing store bot. Appearance/templates are unchanged; capabilities stay independent of templates.

## Architecture

```
Business event (checkout / status / payment / billing)
        │
        ├─► NotificationDispatcher  → database notifications (unchanged)
        │
        └─► TelegramOperationalEventPublisher (after commit, isolated)
                │
                ▼
        TelegramOperationalNotifier::enqueue
                │  resolve bot + chat link + preferences
                │  unique idempotency_key
                ▼
        telegram_notification_deliveries (pending|skipped)
                │
                ▼ (afterCommit job)
        SendTelegramOperationalNotification
                │  Cache lock + lockForUpdate
                │  pending|sending → sent | skipped | failed
                ▼
        TelegramBotApiClient::sendMessage (plain text)
```

| Layer | Responsibility |
|-------|----------------|
| **9.1 Schema** | `telegram_chat_links`, `telegram_notification_preferences`, `telegram_notification_deliveries` |
| **9.2 Owner link** | One-time `notify_{code}` deep link → upsert owner chat link |
| **9.3 Customer capture** | `/start` / `/start shop` → upsert customer chat link when `users.telegram_user_id` matches |
| **9.4 Delivery engine** | Notifier + Job (retry, lock, sanitize) |
| **9.5 Event wiring** | Publisher beside existing DB notifications |
| **9.6 Preferences** | Service + Owner Telegram Bot UI + Mini App Settings |
| **9.7 QA** | Release verification + this document |

## Tables

### `telegram_chat_links`
- Unique `(store_id, user_id)` and `(store_id, telegram_chat_id)`
- Optional `telegram_user_id`
- Tenant-scoped; cascade on store/user delete

### `telegram_notification_preferences`
- Unique `(store_id, user_id)`
- Booleans: `order_new`, `order_status`, `payment_outcome`, `billing_warning` (DB default `true`)
- Missing row ⇒ **all enabled** at read time

### `telegram_notification_deliveries`
- Unique `idempotency_key` (191)
- Statuses: `pending`, `sending`, `sent`, `skipped`, `failed`
- Indexes on `(store_id, status)`, `(store_id, user_id)`, `(store_id, event_type, reference_id)`

## Event types

| Event | Recipient | Typical trigger | Idempotency key |
|-------|-----------|-----------------|-----------------|
| `order_new` | Store owner | Successful `OrderService::checkout` | `tg:order_new:{store_id}:{order_id}:{owner_user_id}` |
| `order_status` | Order customer | Successful status change in `OrderService::transitionStatus` | `tg:order_status:{store_id}:{order_id}:{new_status}:{customer_user_id}` |
| `payment_outcome` | Order payer | Final success/fail of **store order** payment only | `tg:payment:{store_id}:{payment_id}:{final_status}:{customer_user_id}` |
| `billing_warning` | Store owner | Subscription suspended/cancelled/expired; trial cancelled/expired | `tg:subscription:…` / `tg:trial:…` |

Not wired to Telegram: marketing, referral, digital-download-only alerts, subscription **payment** as `payment_outcome`.

Messages are plain text (no HTML/Markdown parse mode). Tokens, chat IDs, and internal IDs are not placed in message bodies.

## Owner / Customer linking

### Owner
1. Owner connects the store bot (existing connection flow).
2. Owner creates a one-time notify link (`OwnerTelegramNotifyLinkService`, TTL 600s, Cache::pull).
3. Owner opens `https://t.me/{bot}?start=notify_{32hex}` in Telegram.
4. Webhook consumes the code once, verifies store + owner, upserts `telegram_chat_links`.

Invalid / expired / cross-tenant codes do not create links. Logs record reasons without writing the code or bot token.

### Customer
1. Customer user has `telegram_user_id` set (Mini App session identity).
2. Customer sends `/start` or `/start shop` to the **same store’s** bot.
3. Webhook upserts a store-scoped chat link when `from.id` matches.
4. Unknown user or missing `from` → no link; shop reply still sent when applicable.

## Queue / retry / idempotency

- Job: `SendTelegramOperationalNotification` (`$tries = 5`, backoff `[10, 30, 60, 120, 300]`), `$afterCommit = true`.
- Enqueue also uses `DB::afterCommit` when inside a transaction.
- Duplicate `idempotency_key` returns the existing delivery row (no second send).
- Claim uses Cache lock + `lockForUpdate`; terminal statuses (`sent`, `skipped`, `failed`) are no-ops.
- Errors stored/logged via `TelegramOperationalNotifier::sanitizeErrorStatic` (bot token patterns redacted).

## Preferences

- Service: `TelegramNotificationPreferenceService`
- Notifier reads **only** this service (`isEnabled`).
- Disabled event → delivery `skipped` / `preference_disabled` / **no HTTP**.
- Owner UI: `Owner/TelegramBot` (four switches).
- Customer UI: `MiniApp/Settings` (four switches), linked from Mini App Home.
- Updates are always for the authenticated user + current store (tenant isolation).

## Current limitations (hosting)

Until production hosting is finalized:

- **Real Telegram HTTP** is not required for CI; tests use `Http::fake`.
- **Production webhook URL / Tunnel / APP_URL** are out of Phase 9 scope and must not be changed here.
- End-to-end validation against live BotFather tokens should be done after hosting exposes a stable HTTPS webhook.

## How to run tests

```bash
# Phase 9 feature tests
php artisan test --filter=Telegram

# Full suite
php artisan test

# Frontend build (includes tsc)
npm run build

# Optional style check on Phase 9 PHP (Laravel Pint is available as a project dependency)
vendor/bin/pint --test app/Telegram app/Jobs/SendTelegramOperationalNotification.php
```

Use the project PHP binary when needed (e.g. `C:\php83\php.exe` on local Windows setups).

## Key application files

- Models: `TelegramChatLink`, `TelegramNotificationPreference`, `TelegramNotificationDelivery`
- `TelegramOperationalNotifier`, `SendTelegramOperationalNotification`
- `TelegramOperationalEventPublisher`, `TelegramOperationalMessageFormatter`
- `TelegramNotificationPreferenceService`
- `OwnerTelegramNotifyLinkService` + webhook paths in `TelegramBotWebhookService`
- Controllers: `OwnerTelegramBotController`, `MiniAppSettingsController`
