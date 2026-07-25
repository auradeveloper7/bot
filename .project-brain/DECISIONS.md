# Decisions Log

Only decisions recorded here (or elsewhere under `.project-brain/`) are official.

| ID | Date | Decision | Status |
|----|------|----------|--------|
| D-001 | 2026-07-20 | Project starts with Cursor rules + project-brain + task files only; no app/framework scaffolding yet | Accepted |
| D-002 | 2026-07-20 | V1 scope locked as documented in `V1_SCOPE.md` | Accepted |
| D-003 | 2026-07-20 | V1: one shop per seller; one bot token per shop; Mini App only; templates = appearance | Accepted |
| D-004 | 2026-07-20 | Dual-developer workflow: two local machines, one shared GitHub remote | Accepted |
| D-005 | 2026-07-20 | Tasks are numbered (`TASK-XXX`), independent, max one working day; prompt may be `Do TASK-XXX.` | Accepted |
| D-006 | 2026-07-20 | V1 architecture uses modular boundaries M01–M20 as defined in `ARCHITECTURE.md` | Accepted |
| D-007 | 2026-07-20 | V1 persistence is organized by database domains (identity, tenancy, catalog, inventory, commerce, payments_shop, storefront, localization, saas_billing, referral, capabilities, rules, feedback); single relational DB assumed until TASK-003 says otherwise | Accepted |
| D-008 | 2026-07-20 | Shop customer payments (M09) are separate from platform SaaS billing (M12); templates (M10) never grant capabilities | Accepted |
| D-009 | 2026-07-20 | Implementation roadmap is TASK-003…TASK-024 per `ARCHITECTURE.md` §8; concrete stack deferred to TASK-003 | Accepted |
| D-010 | 2026-07-20 | Aura V1 stack: Laravel 12, React, TypeScript, Inertia.js, Tailwind CSS, Vite; PostgreSQL + Redis as target runtime; auth via Laravel Breeze (React+TS) | Accepted |
| D-011 | 2026-07-25 | Public `GET /health` returns safe JSON `{status, service, checks:{app,database,redis}}` only — values are ok/error/skipped; HTTP 503 when status≠ok; no secrets, hosts, or env dumps | Accepted |
| D-012 | 2026-07-20 | Official runtime requirement is PHP 8.3+; `composer.json` enforces `"php": "^8.3"` | Accepted |
| D-013 | 2026-07-20 | Windows CLI uses side-by-side PHP at `C:\php83` (8.3.32 NTS); XAMPP `C:\xampp\php` kept for Apache; User PATH prefers `C:\php83` | Accepted |
| D-014 | 2026-07-20 | Intended project directory is `C:\xampp\htdocs\aura` (rename from `bot`); physical rename may require closing IDE locks | Accepted |
| D-015 | 2026-07-20 | V1 Business Rules live in M16 per ARCHITECTURE §2A; all listed domain limits are Platform-configurable; hard constraints (1 shop, 1 bot, Mini App only, templates ≠ capabilities) are not disableable | Accepted |
| D-016 | 2026-07-20 | Never Pay Twice: M16 evaluates only; usage/state owned by M02/M04/M08/M09/M10/M11/M12/M13/M14 — no parallel billing, catalog, or entitlement systems | Accepted |
| D-017 | 2026-07-20 | Effective limit order: hard → platform → plan (M12) → capabilities (M14 stacking policy) → allowed shop overrides; fail closed | Accepted |
| D-018 | 2026-07-20 | Roadmap: TASK-004 = Business Rules design; Identity implementation = TASK-005; M16 engine implementation = TASK-009 | Accepted |
| D-019 | 2026-07-20 | V1 Identity roles: `platform_admin`, `store_owner`, `store_admin`, `customer` on `users.role`; permissions via `RolePermissionMap` + Gates | Accepted |
| D-020 | 2026-07-20 | Public registration assigns `customer` only; elevated roles are assigned by platform processes (not self-serve) | Accepted |
| D-021 | 2026-07-20 | Seller one-store V1 rule exposed as `SellerStoreConstraint::MAX_SHOPS_PER_SELLER = 1` for Tenancy (M02) to enforce | Accepted |
| D-022 | 2026-07-20 | V1 Store: `stores` with unique `owner_user_id` + unique `slug`; statuses draft/active/suspended/expired; `store_memberships` for store_admin | Accepted |
| D-023 | 2026-07-20 | Store creation and admin assignment only via `StoreProvisioningService` (atomic); `StorePolicy::create` always false for HTTP | Accepted |
| D-024 | 2026-07-20 | Tenant access: owner = own store; store_admin = active membership; customer = none; platform_admin via policy `before` without global scopes | Accepted |
| D-025 | 2026-07-20 | One Telegram bot per store (`telegram_bots.store_id` unique); `telegram_bot_id` unique platform-wide; token encrypted at rest | Accepted |
| D-026 | 2026-07-20 | Bot connect/revalidate/disconnect only via `TelegramBotConnectionService`; identity from getMe only; failed tokens never persisted | Accepted |
| D-027 | 2026-07-20 | manageBot = store owner (or platform admin); viewBotStatus = owner or active store_admin; customers denied | Accepted |
| D-028 | 2026-07-20 | Mini App initData validated via HMAC-SHA256 against the store’s connected bot token (`TelegramWebAppDataValidator`); fail closed | Accepted |
| D-029 | 2026-07-20 | Mini App sessions are store-scoped (`telegram_mini_app_sessions` unique on store_id + telegram_user_id); opened only via `TelegramMiniAppSessionService`; require Active store + Connected bot; never store bot tokens on sessions | Accepted |
| D-030 | 2026-07-20 | TASK-008 = Mini App validation/session foundation only (no public Mini App UI, webhook, or User↔Telegram link yet) | Accepted |
| D-031 | 2026-07-20 | M16 persists `rule_groups` / `rule_definitions` / `rule_bindings`; catalog defaults from `RuleCatalog` + `RuleCatalogSeeder` | Accepted |
| D-032 | 2026-07-20 | Single gate `BusinessRuleEngine`; resolution hard→platform→plan→capabilities(`mkt.stacking_policy`)→shop override; fail closed on unknown keys | Accepted |
| D-033 | 2026-07-20 | Never Pay Twice for usage: `RuleUsageProvider` only; no parallel counters inside M16; bindings via trusted `RuleBindingService` only | Accepted |
| D-034 | 2026-07-20 | Store settings via `StoreSettingsService` + current-tenant resolve (no client store_id for owners/admins); status never writable via settings | Accepted |
| D-035 | 2026-07-20 | store_admin may edit safe profile fields only; name/slug require owner (or platform via policy before); language/currency validated through M16 catalogs | Accepted |
| D-036 | 2026-07-20 | Store logos on public disk under `stores/{id}/` only; replace/delete must be store-scoped; expose public URL never private filesystem paths | Accepted |
| D-037 | 2026-07-20 | Templates are appearance-only (`TemplateConfiguration` schema v1); never grant/unlock capabilities; one active assignment per store | Accepted |
| D-038 | 2026-07-20 | Published catalog availability gated by M16 `template.catalog` + published status; owner selects, store_admin views current only | Accepted |
| D-039 | 2026-07-20 | Demo templates `aura-classic` and `aura-bazaar` seeded as configuration data; single reusable `TemplateAppearancePreview` renderer | Accepted |
| D-040 | 2026-07-20 | Features are independent from templates; `FeatureConfiguration` schema v1; statuses free/paid/subscription/lifetime/gifted/disabled are metadata (no payment execution yet) | Accepted |
| D-041 | 2026-07-20 | Store owners may activate `free` catalog features only; platform may assign non-disabled features; catalog gated by M16 `feature.catalog` + `mkt.max_active_entitlements` | Accepted |
| D-042 | 2026-07-20 | Demo features: `digital-delivery`, `order-notes` (free), `priority-support` (paid); categories commerce/support | Accepted |
| D-043 | 2026-07-20 | Products use integer minor-unit money; store-scoped unique slug/SKU; statuses draft/published/hidden/archived | Accepted |
| D-044 | 2026-07-20 | Product lifecycle via `ProductCatalogService`; archive is owner-only; archived cannot publish without restore (not in V1 foundation) | Accepted |
| D-045 | 2026-07-20 | M16 gates product type, max products, currency; digital publish checks active `digital_delivery` entitlement without auto-activating features | Accepted |
| D-046 | 2026-07-20 | Digital product files stored only on Laravel `local` disk under `storage/app/private`; never public/CDN/cloud; `storage_path` hidden from payloads | Accepted |
| D-047 | 2026-07-20 | File ops via `ProductFileService`; require digital product + active `digital_delivery`; M16 `file.max_files_per_digital_product`, `file.max_size_mb`, `file.allowed_mime_types`, `file.max_total_storage_mb` | Accepted |
| D-048 | 2026-07-20 | Download foundation streams via authorized `openDownload` only — no signed URLs, order checks, or customer storefront delivery yet | Accepted |
| D-049 | 2026-07-20 | Cart is store-scoped per customer (`carts` unique on store_id+customer_user_id); only simple published products; quantity validated against stock; unit price snapshotted in integer minor units | Accepted |
| D-050 | 2026-07-20 | Checkout via `OrderService` creates order+items from cart snapshots, clears cart; statuses: pending, awaiting_payment, paid, processing, completed, cancelled; no payment/shipping execution | Accepted |
| D-051 | 2026-07-20 | Cart/Order ops only via trusted `CartService`/`OrderService`; owner lists store orders; customer cart/checkout summary; M16 gates open-order limit, suspend checkout, order status list | Accepted |
| D-052 | 2026-07-20 | `StoreEntitlement` is the single source of truth for store capabilities; `StoreFeature` is a synced projection only | Accepted |
| D-053 | 2026-07-20 | Entitlement types: free/trial/paid/subscription/lifetime/gifted/promotional; statuses: active/expired/suspended/cancelled with validated transitions | Accepted |
| D-054 | 2026-07-20 | Feature activation/deactivation via `FeatureAssignmentService` grants/cancels entitlements through `StoreEntitlementService`; capability checks use `EntitlementEvaluationService` | Accepted |
| D-055 | 2026-07-20 | Null `ends_at` means unlimited duration; due active windows lazy-expire to `expired` on evaluation; optional `rule_key` must exist in M16 catalog | Accepted |
| D-056 | 2026-07-20 | Platform admin owns SubscriptionPlan lifecycle (draft/published/hidden/archived); prices in integer minor units; currency via M16 catalog | Accepted |
| D-057 | 2026-07-20 | StoreSubscription/StoreTrial activate/cancel/suspend/expire through trusted services only; no payment/invoice/auto-renew in V1 foundation | Accepted |
| D-057a | 2026-07-20 | Subscription activation is Platform Admin (or future payment service) only via `StoreSubscriptionService::activate($actor, $sub, $trustedSource)`; owners may only select/replace pending and cancel; pending grants no entitlements | Accepted |
| D-058 | 2026-07-20 | PlanConfiguration schema v1 allow-lists `feature_keys` + `rule_keys` only; billing grants entitlements via StoreEntitlementService (never direct StoreFeature writes) | Accepted |
| D-059 | 2026-07-20 | One trial per store when `trial.one_per_seller`; Platform Admin may reset eligibility via StoreTrialService::resetEligibility | Accepted |
| D-060 | 2026-07-20 | Platform Admin console is `platform_admin` + `PlatformAccess` only (`EnsurePlatformAdmin` + `PlatformAdminGate`); store_owner/store_admin/customer denied | Accepted |
| D-061 | 2026-07-20 | Platform management actions go through trusted services only (PlatformStoreAdminService, StoreEntitlementService, StoreTrialService, StoreSubscriptionService, RuleBindingService, Template/Feature/Plan admin services); never direct capability DB writes | Accepted |
| D-062 | 2026-07-20 | Platform overview is read-only aggregate counts (stores, subscriptions, trials, products, orders, customers); no charts/analytics libraries in V1 | Accepted |
| D-063 | 2026-07-20 | Payments use integer minor units only; amount/currency from order snapshot or published plan — never client-submitted | Accepted |
| D-064 | 2026-07-20 | PaymentPurpose store_order \| platform_subscription; PaymentMethod card_to_card \| online_gateway; statuses pending/awaiting_review/processing/succeeded/failed/cancelled/expired | Accepted |
| D-065 | 2026-07-20 | Trusted PaymentService owns create, card-to-card evidence, approve/reject, gateway result, cancel/expire; finalization uses DB transactions + row locks; duplicate success is idempotent | Accepted |
| D-066 | 2026-07-20 | Online gateway via PaymentGateway contract; FakePaymentGateway bound in testing only; UnavailablePaymentGateway otherwise; no real provider/credentials in V1 | Accepted |
| D-067 | 2026-07-20 | Successful order payment marks order paid via OrderService; successful subscription payment activates via StoreSubscriptionService::SOURCE_PAYMENT_SERVICE (no direct entitlement writes) | Accepted |
| D-068 | 2026-07-20 | Card-to-card V1 stores evidence metadata + private receipt only; Platform Admin alone approves/rejects; no OCR/bank verification | Accepted |
| D-069 | 2026-07-20 | Mini App storefront routes under `/m/{store:slug}`; store resolved only when active + connected bot + valid Mini App session | Accepted |
| D-070 | 2026-07-20 | Telegram customer identity: `users.telegram_user_id` linked only from validated initData; Laravel session binds store_id + mini_app session + telegram user | Accepted |
| D-071 | 2026-07-20 | One shared MiniAppStorefrontLayout renderer; templates/store branding change appearance only; catalog/cart/order/payment logic stays in trusted services | Accepted |
| D-072 | 2026-07-20 | Storefront payment methods filtered by M16 `pay.card_to_card_enabled` / `pay.online_gateway_enabled`; amounts from server snapshots only | Accepted |
| D-073 | 2026-07-20 | One ShippingProfile per store (unique store_id); methods fixed_price / free_shipping / local_pickup only; no zones/weight/carriers | Accepted |
| D-074 | 2026-07-20 | Product `requires_shipping` flag; digital-only carts skip shipping when `ship.digital_skip`; mixed carts apply shipping once server-side | Accepted |
| D-075 | 2026-07-20 | Order snapshots include shipping_amount_minor/method/currency/description/required/address; client shipping amounts never trusted | Accepted |
| D-076 | 2026-07-20 | Shipping AuthZ: owner manage, store_admin view, platform_admin full via before; customer uses ShippingService only at checkout | Accepted |
| D-077 | 2026-07-20 | One ReferralProgram per store; one ReferralCode per (store, customer); one Referral per (store, referred); one ReferralReward per (referral, side) | Accepted |
| D-078 | 2026-07-20 | Referral rewards: referrer (store) → StoreEntitlement via StoreEntitlementService; referred (customer) → CustomerReward via CustomerRewardService; never customer rewards as StoreEntitlement/StoreFeature; beneficiary meta is not AuthZ | Accepted |
| D-079 | 2026-07-20 | Referral AuthZ: owner manage, store_admin view, customer apply code once, platform_admin full via before; store_id/customer_id never trusted from client | Accepted |
| D-080 | 2026-07-20 | CustomerReward is store+user scoped; types trial_extension/feature_access/rule_allowance/informational_reward; statuses active/consumed/expired/cancelled; idempotent by source_type+source_id | Accepted |
| D-081 | 2026-07-20 | Internal notifications: Laravel database channel only; trusted NotificationDispatcher; safe allow-listed payload; no email/SMS/Telegram/push | Accepted |
| D-082 | 2026-07-20 | Notification dispatch uses DB::afterCommit + swallowed failures so business txs never roll back; users may only read/mark their own notifications | Accepted |
| D-083 | 2026-07-20 | V1 notification triggers: new order (owner+admins), payment outcomes (payer or owner by purpose), subscription/trial lifecycle (owner), referral rewarded (referrer+referred), digital paid (customer informational) | Accepted |
| D-084 | 2026-07-20 | Customer digital delivery via DigitalDeliveryService only: paid order ownership + digital line item + active digital_delivery entitlement; stream download; uniform 404 deny; no public/signed URLs | Accepted |
| D-085 | 2026-07-20 | Mini App shared renderer keeps one layout; nav includes home/products/cart/orders/downloads/alerts; order payloads expose timeline/payment/shipping/digital eligibility without internal IDs | Accepted |
| D-086 | 2026-07-25 | Variable products use normalized Option → OptionValue → Variant (not flat option1/2/3 columns) | Accepted |
| D-087 | 2026-07-25 | Variant is the purchasable unit for `product_structure = variable`; simple products remain purchasable by `product_id` only (`variant_id = null`) | Accepted |
| D-088 | 2026-07-25 | Parent product keeps lifecycle, media gallery, digital files, category, type, `requires_shipping`; variants do not duplicate those | Accepted |
| D-089 | 2026-07-25 | SKU: simple → `products.sku`; variable → SKUs on variants only and parent `products.sku` must be null; store-scoped uniqueness spans products and variants (service-enforced) | Accepted |
| D-090 | 2026-07-25 | Variant has required `price` + optional `compare_at_price` (integer minor units, parent currency); parent `base_price` for variable is display “from” only — cart/checkout never use parent price for variable lines | Accepted |
| D-091 | 2026-07-25 | For variable products, `stock_mode` + `stock_quantity` live on variant; parent stock ignored when structure is variable; simple stock stays on product; modes finite/unlimited/manual | Accepted |
| D-092 | 2026-07-25 | V1 images stay product-level only; no variant-owned images in Phase 10 | Accepted |
| D-093 | 2026-07-25 | Weight out of V1 / Phase 10 — shipping is not weight-based (D-073); no weight columns | Accepted |
| D-094 | 2026-07-25 | Barcode out of V1 / Phase 10; no barcode columns | Accepted |
| D-095 | 2026-07-25 | Product keeps `ProductStatus`; variant uses `VariantStatus` active\|disabled; storefront sells only published product + active variant (stock rules apply) | Accepted |
| D-096 | 2026-07-25 | Variable product may publish only if ≥1 active variant exists | Accepted |
| D-097 | 2026-07-25 | Cart identity: simple → `(cart_id, product_id)` with `variant_id` null; variable → `(cart_id, variant_id)` with non-null `variant_id` (product_id denormalized) — cart schema deferred to later phase | Accepted |
| D-098 | 2026-07-25 | Order snapshot: keep product fields; add nullable `variant_id`, `variant_sku`, `variant_options` JSON `[{name,value},…]` — order schema deferred to later phase | Accepted |
| D-099 | 2026-07-25 | Enforce M16 `product.max_variants_per_product`; V1 hard service cap max 3 options per product | Accepted |
| D-100 | 2026-07-25 | Digital files remain product-scoped (shared across all variants of that product) | Accepted |
| D-101 | 2026-07-25 | All variant writes via trusted catalog/variant services only; no client `store_id`; every variant-domain row is store-scoped | Accepted |
