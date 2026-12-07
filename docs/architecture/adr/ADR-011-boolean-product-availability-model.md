# ADR-011: Boolean Product Availability Model

**Status:** Proposed — Developer Engineering Decision (Pending Business Owner Confirmation on `OQ-003`)  
**Date:** 2026-12-07  
**Related Requirement IDs:** `FR-004`, `FR-005`, `FR-020`, `BR-001`, `BR-005`, `OQ-003`

## Context
All customer payments and order confirmations occur externally via WhatsApp (`BR-001`, `ADR-006`). The web application cannot know whether a customer who opened a `wa.me` link actually sent the message or paid. Using numeric stock with automatic decrement would cause phantom stock depletion from abandoned chats, while manual-only numeric stock adds administrative overhead.

## Decision
Adopt a **boolean availability model** (`products.is_available`, `TINYINT(1)`) as the engineering baseline:
- `is_available = true` allows adding to cart (`FR-020`) and WhatsApp `order` checkout (`FR-005`).
- `is_available = false` displays an unavailable indicator, disables `order`/add-to-cart, and routes customers to `availability_inquiry`.
- **Strict Separation:** `is_available` is independent of `is_published`, `archived_at`, and `deleted_at`. An unavailable published product remains visible (`200`) in the catalog and detail page and is never treated as deleted (`404`).
- **No Numeric Inventory:** Do not add `stock_quantity` or any stock deduction/reservation logic.

## Alternatives Considered
1. **Numeric `stock_quantity` with auto-decrement on `wa.me` click:** Rejected. Vulnerable to phantom stock depletion from abandoned WhatsApp chats or spam clicks.
2. **Numeric `stock_quantity` with manual admin updates:** Deferred unless Business Owner explicitly requires exact unit counters in `OQ-003`.

## Consequences
- **Positive:** Simple admin toggle; eliminates stock-sync drift and phantom depletion; keeps schema and cart validation clean.
- **Negative / Trade-offs:** Cannot display exact remaining unit counts (e.g., "Sisa 3 box") on the storefront.

## Risks
- **Business Owner later requests daily quota counters (`OQ-003`):** Mitigated because `stock_quantity` can be added in a future migration if confirmed, though it would require explicit manual stock workflow definition.
