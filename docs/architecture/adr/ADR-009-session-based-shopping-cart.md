# ADR-009: Session-Based Shopping Cart for MVP

**Status:** Proposed — Developer Engineering Decision (Pending Business Owner Confirmation on `OQ-009`)  
**Date:** 2026-12-07  
**Related Requirement IDs:** `FR-005`, `FR-020`, `BR-001`, `BR-003`, `OOS-001`, `OOS-002`, `OQ-007`, `OQ-009`, `OQ-016`

## Context
The Phase 06.5 engineering baseline adopts multi-product ordering before WhatsApp checkout (`OQ-009`). However, Dapoer Malika Banyuwangi has no customer accounts (`OOS-002`), no payment gateway (`BR-001`, `OOS-001`), and no confirmed requirement for persistent order management (`OQ-007`).

## Decision
Implement the MVP shopping cart using **Laravel HTTP Session storage** rather than database `carts` / `cart_items` / `orders` tables:
- The session stores only `product_id` and validated positive integer `quantity` (`>= 1`) per item, bounded per pending `OQ-016` (do not invent a maximum quantity while `OQ-016` is pending).
- **Duplicate Product Additions:** Adding an already-present `product_id` merges into the existing cart line (increasing its quantity rather than creating duplicate lines), subject to `OQ-016` quantity bounds.
- **Empty Cart:** Removing the last line produces an empty cart state; WhatsApp checkout must be unavailable when the cart is empty.
- **Server-Derived Pricing & Revalidation:** Client-submitted prices, subtotals, or totals are never stored or trusted (`BR-003`). On **both** cart rendering and WhatsApp checkout (`POST`), the server revalidates every line against the Phase 06.5.2 canonical public visibility predicate (`is_published = true`, `is_available = true`, `archived_at IS NULL`, `deleted_at IS NULL`, `categories.is_active = true`) and fetches current authoritative DB prices:
  - If a product's price changed after being added, the server uses the current DB price at checkout, recalculates subtotals and grand total, and makes the updated price visible before the customer proceeds to WhatsApp.
  - If a product is no longer eligible, it is not silently included in checkout; the line is marked unavailable or requires removal with an explanation to the customer, and totals are recalculated for remaining eligible items.
- **Cart Retention After Handoff:** Generating or opening a WhatsApp Click-to-Chat URL (`FR-005`) does **not** automatically clear the session cart. Cart contents are preserved until the customer explicitly clears the cart or removes items. No order or payment records are created, and WhatsApp message delivery or order completion is never claimed as confirmed.

## Alternatives Considered
1. **Database-persisted `carts` and `cart_items` tables:** Rejected for MVP. Adds schema, guest-token/cookie lifecycle, and abandoned-cart pruning complexity without customer accounts (`OOS-002`) or order history (`OQ-007`).
2. **Client-side `localStorage` cart:** Rejected. Complicates SSR Blade rendering (`ADR-002`) and requires syncing client state with server-side validation and CSRF forms.

## Consequences
- **Positive:** Zero new database tables for cart; works natively with Blade SSR (`ADR-002`); eliminates stale-price tampering by always recalculating from DB on the server.
- **Negative / Trade-offs:** Cart contents expire when the user's HTTP session expires or cookies are cleared, and cart abandonment analytics are not persisted.

## Risks
- **Price or availability drift while items sit in session:** Mitigated by mandatory server-side DB revalidation on every cart view and checkout submission.
- **WhatsApp URL length limits with very large carts:** Mitigated by compact `{order_items}` formatting and safe length checks (`FR-012`).
