# TASK-025-F — V1 Telegram Mini App Security and Integrity Audit

**Date:** 2026-07-21  
**Scope:** Focused read-only audit of Telegram initData validation, Mini App session lifecycle, store/bot binding, storefront isolation, payments, digital delivery, notifications, and rate limits.  
**Release recommendation:** **PASS**

---

## 1. Audit scope

| Area | Files / commands reviewed |
|------|---------------------------|
| initData validation | `TelegramWebAppDataValidator`, `ValidatedWebAppData`, `TelegramWebAppUser` |
| Session lifecycle | `TelegramMiniAppSessionService`, `TelegramMiniAppSession`, `StorefrontBootstrapService` |
| Storefront context | `StorefrontContextService`, `EnsureMiniAppStorefront` |
| Customer identity | `TelegramCustomerIdentityService` |
| Bot connection | `TelegramBot`, `TelegramBotConnectionService` (via tests) |
| Storefront services | `StorefrontOrderService`, `DigitalDeliveryService`, `StorefrontCatalogService` |
| HTTP surface | `MiniAppSessionController`, cart/checkout/order/payment/download/notification controllers |
| Routes | `routes/web.php` (`m/{store:slug}/…`) |
| DB | `telegram_bots`, `telegram_mini_app_sessions`, `add_telegram_customer_identity` migrations |
| Tests | `TelegramMiniAppSessionTest`, `TelegramBotConnectionTest`, `MiniAppStorefrontTest`, `DigitalDeliveryTest` |
| Commands | `php artisan test --filter=MiniAppStorefrontTest`, `TelegramMiniAppSessionTest`, `DigitalDeliveryTest`, `Telegram`, `route:list`, `composer audit` |

---

## 2. PASS findings

| ID | Finding | Evidence |
|----|---------|----------|
| T-01 | initData HMAC-SHA256 validated per Telegram spec | `TelegramWebAppDataValidator::validate` L35–41; `hash_equals`; `test_rejects_tampered_init_data`, `test_wrong_bot_token_signature_fails_closed` |
| T-02 | auth_date required and max-age enforced (24h default) | L43–50; `test_rejects_expired_init_data`, `test_invalid_and_expired_init_data_rejected` |
| T-03 | Empty/malformed initData rejected | `parseInitData` L68–77; invalid user JSON rejected L107–122 |
| T-04 | Validation uses store-bound bot token only | `TelegramMiniAppSessionService::open` L30–44; wrong-token test |
| T-05 | Active store + connected bot required for session open | `assertStoreAllowsMiniApp`, `assertStoreEligible`; boot/session tests |
| T-06 | Session bound to store_id + telegram_user_id (unique) | Migration `unique(['store_id', 'telegram_user_id'])`; per-store isolation test |
| T-07 | Session TTL aligned with initData max age (86400s) | `SESSION_TTL_SECONDS`; `expires_at` on open |
| T-08 | Session fixation mitigated via `session()->regenerate()` | `StorefrontBootstrapService::open` L62 |
| T-09 | Laravel session keys bind store, session id, telegram user | `SESSION_STORE_KEY`, `SESSION_ID_KEY`, `SESSION_TG_KEY` |
| T-10 | `requireContext` enforces store match, DB session, customer link, expiry | `StorefrontContextService::requireContext` L42–72 |
| T-11 | Telegram user must match authenticated customer | L50–52 |
| T-12 | Cross-store Mini App access blocked | `test_cross_store_and_cross_customer_isolation`; redirect to boot |
| T-13 | Cross-customer order/payment/download isolation | storefront tests + `DigitalDeliveryTest::test_unpaid_cancelled_foreign_and_wrong_product_denied` |
| T-14 | Customer created/linked only from validated Telegram user | `TelegramCustomerIdentityService::findOrCreate`; unique `telegram_user_id` |
| T-15 | Non-customer Telegram identity rejected | L31–33 |
| T-16 | Bot token encrypted, hidden from serialization | `TelegramBot::$hidden`, `toArray` unset; connection tests |
| T-17 | Bot token never on session payloads | `safeSummary()`; session tests |
| T-18 | One bot per store; unique `telegram_bot_id` platform-wide | Migrations + `TelegramBotConnectionTest` |
| T-19 | Disconnect clears token; invalid status blocks Mini App | `disconnect` test; `connection_status !== Connected` in context |
| T-20 | Stale/expired session fails closed (redirect boot) | `isExpired()` in `requireContext`; middleware redirect |
| T-21 | Storefront routes behind `auth`, `verified`, `miniapp` middleware | `routes/web.php` L52 |
| T-22 | Inactive/non-boot-eligible stores return 404 on boot | `test_boot_requires_active_store_with_connected_bot` |
| T-23 | Published-only catalog; draft products 404 | `test_published_products_visible_hidden_not` |
| T-24 | Safe payloads omit storage paths and internal IDs | `test_safe_payload_omits_private_file_paths`; order payload omits `customer_user_id` |
| T-25 | Mini App payments scoped to own orders/payments | `StorefrontOrderService::findOwnOrder`, `findOwnPayment`; payment flow test |
| T-26 | Payment methods gated by business rules | `enabledPaymentMethods`; method validation in controller |
| T-27 | Digital downloads require paid order + ownership + path checks | `DigitalDeliveryService::openDownload`; download tests |
| T-28 | Download responses private/no-store headers | `Cache-Control: private, no-store`; `X-Content-Type-Options: nosniff` |
| T-29 | Notifications scoped to authenticated user only | `NotificationCenterService::markRead` uses `$actor->notifications()` |
| T-30 | Session open throttled 20/min | `throttle:20,1` on `miniapp.session` |
| T-31 | Checkout/pay/evidence/download throttled | `throttle:10,1` checkout/pay; `payment-evidence`; `throttle:30,1` downloads |
| T-32 | Invalid initData returns generic error (no token leak) | `MiniAppSessionController::open` L58–61 |
| T-33 | Authorization failures return 404 on sensitive resources | payment/order/download controllers |
| T-34 | Mini App regression tests green | 20+ tests across filters; `composer audit` clean |

---

## 3. FIX REQUIRED findings

**None.** No path found for forged Telegram identity, cross-store Mini App access, bot token leakage, or payment/download bypass within audit scope.

---

## 4. DEFER TO V2 findings

| ID | Finding | Severity | Evidence | Rationale for deferral |
|----|---------|----------|----------|------------------------|
| D-01 | No Telegram webhook or outbound bot messaging | Info | Out of audit/V1 scope | Explicit V1 limitation per task rules |
| D-02 | No polling / real-time Telegram API beyond connect getMe | Info | `TelegramBotApiClient` used for connection only | V1 scope |
| D-03 | initData replayable within 24h auth_date window | Low | No `query_id` one-time store; session upsert on re-open | Standard Telegram WebApp pattern; HMAC + expiry still required |
| D-04 | Store slug enumeration reveals active Mini App storefronts | Low | `/m/{store:slug}` boot returns 404 for ineligible stores | Public storefront URLs; not a capability bypass |
| D-05 | Some Mini App GET/POST routes unthrottled (catalog, cart, notifications) | Low | Only session/checkout/pay/evidence/download throttled | Abuse hardening; not identity or payment bypass |
| D-06 | `query_id` stored but not used for server-side replay detection | Info | `TelegramMiniAppSession.query_id` | Optional V2 hardening |

---

## 5. Command results

| Command | Result |
|---------|--------|
| `php artisan test --filter=MiniAppStorefrontTest` | **PASS** — 8 tests, 89 assertions |
| `php artisan test --filter=TelegramMiniAppSessionTest` | **PASS** — 9 tests, 29 assertions |
| `php artisan test --filter=DigitalDeliveryTest` | **PASS** — 3 tests, 82 assertions |
| `php artisan test --filter=Telegram` | **PASS** — 19 tests, 61 assertions |
| `php artisan route:list` | **PASS** — 139 routes |
| `composer audit` | **PASS** — 0 security advisories |

---

## 6. Release recommendation

**PASS** — Telegram initData is HMAC-validated with expiry checks, sessions are store-scoped with fixation protection, bot tokens are encrypted and never exposed, storefront routes enforce cross-store/customer isolation, and payment/download paths require ownership and paid eligibility. Deferred items are V1 scope limits or V2 hardening, not release blockers.
