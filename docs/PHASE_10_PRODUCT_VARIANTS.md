# Phase 10 — Product Variants

Variable products for Aura V1: normalized options/values/variants, Owner CRUD, cart/checkout snapshots, and Mini App option selection. Simple products remain unchanged.

## Architecture

```
Owner Panel (Inertia)
  └─ OwnerVariantManager → OwnerProductVariantController
                              └─ ProductVariantService (writes + auth)
                                    └─ product_options / values / variants / pivot

Catalog publish
  └─ ProductCatalogService::publish
        └─ assertVariablePublishReady (≥1 active variant)

Mini App storefront
  └─ StorefrontCatalogService (safe payload)
        ├─ list: from-price (min active variant), no variant list
        └─ detail: options + active variants only
  └─ Product.tsx selector → resolve variant_id
  └─ MiniAppCartController → assertPurchasable + CartService::addItem

Commerce
  └─ CartService (merge by variant_id; price/stock from variant)
  └─ OrderService (snapshot variant_id / variant_sku / variant_options; stock on variant)
```

| Layer | Responsibility |
|-------|----------------|
| **10.1 Decisions** | D-086–D-101 in `.project-brain/DECISIONS.md` |
| **10.2 Domain** | Migrations, models, `ProductVariantService`, Owner JSON/HTTP APIs |
| **10.3 Owner UI** | `OwnerVariantManager` on product edit |
| **10.4 Cart/Order** | `cart_items.variant_id`, order snapshots + stock |
| **10.5 Mini App** | Payload, selectors, add-to-cart, cart display |
| **10.6 QA** | Audit, bugfixes, this document |

## Database

### `product_options`
- FK `store_id` → stores **cascade**
- FK `product_id` → products **cascade**
- Unique `(product_id, name)`
- Index `(store_id, product_id)`

### `product_option_values`
- FK `store_id` → stores **cascade**
- FK `product_option_id` → product_options **cascade**
- Unique `(product_option_id, value)`
- Index `(store_id, product_option_id)`

### `product_variants`
- FK `store_id` → stores **cascade**
- FK `product_id` → products **cascade**
- Nullable `sku`; unique `(store_id, sku)` (multiple NULL SKUs allowed by engine)
- `price` required; `compare_at_price` nullable; `currency` required
- `stock_mode` / `stock_quantity` / `status` (`active`\|`disabled`) / `sort_order`
- Indexes `(store_id, product_id, status)`, `(product_id, sort_order)`

### `product_variant_option_values`
- FK variant **cascade**; FK option value **restrict** (blocks deleting values in use)
- Unique `(product_variant_id, product_option_value_id)`

### Cart / order (Phase 10.4)
- `cart_items.variant_id` nullable FK → product_variants **restrict**
- Unique identity: SQLite partial uniques; MySQL `UNIQUE(cart_id, variant_id)` + service merge for simple (`variant_id` NULL)
- `order_items.variant_id` nullable FK **nullOnDelete**; `variant_sku`; `variant_options` JSON

Migration order: `2026_07_25_000100` tables → `2026_07_25_000200` cart/order columns.

## Entities & relations

```
Product (structure: simple|variable)
  ├─ hasMany ProductOption → hasMany ProductOptionValue
  └─ hasMany ProductVariant ←→ ProductOptionValue (pivot)
```

- Parent owns lifecycle, gallery, digital files, category, type, shipping flag (D-088, D-100).
- Variant is the purchasable unit when structure is variable (D-087).

## Business rules

### Options / values / variants
- Options/values/variants only on `product_structure = variable`.
- Max **3 options** per product (hard service cap, D-099).
- M16 `product.max_variants_per_product` enforced on create.
- Each variant must include **exactly one value per option**; combination unique per product.
- Values/options used by variants cannot be deleted (restrict + service checks).

### VariantStatus
- `active` \| `disabled`
- Storefront sells only **published** parent + **active** variant (and stock rules).
- Published variable products cannot disable/delete the last active variant.

### Publish rules (D-096)
- Variable publish requires ≥1 active variant.
- Simple publish unchanged.

### SKU rules (D-089)
- Simple: SKU on `products.sku`.
- Variable: parent SKU forced `null`; SKUs on variants.
- Store-scoped uniqueness across products **and** variants (service + DB unique on variants).

### Stock rules (D-091)
- Variable: stock on variant; parent stock ignored for purchase.
- Simple: stock on product.
- Modes: `finite` / `unlimited` / `manual` (finite & manual validated against quantity; unlimited clears quantity; decrement/restore only for finite).

### Currency (D-090)
- Variant currency must match parent; price in integer minor units.
- Cart/checkout never use parent `base_price` for variable lines.

### Structure switching
- Simple → variable: clears parent SKU.
- Variable → simple: blocked while any options/variants remain.

## Mini App flow

1. Catalog list: variable products with ≥1 active variant; `price_is_from` + min active price; variants not listed.
2. Product detail: options (ordered) + active variants (`option_value_ids`, price, stock, sku).
3. User selects one value per option (no auto-select).
4. Impossible values disabled relative to current selection; changing an option clears conflicting *other* selections.
5. Complete valid selection → resolve exact variant → enable Add to Cart.
6. POST `product_id` + `variant_id` (+ quantity). Backend is source of truth.

## Cart flow

- Simple: `(cart_id, product_id)`, `variant_id` null.
- Variable: requires `variant_id`; merge same variant; different variants = separate lines.
- Unit price snapshotted from variant at add time; stock checked, not decremented until checkout.
- Cart payload includes `variant_options` (from loaded relations) and `variant_sku`.

## Checkout flow

- Re-locks product/variant; price from variant; snapshots `variant_id`, `variant_sku`, `variant_options`.
- Decrements finite **variant** stock; cancel restores variant stock.
- `product_sku` on variable lines mirrors variant SKU when parent SKU is null (display continuity).

## Backward compatibility

- Simple create/publish/cart/checkout/Mini App paths unchanged.
- Existing simple cart uniqueness behavior preserved via service (+ SQLite partial index).
- No variant images, weight, or barcode (D-092–D-094).

## Security

- No client `store_id`; all writes via trusted services + Gate `manageVariants`.
- Option/value/variant must belong to the same product and store.
- Storefront payloads tenant-scoped; inactive variants omitted from purchasable payload.
- CSRF on existing Mini App / Owner routes; mass-assignment requests strip `store_id`.

## Performance notes

- Catalog list eager-loads active variants to compute from-price (variants not serialized).
- Detail loads options.values + active variants with optionValues.
- Cart loads `items.variant.optionValues.option`.
- Catalog `price_asc` / `price_desc` still order by parent `products.base_price` (see limitations).

## Testing

| Suite | Focus |
|-------|--------|
| `ProductVariantDomainTest` | Options/values/variants, M16, SKU, publish, auth, structure |
| `VariantCartOrderTest` | Cart merge, stock, checkout snapshot, cancel restore, simple regression |
| `MiniAppVariableProductTest` | Storefront payload, from-price, add-to-cart contracts, isolation |
| `OwnerProductManagementTest` | Edit includes `variantConfiguration` |

Run: `php artisan test` and `npm run build`.

## Known limitations

1. **No variant images / weight / barcode** (deferred by decisions).
2. **Catalog price sort** uses parent `base_price`, not live min variant price (display “from” price is correct).
3. **MySQL** cart uniqueness for simple lines (`variant_id` NULL) relies on service merge, not a partial unique index.
4. **Backend validation messages** for variants are English; Mini App selection UX strings are FA/EN.
5. **Digital files** are product-scoped (shared across variants).
6. **Owner / Mini App** do not auto-generate all combinatorial variants; owners create variants explicitly.
