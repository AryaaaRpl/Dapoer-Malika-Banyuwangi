# PHASE 06.5.3 — GALLERY & CART RULES REMEDIATION REPORT

**Project:** Dapoer Malika Banyuwangi  
**Date:** 2026-12-07  
**Mode:** Documentation Only (Zero application code, migrations, models, controllers, routes, tests, or runtime changes)  
**Verdict:** **PASS WITH CONDITIONS**

---

## 1. Findings Addressed

This phase remediated two findings from `docs/audits/PHASE-06.5.1-INDEPENDENT-DOCUMENTATION-AUDIT.md`:
1. **`AUD-P65-003` (Medium) — Gallery Primary Image Behavior:** Eliminated the conflicting primary-deletion fallback, established deterministic tie-breaking (`sort_order ASC, id ASC`), defined the `Published` product image invariant (`>= 1` image), prohibited silent primary replacement on upload/reorder, and specified per-product serialization inside `DB::transaction()` + `DB::afterCommit()` file cleanup.
2. **`AUD-P65-006` (Low) — Cart Behavior:** Defined duplicate product line merging (subject to pending `OQ-016` quantity bounds), mandatory revalidation on both cart rendering and checkout using the Phase 06.5.2 canonical public visibility predicate, server-derived price-change surfacing, cart retention after WhatsApp `wa.me` redirect, and empty-cart checkout prohibition.

---

## 2. Documents Modified & Created

### Modified
- `docs/requirements/SRS.md` (`FR-015`, `FR-020`)
- `docs/requirements/SRS-CHANGELOG.md` (added Phase 06.5.3 log `P653-001`, `P653-002`)
- `docs/architecture/SYSTEM-ARCHITECTURE.md` (`§4.2` Cart & Checkout module boundary)
- `docs/architecture/adr/ADR-008-product-image-gallery-architecture.md` *(located actual filename; did not create duplicate `ADR-008-product-image-gallery.md`)*
- `docs/architecture/adr/ADR-009-session-based-shopping-cart.md`
- `docs/database/DATABASE-DESIGN.md` (`§4` Product and Image Modeling)

### Created
- `docs/engineering/PHASE-06.5.3-REMEDIATION-REPORT.md` (this report)

*(No previous audit reports or unrelated ADRs were modified, and no `PENDING BUSINESS CONFIRMATION` statuses were altered.)*

---

## 3. Gallery Invariants & Deletion Behavior (`AUD-P65-003`)

- **Cardinality & Publication Invariants:**
  - A product may have `0..N` gallery images and **at most one** primary image (`primary_product_id` virtual unique constraint).
  - A `Published` product **must** have at least one image; a `Draft` product may temporarily have no image.
- **Upload & Reordering Rules:**
  - Uploading a new image does **not** automatically replace the existing primary image unless an explicit primary-selection operation is requested.
  - Reordering via `sort_order` must never create multiple primary images.
  - Preserves Laravel `Storage` abstraction (`ADR-004`) and never trusts browser-supplied filesystem paths.
- **Deletion Rules:**
  - Deleting a non-primary image leaves the primary image unchanged.
  - Deleting the primary image when other images remain: atomically selects the remaining image with smallest `sort_order` (tie-broken by smallest `id`: `ORDER BY sort_order ASC, id ASC`), promotes it to primary, and deletes the target row inside `DB::transaction()`.
  - Deleting the last remaining image of a `Published` product: rejected safely (`422`); the product must be unpublished (`Draft`) first.
  - Physical file deletion runs inside `DB::afterCommit()`, preventing orphan files and broken DB references.
- **Concurrency:** Primary selection, deletion, and promotion must serialize per product (e.g., locking the parent `products` row via `lockForUpdate()` inside `DB::transaction()`); database-specific locking behavior requires later MySQL integration verification (`OQ-008`).

---

## 4. Cart Behavior & Revalidation Rules (`AUD-P65-006`)

- **Duplicate Product Additions:** Adding the same `product_id` merges into the existing cart line (increasing its quantity rather than creating duplicate lines), applying the pending `OQ-016` quantity bounds (no arbitrary max quantity invented).
- **Quantity & Empty Cart:** Quantity must be a positive integer (`>= 1`). Removing the last line produces an empty cart state; WhatsApp checkout is unavailable/rejected when the cart is empty.
- **Revalidation (Render & Checkout):** Every cart line is revalidated on **both** cart rendering and WhatsApp checkout (`POST`) using the Phase 06.5.2 canonical public visibility predicate (`is_published = true`, `is_available = true`, `archived_at IS NULL`, `deleted_at IS NULL`, `categories.is_active = true`) and authoritative DB prices.
- **Price Changes & Ineligible Items:** Client-submitted prices/subtotals/totals are never trusted (`BR-003`). Updated DB prices are used at checkout and surfaced to the customer before proceeding to WhatsApp. Ineligible items are never silently included in checkout—the line is marked unavailable or requires removal with an explanation, and totals are recalculated for eligible items.
- **Cart Retention After Handoff:** Generating/opening a `wa.me` link does **not** automatically clear the session cart; contents remain until explicitly cleared or removed. No order or payment records are created, and message delivery or order completion is never claimed as confirmed.

---

## 5. Validation Evidence

- Verified via `Select-String` that the ambiguous fallback `"designate another primary"` no longer appears in `SRS.md`, `ADR-008-product-image-gallery-architecture.md`, or `ADR-009-session-based-shopping-cart.md`.
- Verified via filesystem timestamp check that zero files in `app/`, `config/`, `database/`, `resources/`, `routes/`, or `tests/` were modified during Phase 06.5.3.
- Verified all 11 Phase 06.5.3 validation checklist items across `SRS.md`, `ADR-008`, `ADR-009`, `SYSTEM-ARCHITECTURE.md`, and `DATABASE-DESIGN.md`.

---

## 6. Remaining Technical & Business Conditions

- **Pending Business Confirmations (`BUSINESS-DECISION-REGISTER.md`):** `OQ-002` (gallery), `OQ-009` (multi-product cart), `OQ-016` (max order quantity / `customer_name` length), plus `OQ-001`, `OQ-003`–`OQ-008`, `OQ-010`–`OQ-015` remain `PENDING BUSINESS CONFIRMATION` (or `PENDING TECHNICAL DECISION` for `OQ-013`).
- **Remaining Phase 06.5.1 Audit Items:** `AUD-P65-004` (cross-document drift in `SYSTEM-ARCHITECTURE.md` `§5.3`/`§5.5`/`§9`, `DATABASE-DESIGN.md` `§8`, `BUSINESS-DECISION-REGISTER.md` `§6`), `AUD-P65-005` (`WhatsAppLinkGenerator` multi-item extension contract), and `AUD-P65-007` (live MySQL 8.0+ generated-column & `FOR UPDATE` verification).

---

## 7. Verdict

**PASS WITH CONDITIONS**

`AUD-P65-003` and `AUD-P65-006` are resolved with deterministic, consistent rules across `SRS.md`, `SRS-CHANGELOG.md`, `SYSTEM-ARCHITECTURE.md`, `ADR-008`, `ADR-009`, and `DATABASE-DESIGN.md`. Advancing to subsequent phases remains conditioned on resolving remaining synchronization/contract items (`AUD-P65-004`, `AUD-P65-005`), obtaining Business Owner confirmation on open `OQ-*` items (or explicit sponsor authorization), and later MySQL 8.0+ runtime verification.
