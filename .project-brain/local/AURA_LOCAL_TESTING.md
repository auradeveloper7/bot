# Aura V1 — Local Testing Guide

**Local / QA only.** Do not use these credentials, tokens, or card numbers in production.

Related: `.env.local.example`, `php artisan aura:setup-local`, `database/seeders/LocalQaSeeder.php`

---

## 1. Initial install

### Prerequisites

| Tool | Notes |
|------|--------|
| PHP 8.3+ | Windows tip: `C:\php83\php.exe` |
| Composer | `composer install` |
| Node.js + npm | for Vite |
| Database | SQLite file **or** local PostgreSQL |
| Redis | **Optional** when using `.env.local.example` (database/file drivers) |

### First-time setup

```powershell
cd c:\xampp\htdocs\bot
copy .env.local.example .env
C:\php83\php.exe artisan aura:setup-local
npm ci
npm run build
```

`aura:setup-local` will:

- refuse `production`
- require `APP_ENV=local` + `APP_DEBUG=true` (or `--force`)
- generate `APP_KEY` if missing
- create SQLite file if needed
- run pending `migrate` (never `migrate:fresh`)
- run idempotent `LocalQaSeeder`
- `storage:link` if missing
- `optimize:clear`
- print QA accounts and URLs

---

## 2. Daily run

Open **separate terminals** from the project root:

```powershell
# Terminal A — Laravel
C:\php83\php.exe artisan serve --port=8005

# Terminal B — Vite
npm run dev

# Terminal C — queue (database driver)
C:\php83\php.exe artisan queue:work

# Terminal D — scheduler (optional)
C:\php83\php.exe artisan schedule:work
```

Base URL: **http://127.0.0.1:8005**

If you use Docker Redis/Postgres instead, start those services first and point `.env` at them.

---

## 3. Local URLs

| Surface | URL |
|---------|-----|
| Login | http://127.0.0.1:8005/login |
| Owner dashboard | http://127.0.0.1:8005/owner |
| Platform overview | http://127.0.0.1:8005/platform |
| Mini App boot | http://127.0.0.1:8005/m/qa-demo-store/ |
| **Mini App local preview (no Telegram)** | http://127.0.0.1:8005/m/qa-demo-store/local-preview |
| Preview catalog | …/local-preview?page=catalog |
| Preview product | …/local-preview?page=product&product=leather-wallet |
| Preview cart | …/local-preview?page=cart |
| Health | http://127.0.0.1:8005/health |

`local-preview` is available only when `APP_ENV=local` **and** `APP_DEBUG=true`, and only for slug `qa-demo-store`.

---

## 4. QA accounts

**Password for all:** `qa-local-only`

| Role | Email |
|------|-------|
| Platform Admin | `qa-platform@local.test` |
| Store Owner | `qa-owner@local.test` |
| Store Admin | `qa-store-admin@local.test` |
| Customer | `qa-customer@local.test` |
| Customer 2 | `qa-customer-2@local.test` |

Fake Telegram bot token (local only): `777000777:AAHlocalQaFakeTok_demo`  
Store card (fake): `6037991122334455` / QA Demo Store  
Aura platform card (fake): `6219861020304050`

Production bootstrap **rejects** `.test` emails and weak QA passwords when production guards are on.

---

## 5. Data created by Local QA

- Platform admin + owner + store admin + 2 customers
- Active store `qa-demo-store` with support contact + CTC destination
- Simulated Telegram bot (`connected` + webhook/menu timestamps — **no real API**)
- Active trial (when eligible)
- Template `aura-classic`
- 6+ categories, 6 published catalog products + draft + hidden
- Sample orders tagged `[QA:…]`: pending, awaiting_review, paid, completed, rejected
- Matching sample payments / receipts on private disk
- Online gateway rule disabled for this QA bind

---

## 6. Mini App without real Telegram

1. Ensure setup-local completed.
2. Open `/m/qa-demo-store/local-preview`.
3. App signs fake WebApp `init_data` with the QA bot token and opens a real Mini App session.
4. Shop as the QA Telegram customer (`telegram_user_id=99001`).
5. Complete cart → checkout → **card-to-card** → upload any small jpg/pdf as receipt.
6. Log in as Owner and approve the payment.

Do **not** expect live BotFather webhooks on localhost without a tunnel.

---

## 7. Manual test checklist

- [ ] Login Platform Admin → `/platform` loads
- [ ] Login Owner → dashboard + setup checklist visible
- [ ] Edit store settings / card destination
- [ ] Create category + product (or edit seeded ones)
- [ ] Open Mini App via `local-preview`
- [ ] Add product to cart → checkout (mobile `09xxxxxxxxx`)
- [ ] Pay with card-to-card → upload receipt
- [ ] Owner Payments → approve
- [ ] Owner Orders → processing → completed

### Owner scenario

Login `qa-owner@local.test` → Products / Orders / Payments / Telegram bot / Billing trial.

### Customer scenario

`local-preview` → catalog → cart → checkout → CTC evidence.

### Platform scenario

Login `qa-platform@local.test` → stores, plans, rules, platform card settings.

---

## 8. Safe QA reset (no migrate:fresh)

Re-seed without wiping the whole DB:

```powershell
C:\php83\php.exe artisan aura:setup-local
# or:
C:\php83\php.exe artisan db:seed --class=LocalQaSeeder
```

Idempotent: does not duplicate QA users/store/sample `[QA:…]` orders.

To rebuild sample commerce only after deleting those rows:

```sql
-- example idea only; run carefully on local DB
DELETE FROM orders WHERE notes LIKE '[QA:%';
```

Then re-run `aura:setup-local`.

**Forbidden for this workflow:** `migrate:fresh`, `migrate:refresh`, DB wipe on shared/production data.

---

## 9. Common issues

| Symptom | Fix |
|---------|-----|
| `local-preview` 404 | Need `APP_ENV=local` + `APP_DEBUG=true` + slug `qa-demo-store` |
| `APP_KEY` empty | `php artisan key:generate` or re-run setup-local |
| Vite assets missing | `npm run build` or `npm run dev` |
| Queue jobs stuck | `php artisan queue:work` |
| Online gateway shown in tests only | Local/prod uses `UnavailablePaymentGateway`; V1 path is CTC |
| Redis connection errors | Use `.env.local.example` database drivers |
| setup-local refused | Not production; set local+debug or `--force` |

---

## 10. Stop services

- Stop `artisan serve` / `npm run dev` / `queue:work` / `schedule:work` with Ctrl+C
- No Docker teardown required for SQLite file mode

---

## 11. What still needs a real server

- Real Telegram BotFather token + HTTPS webhook
- TLS / public DNS
- Production Redis/Postgres topology
- Real card transfers
- `aura:production-check` / `aura:deploy` / live backups
