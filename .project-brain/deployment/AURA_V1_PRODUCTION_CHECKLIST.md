# Aura V1 — Production Checklist

**Version:** V1 (feature-frozen)  
**Updated:** 2026-07-25 (Phase A2)  
**Prerequisites:** TASK-025-A through TASK-025-J all PASS; Phase A1 bootstrap available

---

## 1. Production environment

| Requirement | Specification |
|-------------|---------------|
| PHP | **8.3+** (`composer.json`: `^8.3`) |
| Database | **PostgreSQL** 14+ (16 recommended) |
| Cache / session / queue | **Redis** 7+ with AOF persistence recommended |
| Web server | Nginx or Apache terminating TLS, proxying to PHP-FPM |
| SSL/TLS | **Required**; Telegram Mini App + webhooks need HTTPS |
| `APP_KEY` | Generate once: `php artisan key:generate` |
| Template | Copy `.env.production.example` → `.env` on server |

### Required production `.env` values

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<your-domain>
APP_KEY=<base64-key>
DB_CONNECTION=pgsql
DB_*=<postgres credentials>
REDIS_HOST=<redis host>
SESSION_DRIVER=redis
CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_ENCRYPT=true
LOG_LEVEL=warning
```

Validate before go-live:

```bash
php artisan aura:production-check
# local/CI dry-run against non-production env:
php artisan aura:production-check --dry-run --allow-non-production
```

---

## 2. Docker (production)

Files: `docker-compose.prod.yml`, `docker/Dockerfile`, `docker/nginx/default.conf`

| Service | Role |
|---------|------|
| `app` | PHP 8.3-FPM application |
| `web` | Nginx static + PHP proxy (port 80; TLS at outer proxy) |
| `postgres` | PostgreSQL 16 + healthcheck + volume |
| `redis` | Redis 7 AOF |
| `queue` | `queue:work redis …` |
| `scheduler` | `schedule:work` (runs `trials:expire`, `aura:backup`) |

**Deploy steps (Docker):**

1. `cp .env.production.example .env` and fill secrets (never commit `.env`)
2. `npm ci && npm run build`
3. `docker compose -f docker-compose.prod.yml build`
4. `docker compose -f docker-compose.prod.yml run --rm app php artisan aura:deploy`  
   (On a production `.env` this enforces `APP_ENV=production`. For image smoke against non-prod env use `--allow-non-production` only in staging.)
   Or stepwise: `migrate --force` then caches (see §3)
5. `docker compose -f docker-compose.prod.yml up -d`
6. `docker compose -f docker-compose.prod.yml exec app php artisan aura:bootstrap-production …` (Phase A1)
7. Confirm `GET /health`

**TLS:** Terminate SSL at reverse proxy (Caddy/Traefik/cloud LB) in front of `web:80`. Base compose listens on HTTP only by design.

---

## 3. Manual / bare-metal deploy

```bash
# 1) Env + assets
cp .env.production.example .env   # fill secrets
php artisan key:generate --force  # once
npm ci && npm run build

# 2) Preflight
php artisan aura:production-check

# 3) Deploy (migrate --force + caches). Take backup first on upgrades:
php artisan aura:backup
php artisan aura:deploy

# 4) Baseline data (Phase A1)
php artisan aura:bootstrap-production --admin-email=... --admin-password=... --no-interaction

# 5) Long-running processes (systemd/Supervisor or Docker services)
php artisan queue:work redis --sleep=3 --tries=3 --max-time=3600 --timeout=90
php artisan schedule:work
```

Dry-run (no mutations):

```bash
php artisan aura:deploy --dry-run --allow-non-production
```

**Forbidden:** `migrate:fresh`, `migrate:refresh`, `db:wipe`, `migrate:reset` on production.

---

## 4. Laravel caches (post-deploy)

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate --force
```

(`aura:deploy` runs these in order after migrate.)

After `.env` changes: re-run `config:cache` (or `aura:deploy --skip-migrate`).

---

## 5. Queue worker

| Item | Detail |
|------|--------|
| Command | `php artisan queue:work redis --sleep=3 --tries=3 --max-time=3600 --timeout=90` |
| Docker | `queue` service in `docker-compose.prod.yml` |
| Failures | `failed_jobs` table |
| Note | Do **not** use `QUEUE_CONNECTION=sync` in production |

---

## 6. Scheduler

| Item | Detail |
|------|--------|
| Process | `php artisan schedule:work` (Docker `scheduler` service) |
| Jobs | `trials:expire` every 5 minutes; `aura:backup` daily 02:15 |
| Lazy expiry | Subscription/entitlement also sync on read |

---

## 7. Telegram production requirements

| Item | Requirement |
|------|-------------|
| `APP_URL` | Public **HTTPS** matching the Mini App origin |
| Bot token | Encrypted per store — not in `.env` |
| Webhook | Synced on owner bot connect when HTTPS URL is ready |
| Mini App | `https://<domain>/m/{store-slug}/` |
| Do not | Expect webhook sync against `http://` production URL |

---

## 8. Storage

| Path | Purpose |
|------|---------|
| `storage/app/private` | Digital files, payment receipts |
| `storage/app/public` | Logos (via `storage:link` → `public/storage`) |
| `storage/backups` | Local backup output (default; not web-accessible) |
| Permissions | App user writable on `storage/`, `bootstrap/cache/` |

---

## 9. Health

- `GET /health` → JSON `{status, service, checks:{app,database,redis}}` — **no secrets**
- `GET /up` → Laravel framework uptime
- Non-OK dependency health → HTTP **503**

---

## 10. Backup / rollback

See `AURA_V1_BACKUP_AND_RESTORE.md` (includes rollback).

```bash
php artisan aura:backup
php artisan aura:backup --retention-days=7
```

---

## 11. Build verification

| Command | Expected |
|---------|----------|
| `php artisan aura:production-check` | PASS on production host |
| `composer audit` | 0 advisories |
| `npm run build` | `public/build/manifest.json` present |
| `GET /health` | `status=ok` |

---

**Status:** Production deploy tooling ready (Phase A2); go-live still requires a real server + secrets.
