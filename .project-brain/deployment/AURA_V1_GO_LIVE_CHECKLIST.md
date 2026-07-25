# Aura V1 — Go-Live Checklist

Use this checklist in order. Prefer commands over memory.

**Release:** Aura V1.0 — `.project-brain/releases/AURA_V1_RELEASE.md`  
**Related:** `AURA_V1_PRODUCTION_CHECKLIST.md`, `AURA_V1_BACKUP_AND_RESTORE.md`, Phase A1 `aura:bootstrap-production`

---

## Quick path (first merchant)

- [ ] Server / DNS / TLS (`APP_URL` HTTPS)
- [ ] `.env` from `.env.production.example` (secrets filled; not in git)
- [ ] `composer install --no-dev --optimize-autoloader`
- [ ] `npm ci && npm run build`
- [ ] `php artisan aura:production-check` **PASS**
- [ ] `php artisan aura:backup`
- [ ] `php artisan aura:deploy`
- [ ] `php artisan aura:bootstrap-production …` (admin + plan + Aura card)
- [ ] Queue worker + scheduler running
- [ ] `GET /health` → `status=ok` (+ `GET /up`)
- [ ] Telegram bot connect (webhook + menu on HTTPS Mini App URL)
- [ ] Staging smoke: register → product → Mini App CTC → Owner approve → complete
- [ ] First merchant onboarding (Owner Dashboard checklist)

**Payment reminder:** V1.0 store checkout is **card-to-card only** (online gateway not available).

---

## 0. Pre-flight (staging or production host)

- [ ] `.env` created from `.env.production.example` (secrets filled; not in git)
- [ ] `php artisan aura:production-check` **PASS**
- [ ] `npm ci && npm run build` → `public/build/manifest.json` exists
- [ ] `php artisan aura:backup` succeeds (baseline snapshot)
- [ ] `php artisan aura:deploy` succeeds (`migrate --force` + caches)
- [ ] `php artisan aura:bootstrap-production …` completed (admin + plan + templates)
- [ ] Queue worker running
- [ ] Scheduler running (`schedule:work`)
- [ ] `GET /health` → `status=ok`, checks app/database/redis OK (or redis skipped only in non-redis envs)
- [ ] `GET /up` responds

---

## 1. Domain and SSL

- [ ] DNS points to production
- [ ] TLS certificate valid
- [ ] HTTP → HTTPS redirect
- [ ] `APP_URL` exact HTTPS origin
- [ ] HSTS present on HTTPS responses
- [ ] Session cookie `Secure` over HTTPS

---

## 2. Application smoke

- [ ] Owner register/login
- [ ] Store open + settings (logo/card)
- [ ] Product publish
- [ ] Telegram bot connect (webhook + menu sync with HTTPS)
- [ ] Mini App: `https://<domain>/m/<store-slug>/`
- [ ] Catalog → cart → checkout → order
- [ ] Card-to-card evidence + owner review
- [ ] Digital download (if entitled)
- [ ] Telegram/DB notification after order (queue verified)

---

## 3. Telegram

- [ ] BotFather Mini App URL = HTTPS storefront
- [ ] `connection_status=connected`
- [ ] Owner notify deep-link tested
- [ ] Real Telegram client session works

---

## 4. Payments (V1)

- [ ] Store + Aura card-to-card configured
- [ ] Online gateway **not** offered to customers (UnavailablePaymentGateway)
- [ ] No secrets in repo/logs

---

## 5. Operations

- [ ] Daily `aura:backup` observed (scheduler 02:15 or external cron)
- [ ] Backup files **not** under `public/`
- [ ] Log channel daily / rotation OK
- [ ] `failed_jobs` monitoring plan
- [ ] Disk monitoring on DB + storage volumes
- [ ] Rollback doc reviewed (`AURA_V1_BACKUP_AND_RESTORE.md` § Rollback)

---

## 6. Post-launch (first 24h)

- [ ] Watch 5xx / error logs
- [ ] Queue depth near zero
- [ ] First real order + notification confirmed
- [ ] Restore drill scheduled within 7 days

---

## Sign-off

| Role | Name | Date | Signature |
|------|------|------|-----------|
| Deploy lead | | | |
| Store owner rep | | | |

**Go-live status:** CONDITIONAL GO until mandatory boxes above are checked on the real host.
