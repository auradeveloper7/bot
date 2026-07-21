# Architecture — Aura V1

Status: **Foundation ready** — Laravel 12 + Inertia/React/TS scaffold in repo root (TASK-003). Domain modules not implemented yet.

Product: Aura — Telegram-native SaaS shop builder.  
Authority: aligned with `V1_SCOPE.md` and `DECISIONS.md`.

### Chosen stack (D-010)

| Layer | Choice |
|-------|--------|
| Backend | Laravel 12 (**PHP ^8.3** required; see D-012) |
| Frontend | React + TypeScript + Inertia.js + Tailwind CSS + Vite |
| Auth scaffold | Laravel Breeze (React + TypeScript) |
| Database (target) | PostgreSQL |
| Cache / queue / session (target) | Redis |
| Health | `GET /health` → safe JSON |

---

## 1. System context

```text
Telegram (Bot API + Mini App WebApp)
        │
        ▼
┌─────────────────── Aura Platform ───────────────────┐
│  Edge: Webhook / Mini App API / Admin APIs           │
│  Core modules (see §3)                               │
│  Persistence: relational DB by domain (§4)           │
└──────────────────────────────────────────────────────┘
        │
        ├── Payment gateways (online)
        └── Card-to-card (manual verify flow)
```

**Actors**

| Actor | Primary surface |
|-------|-----------------|
| Super Admin | Platform admin panel |
| Shop Owner (seller) | Owner panel (+ Telegram where notified) |
| Shop Customer | Telegram Mini App only |

**V1 hard constraints**

- One seller account → one shop → one bot token
- Shop UX only inside Telegram Mini App
- Templates = appearance only; capabilities unlock behavior independently
- Out of V1: ad network, standalone web shop, custom domain, native mobile app, AI, third-party plugins

---

## 2. Logical layers

| Layer | Responsibility |
|-------|----------------|
| **Presentation** | Super-admin UI, shop-owner UI, Mini App (customer) UI |
| **API / Edge** | Auth, Telegram webhook, Mini App init-data validation, panel APIs |
| **Application** | Use-cases / orchestrations per module |
| **Domain** | Business rules, limits, capability checks |
| **Infrastructure** | DB, file storage, payment providers, Telegram client, queues/jobs |

Presentation must not bypass capability/limits checks in Domain.

---

## 2A. Business Rules Architecture (M16) — V1

Authority: this section + `V1_SCOPE.md`. Design only (TASK-004); no application code here.

### 2A.1 Principles

1. **Everything listed is Platform-configurable** unless marked *Hard Constraint* (product invariants that Platform Admin cannot disable).
2. **Never Pay Twice** — do not invent parallel systems. Limits/rules **read** state from owning modules; they do not re-implement billing, entitlements, catalog, or i18n.
3. **One evaluator** — M16 is the single gate for numeric/boolean/policy checks. Other modules call M16; they do not each invent ad-hoc quota logic.
4. **Effective limit** = platform default → plan overlay (M12) → capability overlay (M14) → optional shop override **only where Platform Admin allows overrides**.
5. **Fail closed** on missing definition for a required check; deny with a stable reason code.
6. **V1 only** — no hooks reserved for out-of-scope products (ads, web shop, custom domain, native app, AI, third-party plugins).

### 2A.2 Rule model (conceptual)

| Concept | Meaning |
|---------|---------|
| **RuleGroup** | Named set of related rules (e.g. `subscription`, `product_limits`) |
| **RuleDefinition** | Key, type, unit, default, allowed range, scope, owning module for counters |
| **RuleBinding** | Concrete value at platform / plan / capability / shop layer |
| **EvaluationContext** | Actor, shop, plan, entitlements, resource being changed |
| **Decision** | `allow` \| `deny` + reason code + effective limit + current usage |

**Value types (V1):** `boolean`, `integer`, `decimal`, `enum`, `duration` (seconds/days), `list` (allowed codes, e.g. currency ISO).

**Scopes:** `platform` | `plan` | `capability` | `shop` | `customer` (shop-customer, where applicable).

### 2A.3 Hard constraints (not disableable)

| Key | Rule | Enforced with |
|-----|------|----------------|
| `tenancy.shops_per_seller` | Exactly **1** | M02 (M16 asserts) |
| `tenancy.bots_per_shop` | Exactly **1** | M02 / M03 |
| `surface.shop_channel` | Telegram Mini App **only** | M03 / M20 |
| `templates.grant_capabilities` | Templates **never** grant capabilities | M10 + M14 |

### 2A.4 Reusable rule groups & definitions

Counters and entities always live in the **Owner module**. M16 only evaluates.

#### Group `subscription` — Owner: M12

| Key | Type | Configurable meaning |
|-----|------|----------------------|
| `subscription.plans_enabled` | list | Which base plans exist / are sellable |
| `subscription.default_plan` | enum | Plan assigned after signup/trial end |
| `subscription.grace_days` | integer | Days after expiry before shop lock |
| `subscription.lock_on_expire` | boolean | Block owner mutations when expired |
| `subscription.features_matrix` | map→boolean | Which console areas require active sub |

#### Group `trial` — Owner: M12

| Key | Type | Configurable meaning |
|-----|------|----------------------|
| `trial.enabled` | boolean | Trial available |
| `trial.duration_days` | integer | Trial length |
| `trial.one_per_seller` | boolean | Single trial per seller account |
| `trial.require_payment_method` | boolean | Card-on-file before trial (if gateway supports) |
| `trial.convert_plan` | enum | Plan after trial without paid convert |
| `trial.capability_pack` | enum/list | Entitlements during trial (via M14 ids) |

#### Group `referral` — Owner: M13 (rewards settle via M12/M14)

| Key | Type | Configurable meaning |
|-----|------|----------------------|
| `referral.enabled` | boolean | Two-sided referral on/off |
| `referral.both_sides` | boolean | Must stay two-sided when enabled (V1) |
| `referral.attribution_window_days` | integer | Cookie/Telegram deep-link window |
| `referral.reward_referrer` | enum+amount | Reward type: subscription credit / capability gift / consumable |
| `referral.reward_referee` | enum+amount | Mirror configurable reward |
| `referral.max_rewards_per_seller` | integer | Cap abuse |
| `referral.self_referral_blocked` | boolean | Block self |

#### Group `product_limits` — Owner: M04 (counts)

| Key | Type | Configurable meaning |
|-----|------|----------------------|
| `product.max_products` | integer | Per shop |
| `product.max_variants_per_product` | integer | |
| `product.physical_enabled` | boolean | |
| `product.digital_enabled` | boolean | |
| `product.max_categories` | integer | |

#### Group `file_limits` — Owner: M04 digital assets

| Key | Type | Configurable meaning |
|-----|------|----------------------|
| `file.max_files_per_digital_product` | integer | |
| `file.max_size_mb` | integer | Per file |
| `file.max_total_storage_mb` | integer | Per shop |
| `file.allowed_mime_types` | list | |

#### Group `language_limits` — Owner: M11

| Key | Type | Configurable meaning |
|-----|------|----------------------|
| `i18n.max_languages_per_shop` | integer | |
| `i18n.platform_language_catalog` | list | Languages Platform allows |
| `i18n.default_language` | enum | Platform default |

#### Group `currency_limits` — Owner: M11

| Key | Type | Configurable meaning |
|-----|------|----------------------|
| `money.max_currencies_per_shop` | integer | |
| `money.platform_currency_catalog` | list | |
| `money.default_currency` | enum | |
| `money.fx_mode` | enum | V1: `display_only` (no live FX engine) |

#### Group `store_limits` — Owner: M02

| Key | Type | Configurable meaning |
|-----|------|----------------------|
| `store.max_staff_users` | integer | Extra owner-console users if any in V1 |
| `store.status_values` | list | active / suspended / closed |
| `store.suspend_blocks_checkout` | boolean | |
| `store.demo_mode_enabled` | boolean | Platform demo shop policy |

#### Group `payment_rules` — Owner: M09 (shop↔customer); M12 untouched

| Key | Type | Configurable meaning |
|-----|------|----------------------|
| `pay.card_to_card_enabled` | boolean | Platform allow method |
| `pay.online_gateway_enabled` | boolean | |
| `pay.methods_per_shop_max` | integer | |
| `pay.manual_confirm_sla_hours` | integer | Card-to-card review window |
| `pay.auto_cancel_unpaid_minutes` | integer | |
| `pay.min_order_amount` | decimal | Per currency optional |
| `pay.max_order_amount` | decimal | |

#### Group `shipping_rules` — Owner: M08

| Key | Type | Configurable meaning |
|-----|------|----------------------|
| `ship.enabled` | boolean | |
| `ship.max_methods_per_shop` | integer | |
| `ship.require_for_physical` | boolean | |
| `ship.digital_skip` | boolean | Auto-skip shipping for digital-only carts |
| `ship.zones_max` | integer | |

#### Group `marketplace_rules` — Owner: M14

| Key | Type | Configurable meaning |
|-----|------|----------------------|
| `mkt.price_types` | list | free / monthly / permanent / consumable / gift |
| `mkt.packages_enabled` | boolean | |
| `mkt.gift_enabled` | boolean | |
| `mkt.consumable_enabled` | boolean | |
| `mkt.max_active_entitlements` | integer | Soft cap per shop if needed |
| `mkt.stacking_policy` | enum | how plan + package limits merge (`min` / `max` / `sum` — Platform picks one V1 policy) |

#### Group `feature_rules` — Owner: M14 + M15 (+ M17 for requests only)

| Key | Type | Configurable meaning |
|-----|------|----------------------|
| `feature.capability_required_map` | map | Console/action → capability key |
| `feature.wizard_required` | boolean | Block use until wizard completed |
| `feature.request_center_enabled` | boolean | M17 on/off |
| `feature.request_max_open_per_actor` | integer | |

#### Group `template_rules` — Owner: M10 (appearance only)

| Key | Type | Configurable meaning |
|-----|------|----------------------|
| `template.catalog` | list | Templates Platform publishes |
| `template.max_active_per_shop` | integer | V1 typically 1 active |
| `template.demo_template_id` | enum | Full demo binding |
| `template.cannot_unlock_capabilities` | boolean | Hard true |

#### Group `customer_limits` — Owner: M01/M07 (as applicable)

| Key | Type | Configurable meaning |
|-----|------|----------------------|
| `customer.max_open_orders` | integer | Per shop-customer |
| `customer.max_addresses` | integer | |
| `customer.checkout_rate_per_hour` | integer | Abuse guard |

#### Group `business_policies` — cross-cutting (M16 + owners)

| Key | Type | Configurable meaning |
|-----|------|----------------------|
| `policy.inventory_modes` | list | manual / automatic / unlimited allowed |
| `policy.order_statuses` | list | Allowed lifecycle states |
| `policy.refund_window_days` | integer | Policy flag only; execution in M09/M07 |
| `policy.tax_display_mode` | enum | V1 display policy if needed |
| `policy.content_moderation_hold` | boolean | Platform can freeze storefront |

### 2A.5 Never Pay Twice — reuse map

| Need | Reuse | Do **not** build |
|------|-------|------------------|
| Plan / trial / grace | M12 | Second subscription engine inside M16 |
| Capability unlock & prices | M14 / M15 | Feature flags disconnected from marketplace |
| Language / currency catalogs | M11 | Duplicate locale tables in rules |
| Product / file counts | M04 | Shadow catalog in rules |
| Shipping methods | M08 | Parallel ship rules store |
| Shop payment methods | M09 | Mixing with M12 platform charges |
| Template list | M10 | Capability grants via themes |
| Referral rewards that grant time/features | M13 → writes M12 credit or M14 entitlement | Separate wallet product in V1 |
| Auth / roles | M01 | Per-rule ACL system |

M16 stores **definitions + bindings + evaluation**; usage counters are queries/APIs on owner modules.

### 2A.6 Module relationships (rules)

```text
M18 Admin Console ──configures──► M16 bindings (platform/plan/capability defaults)
M12 Plan state ──────────────────► M16 (overlay inputs)
M14 Entitlements ────────────────► M16 (overlay inputs)
M02 Shop ────────────────────────► M16 (shop scope + optional overrides)
M04..M11, M13, M07, M09 ─check──► M16.evaluate(key, context)
M16 ─reads usage───────────────► owner module APIs (Never Pay Twice)
M19 Owner Console ─sees limits──► M16 (read effective); overrides only if allowed
M20 Mini App ─checkout guards──► M16 (read)
```

**Dependency rule:** Owner modules depend on M16 for checks; M16 depends on M02 + M14 for context, and **read-only** on owners for usage. No owner may write rule bindings except via Admin (or allowed owner override keys).

### 2A.7 Platform Admin must configure (M18)

Platform Admin (super-admin) is the **source of truth** for:

- All RuleDefinitions (enable/disable keys for V1 surface)
- Platform defaults and allowed ranges
- Plan ↔ limit overlays (with M12 plans)
- Capability ↔ limit overlays (with M14)
- Which keys shops may override
- Hard-constraint acknowledgements (display-only; not editable values)
- Trial / referral / marketplace / payment-method platform switches
- Language & currency catalogs
- Template catalog & demo binding
- Stacking policy for limits
- Feature Request Center policy

Shop Owner may configure **only** override-enabled keys and shop-local method/content within those caps (shipping methods, payment receipts, etc.) — never platform catalogs or hard constraints.

### 2A.8 Evaluation order (V1)

1. Hard constraints  
2. Platform binding  
3. Plan overlay (M12)  
4. Capability overlays (M14) merged per `mkt.stacking_policy`  
5. Shop override (if permitted)  
6. Compare usage from owner module → allow/deny  

### 2A.9 `rules` database domain (conceptual)

Extends §4: `rule_groups`, `rule_definitions`, `rule_bindings` (layer, subject_id, key, value), optional `rule_evaluation_logs`. No duplicate copies of products, plans, or files.

---

## 3. System modules (boundaries)

Each module owns its use-cases and primary tables. Cross-module calls go through explicit application APIs (no silent DB coupling).

| ID | Module | Owns | Does not own |
|----|--------|------|--------------|
| M01 | **Identity & Access** | Users, roles (super-admin / owner / customer), sessions, Telegram identity link | Shop catalog, billing |
| M02 | **Tenancy (Shop)** | Shop profile, owner↔shop (1:1), single bot token binding, shop status | Products, payments |
| M03 | **Telegram Integration** | Bot webhook, Mini App bootstrap, init-data verify, outbound bot messages | Catalog UI templates content |
| M04 | **Catalog** | Products (physical/digital), variants, digital multi-files, categories | Inventory policy engine beyond stock fields |
| M05 | **Inventory** | Stock modes: manual / automatic / unlimited; adjustments | Order payment |
| M06 | **Cart & Checkout** | Cart, checkout draft, address/shipping selection hooks | Final payment capture |
| M07 | **Orders** | Order lifecycle, line items, fulfillment state | Gateway credentials |
| M08 | **Shipping** | Shipping methods/rules per shop, shipment records | Product media |
| M09 | **Payments** | Card-to-card flows, online gateway charges, payment status | Subscription SaaS billing |
| M10 | **Storefront & Templates** | Template selection, theme tokens, demo storefront rendering | Capability entitlements |
| M11 | **i18n & Currency** | Enabled languages/currencies, shop locale/money display config | FX market rates engine (V1: configurable lists + shop defaults only) |
| M12 | **Platform Billing** | Base subscription, configurable trial, shop plan state | Capability one-off purchases detail beyond entitlement write |
| M13 | **Referral** | Two-sided referral codes, attribution, rewards hooks | Full wallet unless required by reward type |
| M14 | **Capability Marketplace** | Capabilities, packages, price types (free/monthly/permanent/consumable/gift), purchase/entitle | Template HTML |
| M15 | **Capability Wizard** | Per-capability setup wizards & saved configs | Core catalog schema |
| M16 | **Limits & Business Rules** | Configurable platform/shop limits and rule evaluation | Ad-hoc UI copy |
| M17 | **Feature Request Center** | Submit/track feature requests (actors → platform) | Roadmap execution |
| M18 | **Admin Console** | Super-admin operations over platform entities | Customer Mini App chrome |
| M19 | **Owner Console** | Shop-owner operations for one shop | Platform-wide settings |
| M20 | **Customer Mini App** | Customer shopping UX shell composing storefront modules | Owner billing |

**Appearance vs capability**

- **M10** never grants features.
- **M14/M15/M16** gate behavior; storefront only reflects what is entitled and configured.

---

## 4. Database domains

Logical schemas / table groups (single relational database in V1 unless later decided otherwise). Names are domains, not mandatory SQL schema names.

| Domain | Core entities (conceptual) | Primary modules |
|--------|----------------------------|-----------------|
| **identity** | users, credentials/links, roles, sessions | M01 |
| **tenancy** | shops, shop_bot_credentials (one token/shop), shop_settings | M02, M03 |
| **catalog** | products, variants, digital_assets/files, categories | M04 |
| **inventory** | stock_items, stock_movements, inventory_policies | M05 |
| **commerce** | carts, cart_lines, orders, order_lines, shipments | M06–M08 |
| **payments_shop** | payment_methods, payment_intents/transactions (customer→shop) | M09 |
| **storefront** | templates, shop_template_bindings, demo_snapshots | M10 |
| **localization** | languages, currencies, shop_locale_settings | M11 |
| **saas_billing** | plans, subscriptions, trials, invoices (owner→platform) | M12 |
| **referral** | referral_codes, referral_edges, referral_rewards | M13 |
| **capabilities** | capabilities, packages, package_items, entitlements, consumable_balances, wizard_configs | M14, M15 |
| **rules** | limit_definitions, shop/platform rule_bindings, evaluations audit (optional) | M16 |
| **feedback** | feature_requests, feature_request_votes/comments (as needed) | M17 |

**Tenancy rule:** shop-scoped rows carry `shop_id`. Platform-scoped rows do not. Super-admin bypasses shop scope only via Admin Console use-cases.

---

## 5. Module dependencies

Direction: **A → B** means A depends on B (A calls B; B must not depend on A).

```text
M01 Identity
M02 Tenancy → M01
M03 Telegram → M01, M02
M11 i18n/Currency → M02
M16 Limits/Rules → M02, M14
M12 Platform Billing → M01, M02, M16
M13 Referral → M01, M02, M12
M14 Capability Marketplace → M02, M12, M16
M15 Capability Wizard → M14
M10 Templates → M02, M14 (read entitlements only)
M04 Catalog → M02, M14, M16
M05 Inventory → M04, M16
M08 Shipping → M02, M14, M16
M06 Cart/Checkout → M04, M05, M08, M11, M16
M07 Orders → M06, M05, M08
M09 Payments (shop) → M07, M02
M17 Feature Requests → M01
M18 Admin Console → M01..M17 (orchestration only)
M19 Owner Console → M02..M16 (shop-scoped)
M20 Customer Mini App → M03, M10, M04..M09, M11, M14/M16 (read)
```

**Dependency rules**

1. No cycles between M01–M17; consoles (M18–M20) are composition edges only.
2. Catalog/Inventory must not import Payments.
3. Templates must not import Billing write APIs.
4. Shop payments (M09) ≠ platform billing (M12).

---

## 6. Cross-cutting concerns

| Concern | V1 approach |
|---------|-------------|
| AuthN/AuthZ | Telegram identity for Mini App; session/token for panels; role + shop scope checks |
| Secrets | Bot tokens & gateway keys never in git; encrypted/at-rest config store |
| Jobs | Async for webhook fan-out, payment verify, digital delivery, trial expiry |
| Audit | Order/payment/entitlement state changes auditable |
| Demo | Full demo shop composed from Catalog + Templates + sample entitlements |

---

## 7. Explicit non-goals (architecture)

No module boundaries for: ad network, public web storefront, custom domain routing, native apps, AI services, third-party plugin runtime.

---

## 8. Development roadmap (remaining tasks)

Tasks are independent, ≤ one working day, one branch each. File `tasks/TASK-XXX.md` is created when the task is activated—not in bulk ahead of time except as listed on the board when needed.

| Task | Title | Delivers | Depends on |
|------|-------|----------|------------|
| TASK-001 | Project OS bootstrap | Rules + brain | — |
| TASK-002 | Technical architecture | This document + roadmap | TASK-001 |
| TASK-003 | Stack & repo scaffold | Runnable Laravel foundation | TASK-002 |
| TASK-004 | Business Rules Architecture (design) | M16 rule groups & admin config map | TASK-002 |
| TASK-005 | Identity & Access foundation | M01 | TASK-003 |
| TASK-006 | Tenancy + bot token binding | M02 (+ credential vault pattern) | TASK-005 |
| TASK-007 | Telegram webhook + Mini App auth | M03 | TASK-006 |
| TASK-008 | i18n & currency config | M11 | TASK-006 |
| TASK-009 | Limits & business rules engine (core) | M16 implementation of §2A | TASK-006, TASK-004 |
| TASK-010 | Platform billing: plan, trial, subscription | M12 | TASK-009 |
| TASK-011 | Capability marketplace + entitlements | M14 | TASK-010 |
| TASK-012 | Capability setup wizards | M15 | TASK-011 |
| TASK-013 | Referral (two-sided) | M13 | TASK-010 |
| TASK-014 | Templates + demo storefront shell | M10 | TASK-011 |
| TASK-015 | Catalog: products, variants, digital files | M04 | TASK-011, TASK-009 |
| TASK-016 | Inventory modes | M05 | TASK-015 |
| TASK-017 | Shipping | M08 | TASK-011 |
| TASK-018 | Cart & checkout | M06 | TASK-016, TASK-017, TASK-008 |
| TASK-019 | Orders & fulfillment states | M07 | TASK-018 |
| TASK-020 | Shop payments: card-to-card + online gateway | M09 | TASK-019 |
| TASK-021 | Customer Mini App shopping flow | M20 vertical slice | TASK-014, TASK-020 |
| TASK-022 | Owner console (core shop ops) | M19 | TASK-015–020 |
| TASK-023 | Super-admin console (core platform ops) | M18 | TASK-010–013, TASK-018 |
| TASK-024 | Feature Request Center | M17 | TASK-005 |
| TASK-025 | V1 hardening: limits polish, audit, QA pass | Cross-cutting | TASK-021–024 |

**Suggested board policy:** keep only **Active** + **Next** detailed; further IDs stay on this roadmap until promoted.

---

## 9. Open points

- Deployment topology / production process model
- Physical folder rename to `C:\xampp\htdocs\aura` when IDE locks clear
- Wire local/dev PostgreSQL + Redis (`.env.example` is ready; local smoke used SQLite)
- Numeric default values for each rule key (set during M16 implementation / Admin seed — TASK-009)
