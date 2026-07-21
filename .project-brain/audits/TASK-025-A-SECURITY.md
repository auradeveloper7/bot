# TASK-025-A — V1 Security Baseline Audit (Repaired)

**Date:** 2026-07-21  
**Scope:** Auth/session/CSRF baseline, rate limiting, security headers, debug defaults, cookies, file storage, logging, health endpoint, mass-assignment baseline (User), env defaults, dependency audits.  
**Release recommendation:** **PASS**

---

## 1. Audit scope

| Area | Files / commands reviewed |
|------|---------------------------|
| Auth & verification middleware | `bootstrap/app.php`, `routes/web.php`, `routes/auth.php`, `app/Http/Middleware/*`, `LoginRequest` |
| CSRF & session | Laravel web stack, `config/session.php` |
| Security headers | `app/Http/Middleware/SecurityHeaders.php`, `bootstrap/app.php` |
| Rate limiting | `app/Providers/AppServiceProvider.php`, `routes/web.php`, `routes/auth.php`, `LoginRequest` |
| Debug & production defaults | `config/app.php`, `.env.example` |
| Cookie security | `config/session.php`, `.env.example` |
| File storage exposure | `config/filesystems.php`, Laravel `ServeFile` |
| Logging & secret leakage | `config/logging.php`, `HealthController` |
| Health endpoint disclosure | `HealthController`, `bootstrap/app.php` (`/up`) |
| Mass assignment baseline | `User` fillable + registration/profile/Telegram identity paths |
| Unsafe environment defaults | `config/app.php`, `.env.example` |
| Dependency security | `composer audit`, `npm audit --omit=dev` |
| Route surface | `php artisan route:list` |
| Repair tests | `tests/Feature/Security/SecurityBaselineRepairTest.php` |

---

## 2. PASS findings

| ID | Finding | Evidence |
|----|---------|----------|
| P-01 | Production-safe config fallbacks | `config/app.php`: `APP_DEBUG` default `false`, `APP_ENV` default `production` |
| P-02 | CSRF on web routes | Laravel default `web` middleware group includes `VerifyCsrfToken` |
| P-03 | Session cookie baseline | `config/session.php`: `http_only` true, `same_site` `lax`, driver default `database` |
| P-04 | Secure cookie auto-detection | `SESSION_SECURE_COOKIE` unset → Laravel sets `Secure` when request is HTTPS |
| P-05 | Auth + verified on sensitive areas | Store, platform, Mini App customer routes use `auth` + `verified` |
| P-06 | Platform admin gate | `EnsurePlatformAdmin` middleware |
| P-07 | Mini App tenant binding | `EnsureMiniAppStorefront` enforces store-scoped session |
| P-08 | Role middleware available | `EnsureUserHasRole` registered as `role` alias |
| P-09 | Login brute-force protection | `LoginRequest`: 5 attempts per email+IP |
| P-10 | Email verification throttling | `routes/auth.php`: `throttle:6,1` on verify + resend |
| P-11 | Mini App rate limits preserved | Session 20/min, checkout/pay 10/min, downloads 30/min (unchanged) |
| P-12 | Health endpoint safe payload | `HealthController` returns only `{status, service}` |
| P-13 | Laravel `/up` health | `bootstrap/app.php` `health: '/up'` |
| P-14 | Private file serving gated | `config/filesystems.php` local disk private + signed serve |
| P-15 | Signed upload route gated | Laravel `ReceiveFile` requires valid signature |
| P-16 | Registration role assignment | `RegisteredUserController` assigns `Role::Customer` explicitly post-create |
| P-17 | Profile update scoped | `ProfileController` uses `ProfileUpdateRequest` validated fields only |
| P-18 | User secrets hidden from Inertia | `User::$hidden` includes `password`, `remember_token` |
| P-19 | Password hashing | `BCRYPT_ROUNDS=12`; `User` casts `password` => `hashed` |
| P-20 | Composer dependencies | `composer audit`: 0 advisories |
| P-21 | NPM production dependencies | `npm audit --omit=dev`: 0 vulnerabilities |
| P-22 | Global security headers | `SecurityHeaders` middleware on web stack |
| P-23 | HSTS production-only | Set only when HTTPS + `production` environment |
| P-24 | Auth rate limits (named) | `registration`, `password-reset-request`, `password-reset-submit` — 5/min |
| P-25 | Web customer rate limits (named) | `customer-checkout`, `customer-payment` — 10/min by user ID |
| P-26 | Mini App evidence rate limit (named) | `payment-evidence` — 10/min by user ID + payment reference |
| P-27 | No public version disclosure | Welcome route/page omits Laravel/PHP versions |
| P-28 | Role not mass-assignable | Removed from `User::$fillable`; explicit assignment in trusted paths |
| P-29 | Repair + regression tests green | SecurityBaselineRepairTest (10), related suites (53), HealthEndpointTest (1) |
| P-30 | Production build green | `npm run build`: success |

---

## 3. FIX REQUIRED findings

**None.**

---

## 4. DEFER TO V2 findings

| ID | Finding | Severity | Rationale for deferral |
|----|---------|----------|------------------------|
| D-03 | Session encryption off by default | Low | Laravel default; enable in production ops hardening |
| D-04 | `.env.example` local-dev defaults | Low | Intentional dev template; config fallbacks are safe |
| D-09 | Profile destroy without `verified` middleware | Low | Standard Breeze pattern; low risk |
| D-10 | Mass-assignment review incomplete for non-User models | Info | Out of TASK-025-A scope |
| D-11 | `composer.json` has no `audit` script | Info | Operational convenience |
| D-12 | Dual health endpoints (`/health`, `/up`) | Info | Both minimal; document for ops |

---

## 5. Command results

| Command | Result |
|---------|--------|
| `composer audit` | **PASS** — 0 advisories |
| `npm audit --omit=dev` | **PASS** — 0 vulnerabilities |
| `php artisan test --filter=SecurityBaselineRepairTest` | **PASS** — 10 tests, 79 assertions |
| `php artisan test --filter=HealthEndpointTest` | **PASS** — 1 test, 2 assertions |
| Related auth/payment/cart/miniapp/identity suites | **PASS** — 53 tests, 270 assertions |
| `npm run build` | **PASS** |

---

## 6. Release recommendation

**PASS** — Release-blocking audit deferrals remediated: named rate limits on auth/customer/evidence paths, global security headers with production HSTS, version disclosure removed, role removed from mass assignment. Remaining deferrals are non-blocking hardening/ops items.
