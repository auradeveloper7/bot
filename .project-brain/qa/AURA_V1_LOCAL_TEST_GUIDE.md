# Aura V1 — Local Acceptance Test Guide

**Local-only.** Do not use these credentials, tokens, or URLs in production.

## Prerequisites

- PHP 8.3+ at `C:\php83\php.exe`
- Node.js/npm for Vite assets
- Existing `.env` with `APP_ENV=local`, `APP_DEBUG=true`, local SQLite (or your existing local DB)
- No real Telegram bot tokens or payment gateway secrets

## Environment setup

```powershell
cd c:\xampp\htdocs\bot
```

Verify `.env` exists (gitignored) and contains at minimum:

```env
APP_ENV=local
APP_DEBUG=true
DB_CONNECTION=sqlite
```

Generate `APP_KEY` only if missing:

```powershell
C:\php83\php.exe artisan key:generate
```

## Database and QA seed

Apply migrations and load the deterministic QA dataset:

```powershell
C:\php83\php.exe artisan migrate
C:\php83\php.exe artisan db:seed --class=LocalQaSeeder
```

For a clean slate (drops all local data):

```powershell
C:\php83\php.exe artisan migrate:fresh --seeder=LocalQaSeeder
```

## Automated checks

```powershell
C:\php83\php.exe artisan test
npm run build
```

## Start local servers (instructions only)

Open **two** terminals in the project root:

**Terminal 1 — Laravel (port 8005):**

```powershell
C:\php83\php.exe artisan serve --port=8005
```

**Terminal 2 — Vite dev server:**

```powershell
npm run dev
```

Base URL for this guide: **http://127.0.0.1:8005**

---

## QA accounts (password for all: `qa-local-only`)

| Role | Email | Notes |
|------|-------|-------|
| Platform admin | `qa-platform@local.test` | Platform console |
| Store owner | `qa-owner@local.test` | Owns QA Demo Store |
| Store admin | `qa-store-admin@local.test` | Admin on QA Demo Store |
| Customer | `qa-customer@local.test` | Web shop + `telegram_user_id=99001` |

**Store slug:** `qa-demo-store`  
**Fake bot token (local only, not valid with Telegram API):** `777000777:AAHlocalQaFakeTok_demo`  
**Bot username (display):** `@qa_demo_bot`

---

## Key local URLs

| Purpose | URL |
|---------|-----|
| Landing | http://127.0.0.1:8005/ |
| Login | http://127.0.0.1:8005/login |
| Dashboard | http://127.0.0.1:8005/dashboard |
| Platform admin | http://127.0.0.1:8005/platform |
| Store settings | http://127.0.0.1:8005/store/settings |
| Store products | http://127.0.0.1:8005/store/products |
| Store billing / trial | http://127.0.0.1:8005/store/billing/trial |
| Store shipping | http://127.0.0.1:8005/store/shipping |
| Store referrals | http://127.0.0.1:8005/store/referrals |
| Customer web cart | http://127.0.0.1:8005/shop/qa-demo-store/cart |
| Customer checkout | http://127.0.0.1:8005/shop/qa-demo-store/checkout |
| Mini App boot | http://127.0.0.1:8005/m/qa-demo-store/ |
| Mini App catalog (after session) | http://127.0.0.1:8005/m/qa-demo-store/catalog |
| Health check | http://127.0.0.1:8005/health |

**Seeded products**

- Physical: `qa-physical-mug` — QA Physical Mug (150,000 IRR)
- Digital: `qa-digital-guide` — QA Digital Guide (99,000 IRR) with private sample PDF

**Seeded plan:** `qa-starter` (7-day trial, includes `digital_delivery`)

---

## Manual test order

### 1. Health and landing

1. Open http://127.0.0.1:8005/health  
   **Expected:** JSON/status OK.
2. Open http://127.0.0.1:8005/  
   **Expected:** Welcome page with login/register links.

### 2. Platform admin

1. Log in as `qa-platform@local.test`.  
2. Open http://127.0.0.1:8005/platform  
   **Expected:** Platform overview loads.
3. Open **Stores** → find **QA Demo Store** (`qa-demo-store`).  
   **Expected:** Active store, connected bot status, owner linked.
4. Open **Plans** → **QA Starter** (`qa-starter`).  
   **Expected:** Published plan with 7-day trial.
5. Open **Rules** → confirm `subscription.plans_enabled`, `trial.duration_days`, `trial.capability_pack` bindings.  
   **Expected:** Platform rules visible; QA Starter in plans list.

### 2A. Language and direction checks

1. Open **Login** and confirm the default UI language is Persian.  
   **Expected:** Persian labels render first and the page is RTL.
2. Use the language switcher to change to English.  
   **Expected:** Labels update without breaking forms; layout direction becomes LTR.
3. Refresh the page.  
   **Expected:** The selected language is preserved from `localStorage`.
4. Repeat the check on **Platform**, **Store Owner** pages, and **Mini App** pages.  
   **Expected:** The saved language and direction are applied consistently across navigation, tables, forms, and status messages.
5. On pages with IRR amounts, verify formatting in both languages.  
   **Expected:** Persian shows `500,000 ریال`; English shows `IRR 500,000`.

### 3. Store owner — catalog and features

1. Log in as `qa-owner@local.test`.  
2. Open http://127.0.0.1:8005/store/products  
   **Expected:** QA Physical Mug and QA Digital Guide listed as published; primary thumbnail or placeholder shown.
3. Create a product with a Persian name (e.g. `چای سبز`) without typing a slug.  
   **Expected:** Slug auto-fills with a Latin slug (e.g. `chay-sbz`); editing the slug locks auto-update.
4. Open any product → **Manage images** → upload 2 JPEG/PNG/WebP files under 5 MB.  
   **Expected:** Thumbnails appear; first image is primary; reorder / set primary / delete work.
5. Open digital product → **Files**  
   **Expected:** `qa-sample-guide.pdf` attached (private storage). Gallery images remain separate from digital files.
6. Open http://127.0.0.1:8005/store/features/active  
   **Expected:** Digital Delivery active; free features visible in catalog.
7. Open http://127.0.0.1:8005/store/templates/current  
   **Expected:** Aura Classic template assigned.
8. In Mini App catalog/product pages, confirm primary image / gallery and placeholder when empty.  
   **Expected:** Safe public URLs only; no filesystem paths.

### 4. Store admin — operational access

1. Log in as `qa-store-admin@local.test`.  
2. Open http://127.0.0.1:8005/store/orders  
   **Expected:** Store admin can access store panel (may be empty initially).
3. Open http://127.0.0.1:8005/store/shipping  
   **Expected:** Free shipping profile active.

### 5. Customer — web shop checkout

1. Log in as `qa-customer@local.test`.  
2. Open http://127.0.0.1:8005/shop/qa-demo-store/cart — add QA Physical Mug.  
   **Expected:** Cart updates.
3. Open checkout and place order.  
   **Expected:** Order created; redirect to payment flow (card-to-card / manual evidence).
4. Submit payment evidence if prompted.  
   **Expected:** Payment record pending owner approval.

### 6. Owner — approve payment and fulfill

1. Log in as `qa-owner@local.test`.  
2. Open **Orders** → select customer order → **Payment**.  
   **Expected:** Pending payment visible.
3. Approve payment (platform admin can also approve via `/platform/payments`).  
   **Expected:** Order moves to paid/fulfillment state per V1 rules.

### 7. Digital delivery (web customer)

1. As owner, ensure digital order is paid (buy QA Digital Guide as customer if needed).  
2. As customer, verify download access via order detail / downloads path.  
   **Expected:** Authenticated customer can download private file; direct URL without auth fails.

### 8. Billing and trial

1. Log in as `qa-owner@local.test`.  
2. Open http://127.0.0.1:8005/store/billing/trial  
   **Expected:** Trial eligible; **Start trial** available (no active subscription blocking).
3. Start trial.  
   **Expected:** Active trial; `order_notes` capability from trial pack.
4. Open http://127.0.0.1:8005/store/billing/plans  
   **Expected:** QA Starter plan selectable.

### 9. Referrals

1. As owner, open http://127.0.0.1:8005/store/referrals  
   **Expected:** Program enabled with QA reward configuration.
2. As customer, open http://127.0.0.1:8005/shop/qa-demo-store/referral  
   **Expected:** Referral UI loads for active program.

### 10. Notifications

1. Complete a payment or order action that triggers notifications.  
2. As customer (web) or owner, open `/notifications` or Mini App notifications after session.  
   **Expected:** Store-scoped notifications; mark-read works.

### 11. Mini App boot (browser-only, no Telegram client)

1. Open http://127.0.0.1:8005/m/qa-demo-store/  
   **Expected:** Boot page loads (active store + connected bot record).
2. Without Telegram `init_data`, catalog/checkout remain gated.  
   **Expected:** Redirect or session error — confirms Telegram session requirement.

---

## Tests that still require HTTPS + real Telegram

These cannot be fully validated on plain `http://127.0.0.1:8005` alone:

| Area | Why HTTPS/Telegram is needed |
|------|------------------------------|
| Real Telegram Mini App inside Telegram client | Telegram WebApp requires HTTPS URL registered in BotFather |
| Live `init_data` validation from Telegram | Must come from Telegram app with real bot |
| Bot webhook / live bot commands | Telegram sends updates only to HTTPS webhook |
| BotFather Mini App URL setup | Production/staging HTTPS domain required |
| End-to-end payment inside Telegram WebApp | Customer flow with real `init_data` + optional tunnel |
| Push-style Telegram notifications to real chat | Requires valid bot token and user chat |

**Local workaround for Mini App session testing:** use a temporary HTTPS tunnel (e.g. ngrok, Cloudflare Tunnel) pointing to port 8005, register that URL in BotFather for the **test bot only**, open the Mini App from Telegram. Automated tests already cover signed `init_data` using the fake token in PHPUnit.

**Signing test `init_data` locally (PHPUnit pattern):** use bot token `777000777:AAHlocalQaFakeTok_demo` and user id `99001` — see `tests/Feature/Storefront/MiniAppStorefrontTest.php` (`signedInitData` helper).

---

## Security reminders

- `.env` is gitignored — never commit it.
- QA password `qa-local-only` is for local development only.
- Fake bot token must not be registered as a production bot.
- Seeded digital files live in private storage; do not commit uploaded QA files if your workflow excludes them.

---

## Quick reset

```powershell
C:\php83\php.exe artisan migrate:fresh --seeder=LocalQaSeeder
```
