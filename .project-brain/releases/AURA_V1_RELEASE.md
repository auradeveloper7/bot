# Aura V1.0 — Release Record

**Version:** Aura V1.0  
**Codename / tag intent:** `v1.0.0`  
**Release date:** 2026-07-25  
**Phase:** A6 — Final QA and Release  
**Release status:** **CONDITIONAL GO** (technically ready for first merchant after production host steps)

---

## 1. Decision summary

| Question | Answer |
|----------|--------|
| Feature-complete for V1 merchant path? | **Yes** (register → store → trial → catalog → Mini App order → card-to-card → complete) |
| Automated QA (tests + build)? | **PASS** — 532 tests / 3822 assertions; `npm run build` OK |
| Smoke A5? | **PASS** — `MerchantFirstOrderSmokeTest` |
| Real production server validated? | **No** — requires ops on live host (DNS/TLS/queue/Telegram) |
| **Go / No-Go** | **CONDITIONAL GO** |

Aura V1.0 is ready for the **first merchant** once the Go-Live Quick Checklist on a real host is completed.

---

## 2. Capabilities included in V1.0

- Authentication (Owner register/login)
- Multi-tenancy (one shop per seller; store-scoped data)
- Owner onboarding + guided setup checklist (live data)
- Owner navigation (complete for existing pages)
- Store settings (identity, branding, shipping, card destination, open/close)
- Templates (appearance assignment)
- Products / categories (incl. variants where implemented)
- Orders (Owner review + status transitions)
- **Card-to-card payments** (customer evidence + Owner approve/reject)
- Telegram bot connect (webhook + menu) + Mini App storefront
- Billing: trial, plan select, subscription lifecycle (platform activation)
- Platform admin (plans, stores, rules, features, templates, payment review)
- Production bootstrap (`aura:bootstrap-production`)
- Deployment readiness (`aura:production-check`, `aura:deploy`)
- Backup (`aura:backup`) + restore/rollback docs
- Health (`GET /health`, `GET /up`)
- Security baseline (headers, throttles, private receipts)

---

## 3. V1 payment method

**Primary / only production payment path for store orders:** **Card-to-card**.

- Store destination card is required for customer CTC.
- Platform Aura card is required for Owner **subscription** CTC.
- Online gateway uses `UnavailablePaymentGateway` outside testing and is **not offered** as a selectable method in production UI/API lists (A6 Critical fix).
- Owner Settings shows online gateway as **disabled / not available in V1.0**.

---

## 4. V1 limitations (intentional)

- Shop surface: **Telegram Mini App only** (no standalone public web shop)
- One shop per seller; one bot token per shop
- No real online payment provider / credentials
- No SoftDeletes
- No Feature Request Center productization
- No heavy multi-step onboarding wizard (checklist only — Phase B)
- Templates/Features pages may still use generic authenticated shell (linked from Owner nav)
- Digital files managed per product (no top-level Digital Files nav)

---

## 5. Production prerequisites

| Requirement | Spec |
|-------------|------|
| PHP | 8.3+ |
| Database | PostgreSQL 14+ (16 recommended) |
| Redis | Required (session, cache, queue) |
| TLS | Required (Telegram Mini App + webhooks) |
| Env | Copy `.env.production.example` → `.env` (never commit `.env`) |
| Assets | `npm ci && npm run build` |
| Workers | `queue:work` + `schedule:work` (or cron for scheduler) |

Detail: `.project-brain/deployment/AURA_V1_PRODUCTION_CHECKLIST.md`

---

## 6. Go-live commands (exact)

```bash
# 1) Environment
cp .env.production.example .env
# fill secrets; then:
php artisan key:generate

# 2) Dependencies & assets
composer install --no-dev --optimize-autoloader
npm ci && npm run build

# 3) Readiness
php artisan aura:production-check

# 4) Baseline backup (before migrate)
php artisan aura:backup

# 5) Deploy (migrate --force + caches)
php artisan aura:deploy

# 6) Bootstrap baseline data (idempotent)
php artisan aura:bootstrap-production \
  --admin-email=ops@your-domain.example \
  --admin-password='<strong-password>' \
  --admin-name='Ops Admin' \
  --card-number='<16-digit-aura-card>' \
  --card-holder='Aura Platform' \
  --no-interaction

# 7) Workers (examples)
php artisan queue:work redis --sleep=1 --tries=3
php artisan schedule:work
# or system cron: * * * * * php /path/to/artisan schedule:run

# 8) Health
curl -fsS https://your-domain.example/health
curl -fsS https://your-domain.example/up
```

Scheduled jobs (via `schedule:work`): `trials:expire` every 5 minutes; `aura:backup` daily 02:15.

---

## 7. Rollback / backup / restore

See: `.project-brain/deployment/AURA_V1_BACKUP_AND_RESTORE.md`

Quick reminders:

- Always `aura:backup` before `aura:deploy` / migrate on production.
- Backups land under `storage/backups/` (or `BACKUP_PATH`) — **never** under `public/`.
- Code rollback ≠ migration rollback; bad migrations need DB restore from pre-migrate backup.

---

## 8. Known Issues (Minor — not blocking V1.0)

See also `.project-brain/KNOWN_ISSUES.md`.

1. **`free_shipping` from Owner Settings** still sets `requires_customer_address=true` (except `local_pickup`). Mini App checkout correctly asks for address — expected for delivery, easy to misconfigure if Owner expects “no address”.
2. **Some store pages** (Templates/Features/Entitlements) still render in `AuthenticatedLayout` rather than full `OwnerLayout` chrome — navigable, cosmetic inconsistency.
3. **Historical decision D-068** mentioned Platform-only CTC approval; Owner can also approve store order CTC (by design for merchant ops). Docs aligned in this release.
4. **`V1_SCOPE.md`** still lists aspirational items (online gateway, Feature Request Center, etc.) that are **not** shipped as ready in V1.0 — treat this release record as the payment/ops source of truth.
5. **No SoftDeletes**; hard deletes remain where implemented.
6. **Real Telegram / HTTPS webhook** cannot be fully proven in CI (Http::fake only).

---

## 9. Deferred to Phase B / C (not Ready)

| Item | Phase |
|------|-------|
| Heavy guided Owner wizard | B |
| SoftDeletes / safer destructive ops | B |
| Real online payment gateway provider | B/C |
| Feature Request Center | B/C (or later) |
| Wrap all Owner pages in OwnerLayout | B |
| Auto-hide checklist when store ready | B |
| Standalone web shop / custom domain / mobile app / AI / ads | Out of V1 |

Do **not** market these as Ready in V1.0.

---

## 10. QA results (A6)

| Check | Result |
|-------|--------|
| Full test suite | **532 passed** (3822 assertions) |
| Smoke A5 | **PASS** |
| Security / Platform / Owner / Billing / Telegram / Payments / Ops | Covered in suite |
| Lint / type-check | `tsc` via `npm run build` — **PASS** |
| `npm run build` | **PASS** |
| Secret scan (heuristic) | No live `APP_KEY` / private keys / `sk_live_` in tracked app sources; `.env` not committed; examples use placeholders |
| `.env.production.example` | Present and placeholder-only |
| Commands `aura:*` | Registered and tested |
| Health | `/health` JSON + `/up` |
| Online gateway UI expectation | **Fixed (Critical)** — not selectable in production |

### Critical fix in A6

Online gateway was rule-enabled and UI-selectable while production uses `UnavailablePaymentGateway` (always fails). Fixed by:

- Hiding online from Mini App / customer / subscription method lists when gateway is unavailable
- Disabling Owner Settings online toggle with V1 copy
- Forcing `online_gateway` preference to `false` on Owner settings save

---

## 11. Go-Live Quick Checklist

Copy for ops runbooks (also mirrored in `AURA_V1_GO_LIVE_CHECKLIST.md`):

- [ ] Server / DNS / TLS (HTTPS `APP_URL`)
- [ ] `.env` from `.env.production.example` (secrets filled; not in git)
- [ ] `composer install --no-dev` + `npm ci && npm run build`
- [ ] `php artisan aura:production-check` **PASS**
- [ ] `php artisan aura:backup`
- [ ] `php artisan aura:deploy`
- [ ] `php artisan aura:bootstrap-production …` (+ Aura card)
- [ ] Queue worker + scheduler running
- [ ] `GET /health` → `status=ok`
- [ ] Telegram bot: connect, webhook + menu on HTTPS Mini App URL
- [ ] Staging smoke: Owner register → product → Mini App CTC order → approve → complete
- [ ] First merchant onboarding (checklist on Owner Dashboard)

---

## 12. Work that requires a real server

- DNS + TLS certificates
- PostgreSQL / Redis provisioning
- Filling real secrets in `.env`
- Queue + scheduler process supervision
- Real Telegram BotFather token + webhook reachability
- Live Mini App session from Telegram client
- First real card transfer + receipt review
- Restore drill within 7 days of go-live

---

## 13. Related documents

- `.project-brain/deployment/AURA_V1_PRODUCTION_CHECKLIST.md`
- `.project-brain/deployment/AURA_V1_GO_LIVE_CHECKLIST.md`
- `.project-brain/deployment/AURA_V1_BACKUP_AND_RESTORE.md`
- `.project-brain/KNOWN_ISSUES.md`
- `.env.production.example`

---

**Signed off by A6 Final QA:** CONDITIONAL GO for Aura V1.0 first merchant, pending host checklist.
