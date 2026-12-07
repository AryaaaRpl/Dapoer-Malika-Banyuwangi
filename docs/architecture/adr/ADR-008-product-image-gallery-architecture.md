# ADR-008: Product Image Gallery Architecture

**Status:** Proposed — Developer Engineering Decision (Pending Business Owner Confirmation on `OQ-002`)  
**Date:** 2026-12-07  
**Related Requirement IDs:** `FR-003`, `FR-015`, `NFR-002`, `SEC-005`, `ADR-004`, `OQ-002`, `OQ-013`, `OQ-014`

## Context
Products in a culinary storefront often require multiple photos (e.g., packaging, plating, variants/slices) on the product detail page while displaying one consistent primary thumbnail in catalog grids and Open Graph metadata. Meanwhile, upload storage must remain abstracted (`ADR-004`), safe from arbitrary client paths (`SEC-005`), and resilient against orphan files.

## Decision
Model product media as a dedicated `product_images` child table (one-to-many from `products`):
- A product may have **zero or more** gallery images and **at most one** primary image, enforced at the database level via a virtual generated nullable column `primary_product_id` (`CASE WHEN is_primary = 1 THEN product_id ELSE NULL END`) with `UNIQUE(primary_product_id)` (compatible with both MySQL 8.0+ and SQLite 3.31.0+).
- **Published Product Image Invariant:** A `Published` product must have at least one image; a `Draft` product may temporarily have no image.
- Store only `disk` and server-generated relative `path` via `Illuminate\Support\Facades\Storage` (`ADR-004`), never accepting arbitrary filesystem paths from browser input.
- Uploading a new image does **not** automatically replace the existing primary image unless an explicit primary-selection operation is requested; reordering images via `sort_order` must not create multiple primary images.
- Deleting a non-primary image does not change the primary image.
- **Primary Image Deletion:** When the primary image is deleted and other images remain, select the remaining image with the smallest `sort_order` (resolving ties using smallest `id`, i.e., `ORDER BY sort_order ASC, id ASC`), promote it to primary, and delete the target record atomically inside `DB::transaction()`. If no image remains, a `Published` product cannot remain `Published`—require unpublishing first and reject the deletion safely (`422`) if unmet.
- **Concurrency & Storage Coordination:** Primary selection, deletion, and promotion must serialize per product (e.g., `lockForUpdate()` on the parent `products` row inside `DB::transaction()`). Database-specific locking behavior requires live MySQL 8.0+ integration verification as a technical validation prerequisite. Physical file deletion executes inside `DB::afterCommit()`, and all image files are retained across archive and soft-delete (`ADR-010`).

## Alternatives Considered
1. **Single `image_path` column on `products`:** Rejected. Blocks gallery support (`OQ-002`) and requires a breaking migration + data backfill if multiple images are needed later.
2. **JSON array of image paths on `products`:** Rejected. Cannot enforce primary-image uniqueness at the relational level, complicates per-image metadata (`width`, `height`, `alt_text`, `file_size_bytes`), and makes atomic reordering/cleanup harder.

## Consequences
- **Positive:** Supports 1 or N images seamlessly with zero future schema migration; prevents N+1 queries via `with('images')` / `with('primaryImage')`; guarantees at most 1 primary image.
- **Negative / Trade-offs:** Requires transactional handling when switching or deleting the primary image and post-commit file cleanup to avoid orphan files.

## Risks
- **Orphaned storage files if storage deletion fails after DB commit:** Mitigated by `DB::afterCommit()` and structured error logging (`REL-004`) so failed deletions can be audited/swept.
- **Unconfirmed `OQ-002`:** If Business Owner prefers single-image-only UI, the `product_images` schema still works without modification by capping UI uploads to 1.
