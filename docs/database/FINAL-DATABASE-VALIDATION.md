# Final Database Design Validation Report
## Project: Dapoer Malika Banyuwangi

**Validated Baseline:** Phase 04.1 / 04.2.1 Remediated Design (v1.1)  
**Documents Inspected:** `DATABASE-DESIGN.md`, `ERD.md`, `DATA-DICTIONARY.md`, `DATABASE-DECISION-LOG.md`, `DATABASE-DESIGN-REVIEW.md`, `DATABASE-REMEDIATION-REPORT.md`, `SRS.md` (v1.1), `BUSINESS-DECISION-REGISTER.md` (v1.1), `SYSTEM-ARCHITECTURE.md` (v1.0), `ADR-001`–`ADR-007`  
**Validation Date:** 2026-12-07  
**Phase:** Phase 04.2.2 — Final Database Design Validation

---

## 1. Executive Validation Verdict

**Verdict:** **TECHNICALLY VALIDATED — NOT YET MIGRATION READY (BLOCKED BY UNRESOLVED BUSINESS DECISIONS)**

- **Technical Integrity:** All Critical, High, Medium, and Low structural findings from Phase 04.2 (`DB-CRIT-001`, `DB-HIGH-001`–`DB-HIGH-004`, `DB-MED-001`–`DB-MED-004`, `DB-LOW-001`) are **resolved**. Empirical in-memory verification on **SQLite `3.54.1`** (bundled with PHP `8.5.13`) confirmed that all three generated virtual unique columns (`active_context_id`, `primary_product_id`, `active_slug`) allow multiple `NULL` rows, reject duplicate active/primary/slug values, and support atomic deactivate-before-activate switching.
- **Migration Gate:** **Do NOT generate final migrations yet.** Mandatory schema-blocking business decisions (`OQ-002`, `OQ-003`, `OQ-004`, `OQ-005`, `OQ-006`, `OQ-007`, `OQ-009`, `OQ-014`) remain `PENDING BUSINESS CONFIRMATION`.

---

## 2. Detailed Validation Results

### 2.1 Generated Columns Validation
Verified against **MySQL 8.0+ (InnoDB)** specifications and empirically tested on **SQLite `3.54.1`** (`PDO('sqlite::memory:')`):

| Column | Table | Expression & Type | MySQL 8.0+ | SQLite 3.54.1 (Verified) | NULL & Update Behavior |
|---|---|---|---|---|---|
| `active_context_id` | `whatsapp_templates` | `BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN is_active = 1 THEN context_id ELSE NULL END) VIRTUAL`, `UNIQUE` | Supported (`5.7.6+` / `8.0+`) | **PASS** (multiple `NULL`s allowed; duplicate active rejected; deactivate-before-activate succeeds) | `is_active = 0` -> `NULL` (no unique collision); `is_active = 1` -> `context_id` (unique per context). |
| `primary_product_id` | `product_images` | `BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN is_primary = 1 THEN product_id ELSE NULL END) VIRTUAL`, `UNIQUE` | Supported (`5.7.6+` / `8.0+`) | **PASS** (multiple non-primary `NULL`s allowed; duplicate `is_primary=1` rejected) | `is_primary = 0` -> `NULL`; `is_primary = 1` -> `product_id`. |
| `active_slug` | `products` *(if soft-delete `OQ-014`)* | `VARCHAR(200) GENERATED ALWAYS AS (CASE WHEN deleted_at IS NULL THEN slug ELSE NULL END) VIRTUAL`, `UNIQUE` | Supported (`200 * 4 = 800B < 3072B` InnoDB index limit) | **PASS** (deleted slug reused; duplicate active slug rejected) | `deleted_at IS NOT NULL` -> `NULL`; `deleted_at IS NULL` -> `slug`. |

- **Laravel Migration Feasibility Note:** Laravel's Blueprint `->virtualAs(...)` compiles to `AS (...) VIRTUAL` on MySQL and `GENERATED ALWAYS AS (...) VIRTUAL` on SQLite. Verify generated SQL via `php artisan migrate --pretend` during Phase 05.

### 2.2 WhatsApp Template Lifecycle
- **Database-Enforced Guarantees:**
  - *At-most-one active template per context:* Enforced by `uq_wa_templates_active_context (active_context_id)`.
  - *Distinct template names per context:* Enforced by `uq_wa_templates_context_name (context_id, name)`.
  - *Valid context ownership:* Enforced by `FK context_id -> whatsapp_template_contexts(id) ON DELETE RESTRICT`.
- **Application-Enforced Guarantees (`TemplateLifecycleService`):**
  - *At-least-one active template:* Guaranteed by transactional 4-context seeding (`ASM-003`) plus blocking direct `is_active = 0` updates or deleting a row where `is_active = 1`.
  - *Concurrency & Recovery:* `DB::transaction()` locks the permanent `whatsapp_template_contexts` row (`SELECT ... FOR UPDATE` in MySQL) and executes deactivate-before-activate. Any exception triggers full rollback, restoring the previous active template.

### 2.3 Primary Image Lifecycle
- `UNIQUE(primary_product_id)` guarantees at-most-one primary image per product at the DB level while permitting multiple non-primary images (`is_primary = 0`).
- Primary image replacement inside `DB::transaction()` unsets `is_primary = 0` before setting `is_primary = 1`.
- Replaced/deleted files are removed inside `DB::afterCommit()`, and failed uploads trigger compensating `Storage::delete()`.

### 2.4 Product Lifecycle (`active_slug` State Matrix)
- **Published** (`is_published = 1, deleted_at = NULL`): `active_slug = slug` (uniqueness enforced; public).
- **Unpublished** (`is_published = 0, deleted_at = NULL`): `active_slug = slug` (uniqueness enforced; hidden from public).
- **Archived** (`archived_at != NULL, deleted_at = NULL`): `active_slug = slug` (slug reserved; hidden from active catalog).
- **Soft-deleted** (`deleted_at != NULL`, if `OQ-014`): `active_slug = NULL` (slug reusable; note: `uq_products_slug` must NOT coexist with `uq_products_active_slug`).
- **Permanently deleted:** Row removed; slug reusable; images deleted post-commit.

### 2.5 Inventory & Indexes
- **Inventory (`OQ-003`):** Confirmed `is_available` and `stock_quantity` are mutually exclusive alternatives—no dual source of truth exists.
- **Indexes:** `idx_products_admin_list (updated_at)` supports admin pagination ordered by recent updates (`FR-014`). *(Low/Informational note: if `OQ-014` selects soft-delete, consider `(deleted_at, updated_at)` so Laravel's `WHERE deleted_at IS NULL` scope uses the index.)* All FK and unique indexes are non-redundant.

---

## 3. Findings Summary

| Severity | Count | Notes |
|---|---|---|
| Critical | **0** | `DB-CRIT-001` resolved and empirically verified on SQLite `3.54.1`. |
| High | **0** | `DB-HIGH-001`–`DB-HIGH-004` resolved. |
| Medium | **0** | `DB-MED-001`–`DB-MED-004` resolved. |
| Low / Informational | **2** | 1) Verify Laravel `virtualAs` SQL output via `--pretend` in Phase 05; 2) If `OQ-014` chooses `SoftDeletes`, pair `deleted_at` with `idx_products_admin_list (deleted_at, updated_at)`. |

---

## 4. Ordered Conceptual Migration Plan (Do Not Implement Yet)

1. **`users`** (PK `id`, `UNIQUE(email)`).
2. **`whatsapp_settings`** (PK `id`, `UNIQUE(phone_number)` — conditional `default_lock` if `OQ-005`).
3. **`whatsapp_template_contexts`** (PK `id`, `UNIQUE(context_key)`).
4. **`whatsapp_templates`** (PK `id`, `FK context_id -> whatsapp_template_contexts(id) ON DELETE RESTRICT`, `active_context_id` virtual + `UNIQUE`, `UNIQUE(context_id, name)`, `INDEX(context_id)`).
5. **`categories`** *(only if `OQ-004` confirmed)* (PK `id`, `UNIQUE(slug)`).
6. **`products`** (PK `id`, optional `FK category_id -> categories(id)`, `UNIQUE(slug)` or `active_slug` virtual + `UNIQUE`, `idx_products_public_catalog`, `idx_products_featured`, `idx_products_admin_list`).
7. **`product_images`** (PK `id`, `FK product_id -> products(id)`, `primary_product_id` virtual + `UNIQUE`, `idx_product_images_lookup`).
8. **Bootstrap Seeder (Transactional):** Seed 4 permanent `whatsapp_template_contexts`, 4 default active `whatsapp_templates`, initial admin `users` row, and `whatsapp_settings` (`OQ-001`).
9. **Rollback Order:** Reverse order (`product_images` -> `products` -> `categories` -> `whatsapp_templates` -> `whatsapp_template_contexts` -> `whatsapp_settings` -> `users`).

---

## 5. MySQL Integration Test Requirements (Before Production)

Because SQLite ignores `SELECT ... FOR UPDATE` and unsigned integer constraints, the following **must** be executed against **MySQL 8.0+ (InnoDB)**:
1. Full `php artisan migrate:fresh --seed` and `migrate:rollback` verification.
2. Concurrent `TemplateLifecycleService` activation race test + `ON DELETE RESTRICT` context integrity check.
3. Case-insensitive `slug` and `email` uniqueness tests (`utf8mb4_unicode_ci`).
4. `products.price` non-negative `BIGINT UNSIGNED` enforcement.

---

## 6. Remaining Business Decisions Classification

| Classification | OQ IDs |
|---|---|
| **Must be confirmed before schema finalization** | `OQ-002` (single vs. gallery images), `OQ-003` (binary vs. numeric stock), `OQ-004` (categories in MVP), `OQ-005` (single vs. multi-WhatsApp numbers), `OQ-006` (admin/owner roles), `OQ-007` (inquiry click logs), `OQ-009` (single vs. multi-product cart), `OQ-014` (hard-delete vs. archive vs. soft-delete). |
| **Can use a documented MVP assumption** | `OQ-001` (dummy E.164 test number in dev/staging; real number before launch), `OQ-008` (MySQL 8.0+ target), `OQ-011` (preliminary variables & fallback), `OQ-013` (5 MB / WebP limits), `OQ-015` (standard Laravel `users` + optional email reset), `OQ-016` (safe max quantity/name caps). |
| **Can be deferred without affecting MVP integrity** | `OQ-010` (content asset delivery timeline), `OQ-012` (final launch date & NFR sign-off). |
