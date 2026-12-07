# ADR-010: Product Lifecycle — Archive & Soft Delete

**Status:** Proposed — Developer Engineering Decision (Pending Business Owner Confirmation on `OQ-014`)  
**Date:** 2026-12-07  
**Related Requirement IDs:** `FR-002`, `FR-003`, `FR-014`, `FR-015`, `OQ-014`

## Context
Catalog items may be drafted before launch, temporarily hidden, retired seasonally, or removed by administrators. Conflating "unpublished", "archived", and "deleted" causes ambiguous admin UX, accidental permanent data loss, broken image references, or permanent slug lockouts.

## Decision
Define **four mutually exclusive effective persistent states** on `products` using `is_published`, `archived_at`, and `deleted_at` (with **no** redundant persistent `status` column):
1. **Draft:** `is_published = false`, `archived_at IS NULL`, `deleted_at IS NULL` (not publicly visible).
2. **Published:** `is_published = true`, `archived_at IS NULL`, `deleted_at IS NULL` (publicly visible only when `is_available = true` and `categories.is_active = true`).
3. **Archived:** `archived_at IS NOT NULL`, `deleted_at IS NULL` (retired/seasonal; removed from public visibility without deleting product or images).
4. **Soft Deleted:** `deleted_at IS NOT NULL`, `archived_at IS NULL`, `is_published = false` (moved to trash via Laravel `SoftDeletes`; never simultaneously archived and never publicly visible).

**`Restored` is NOT a persistent state.** `Restore` (`Soft Deleted` → `Draft`) and `Unarchive` (`Archived` → `Draft`) are **state transitions** that clear `deleted_at`/`archived_at` and set `is_published = false` (never automatically publishing).

Additional deterministic rules and invariants:
- **Allowed Transitions:**
  - `Publish`: `Draft` → `Published` (`is_published = true`).
  - `Unpublish`: `Published` → `Draft` (`is_published = false`).
  - `Archive`: `Draft` or `Published` → `Archived` (`archived_at = now()`, `deleted_at IS NULL`).
  - `Unarchive`: `Archived` → `Draft` (`archived_at = NULL`, `is_published = false`).
  - `Soft Delete`: `Draft`, `Published`, or `Archived` → `Soft Deleted` (`deleted_at = now()`, `archived_at = NULL`, `is_published = false`).
  - `Restore`: `Soft Deleted` → `Draft` (`deleted_at = NULL`, `archived_at = NULL`, `is_published = false`), only after verifying `active_slug` uniqueness.
- **No permanent deletion** is exposed in normal CRUD operations or MVP scope.
- **Slug Uniqueness (`active_slug`):** Use a virtual generated nullable column `active_slug` (`CASE WHEN deleted_at IS NULL THEN slug ELSE NULL END`) with `UNIQUE(active_slug)` so slugs are reserved by all non-soft-deleted products (including `Archived`), while soft deletion frees the slug for reuse. Restoring an old product must never overwrite or steal an active slug; any collision fails safely (`422`), preserving the trashed record until the admin explicitly corrects the slug. *(Generated-column behavior and unique constraints require later MySQL 8.0+ verification.)*
- **Image Retention:** `product_images` rows (`ON DELETE RESTRICT` on `products`) and physical storage files are retained across both archive and soft-delete so restoration preserves all images.

## Alternatives Considered
1. **Hard delete only:** Rejected. High risk of accidental irreversible loss of product copy, SEO slugs, and images (`OQ-014`).
2. **Single `status` enum combining publish/archive/delete:** Rejected. Does not integrate natively with Laravel `SoftDeletes` or allow preserving independent `is_published` + `archived_at` + `deleted_at` semantics.

## Consequences
- **Positive:** Zero accidental data/image loss in normal CRUD; clear separation between seasonal retirement (Archive) and removal (Soft Delete); slug reuse supported cleanly.
- **Negative / Trade-offs:** Storage grows gradually over time if many products are soft-deleted without a separate post-MVP purge policy; restore logic must guard against `active_slug` collisions.

## Risks
- **Ambiguous public queries forgetting lifecycle/category filters:** Mitigated by a single canonical `scopePubliclyVisible()` enforcing `is_published = true`, `is_available = true`, `archived_at IS NULL`, `deleted_at IS NULL`, and active category (`categories.is_active = true`) consistently across catalog listing, product detail, category filtering, public search, cart rendering, and WhatsApp checkout validation.
