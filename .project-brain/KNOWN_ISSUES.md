# Known Issues

Recorded at **Aura V1.0** release (Phase A6, 2026-07-25).  
Minor items only — none block CONDITIONAL GO.

## Minor

1. **Free shipping still asks for address**  
   Owner Settings `free_shipping` sets `requires_customer_address=true` (unlike test helper defaults). Mini App checkout shows address fields. Prefer `local_pickup` if no address is desired.

2. **OwnerLayout not universal**  
   Some linked store pages (Templates / Features / Entitlements / etc.) still use `AuthenticatedLayout` while the sidebar OwnerLayout links to them. Cosmetic only.

3. **Scope doc vs shipped payment**  
   `.project-brain/V1_SCOPE.md` still mentions online gateway as in-scope aspirationally. **Shipped V1.0 production path is card-to-card only** (see `.project-brain/releases/AURA_V1_RELEASE.md`). Online gateway is stubbed via `UnavailablePaymentGateway`.

4. **No SoftDeletes**  
   Destructive deletes are permanent where implemented.

5. **Telegram live path**  
   CI covers connect/webhook/menu with `Http::fake` and signed initData; real BotFather + HTTPS webhook must be verified on staging/production.

6. **Checklist auto-hide**  
   Setup checklist remains visible when complete; auto-dismiss deferred to Phase B.

## Resolved in A6 (was Critical)

- Online gateway appeared selectable while production gateway always fails → hidden/disabled for V1.0 production surfaces.
