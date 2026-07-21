# Aura V1 — Production Checklist

**Version:** V1 (feature-frozen)  
**Date:** 2026-07-21  
**Prerequisites:** TASK-025-A through TASK-025-J all PASS

---

## 1. Production environment

| Requirement | Specification |
|-------------|---------------|
| PHP | **8.3+** (`composer.json`: `^8.3`); CLI: `C:\php83\php.exe` on Windows dev |
| Database | **PostgreSQL** 14+ (16 recommended) |
| Cache / session / queue | **Redis** 7+ with AOF persistence recommended |
| Web server | Nginx or Apache terminating TLS, proxying to PHP-FPM |
| SSL/TLS | **Required** for production; Telegram Mini App requires HTTPS |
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

---

## 2. Docker (production)

Files: `docker-compose.prod.yml`, `docker/Dockerfile`, `docker/nginx/default.conf`

| Service | Role |
|---------|------|
| `app` | PHP 8.3-FPM application (no dev tools in image) |
| `web` | Nginx static + PHP proxy |
| `postgres` | PostgreSQL 16 with healthcheck + volume |
| `redis` | Redis 7 AOF persistence |
| `queue` | `queue:work redis` — **required** for notifications |
| `scheduler` | `schedule:work` — keeps scheduler process alive |

**Deploy steps:**

1. `cp .env.production.example .env` and fill secrets
2. `npm ci && npm run build` (on host or CI before image build)
3. `docker compose -f docker-compose.prod.yml build`
4. `docker compose -f docker-compose.prod.yml run --rm app php artisan migrate --force`
5. `docker compose -f docker-compose.prod.yml up -d`

**TLS:** Terminate SSL at reverse proxy (e.g. Caddy, Traefik, cloud LB) in front of `web:80`, or mount certificates into Nginx — not included in base compose (environment-specific).

---

## 3. Laravel production configuration

| Setting | Production value | Notes |
|---------|------------------|-------|
| `APP_ENV` | `production` | `config/app.php` default |
| `APP_DEBUG` | `false` | `config/app.php` default when unset |
| Session | `redis` | Encrypted sessions recommended |
| Cache | `redis` | Per `.env.production.example` |
| Queue | `redis` | `InternalDatabaseNotification` implements `ShouldQueue` |
| Filesystem | `local` | Private root: `storage/app/private` |
| Logging | `daily` channel, `warning` level | Rotate via `config/logging.php` |
| Opcache | Enable in PHP production image | Included in Docker PHP build |

**Post-deploy Artisan (run once per release):**

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate --force
```

---

## 4. Queue worker

| Item | Detail |
|------|--------|
| Purpose | Process `InternalDatabaseNotification` (database channel writes) |
| Connection | `redis` (production) |
| Command | `php artisan queue:work redis --sleep=3 --tries=3 --max-time=3600 --timeout=90` |
| Restart | Docker `restart: unless-stopped`; use Supervisor/systemd on bare metal |
| Failures | `failed_jobs` table (`QUEUE_FAILED_DRIVER=database-uuids`) |
| Monitoring | Alert on `failed_jobs` growth; `php artisan queue:retry all` after fix |

**Do not** run `QUEUE_CONNECTION=sync` in production — notifications block request cycle.

---

## 5. Scheduler

| Item | Detail |
|------|--------|
| V1 scheduled commands | **None registered** in `routes/console.php` |
| Entitlement expiry | **Lazy sync** on read (`EntitlementEvaluationService::syncExpiredForStore`) |
| Subscription/trial expiry | **Lazy sync** on billing service reads (`syncExpiredForStore`) |
| Process | Run `php artisan schedule:work` (Docker `scheduler` service) for future schedules |
| Operational note | Time-bound entitlements may not flip until next owner/customer request; acceptable V1 behavior per audit scope |

---

## 6. Telegram production requirements

| Item | Requirement |
|------|-------------|
| Bot token | Stored encrypted in `telegram_bots.bot_token` per store — **not** in `.env` |
| Connection | Store owner connects bot via manager UI; status must be `Connected` |
| Mini App URL | `https://<domain>/m/{store-slug}/` — must match `APP_URL` HTTPS origin |
| Init data | Telegram signs `init_data`; HTTPS required for WebApp |
| Checklist | Bot verified; webhook/polling out of V1 customer scope; no outbound Telegram messages in V1 |

---

## 7. Payment production requirements

| Item | V1 status |
|------|-------------|
| Card-to-card | **Live** — customer evidence upload + platform admin review |
| Online gateway | **`UnavailablePaymentGateway`** in non-testing environments |
| Real gateway | **Not implemented** — future adapter requirements below |

### Future gateway adapter checklist (do not implement in V1)

- [ ] Callback must verify: `amount`, `currency`, provider transaction ID, cryptographic signature/HMAC
- [ ] Reject omitted `amount` or `currency`
- [ ] Webhook routes: signature verification + rate limiting
- [ ] Success/failure only via `PaymentService` trusted finalization paths
- [ ] Bind adapter in `AppServiceProvider` for production only after security review

---

## 8. Database (PostgreSQL)

| Item | Detail |
|------|--------|
| Engine | PostgreSQL (required) |
| Migrations | `php artisan migrate --force` on deploy |
| Strategy | Forward-only migrations; test on staging first |
| Connections | Pool via PgBouncer optional at scale |
| Backup | See `AURA_V1_BACKUP_AND_RESTORE.md` |

---

## 9. Storage

| Path | Purpose |
|------|---------|
| `storage/app/private` | Digital product files, payment receipts (private disk) |
| `storage/app/public` | Store logos (if used) |
| `storage/logs` | Application logs |
| Permissions | `www-data` writable on `storage/`, `bootstrap/cache/` |
| Backup | Include `storage/app/private` in filesystem backup |
| Public access | No direct web access to private disk; signed Laravel serve gate only |

---

## 10. Security hardening

| Control | Implementation |
|---------|----------------|
| HTTPS | Required; set `APP_URL` to `https://` |
| HSTS | `SecurityHeaders` middleware sets `Strict-Transport-Security` when `$request->secure()` && production |
| Security headers | `X-Content-Type-Options`, `X-Frame-Options`, CSP, `Referrer-Policy` |
| CSRF | Laravel web middleware |
| Secrets | `.env` never in git; bot tokens encrypted at rest |
| Redis | Password + bind to private network in production |
| Queue | Redis not exposed publicly |
| Debug | `APP_DEBUG=false` mandatory |
| Rate limits | Mini App writes, payment, checkout, auth (see TASK-025-D/A) |

---

## 11. Build verification

| Command | Expected |
|---------|----------|
| `php artisan route:list` | 139 routes |
| `composer audit` | 0 advisories |
| `npm run build` | Vite production assets in `public/build/` |

---

**Status:** Production Ready (configuration and operations documented; no open V1 release blockers)
