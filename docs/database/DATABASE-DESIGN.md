# Preliminary Database Design
## Project: Dapoer Malika Banyuwangi

**Document Version:** 1.2 (Phase 06.5 Engineering Baseline Revision)  
**Date:** 2026-12-07  
**Phase:** Phase 06.5 — Engineering Decision & Scope Revision  
**Source Baseline:** `SRS.md` (v1.2), `BUSINESS-DECISION-REGISTER.md` (v1.2), `SYSTEM-ARCHITECTURE.md` (v1.1), `ADR-001`–`ADR-011`

> **Governance Note:**  
> This document aligns the database design with the **Phase 06.5 Developer Engineering Baseline**. Pending business decisions (`OQ-001`–`OQ-016`) remain `PENDING BUSINESS CONFIRMATION` and are **never** treated as business-approved. Existing Phase 04.3 migrations (`users`, `whatsapp_template_contexts`, `whatsapp_templates`) are preserved unchanged.

---

## 1. Database Design Principles

1. **Target Engine (`ADR-003`):** **MySQL 8.0+ (InnoDB, `utf8mb4_unicode_ci`)** is the production database candidate. **SQLite** (verified `3.54.1` in local PHP 8.5.13) is used for isolated PHPUnit tests. All DDL in this design avoids MySQL-only `ALTER TABLE ... ADD FOREIGN KEY` circularity and uses features supported in both **MySQL 5.7.6+/8.0+** and **SQLite 3.31.0+** (such as virtual generated columns).
2. **Keys & Referential Integrity:**
   - Surrogate `BIGINT UNSIGNED AUTO_INCREMENT` primary keys (`id`) on all tables.
   - Explicit `FOREIGN KEY` constraints with deliberate `ON DELETE` rules (`RESTRICT` where accidental deletion would violate business invariants or orphan files; `CASCADE` only for hard-delete child ownership).
3. **Monetary Precision (`BR-003`, `ASM-002`):** Indonesian Rupiah (`IDR`) prices are stored as **`BIGINT UNSIGNED NOT NULL`** with **no default value** (preventing accidental `Rp 0` products).
4. **Timestamps & Nullability:** Standard Laravel `created_at` and `updated_at` (`TIMESTAMP NULL`), explicit `NOT NULL` by default unless optionality is justified.

---

## 2. Preliminary Entity Relationship Design

### 2.1 `users` (Authenticated Accounts — Implemented Phase 04.3)
- **Purpose:** Stores authenticated accounts (`FR-013`, `SEC-001`). Public visitors and customers do not have accounts (`OOS-002`).
- **Attributes:** `id`, `name`, `email`, `email_verified_at` (nullable — retained for Laravel `User` compatibility and optional `OQ-015` email reset), `password`, `remember_token`, `created_at`, `updated_at`.
- **Authorization Boundary (`OQ-006`):** No `role` column or flag is added while `OQ-006` remains unresolved; `/admin` remains fail-closed (`403` via `EnsureAdminAuthorized`).
- **Primary Key:** `id`.
- **Unique Constraints:** `uq_users_email` (`email`).

### 2.2 `whatsapp_settings` (Official Business WhatsApp Configuration)
- **Purpose:** Stores the official business WhatsApp destination number (`FR-018`, `OQ-001`, `OQ-005`).
- **MVP Single-Number Baseline (`OQ-005` Option A):** `id`, `label`, `phone_number` (normalized E.164 digits), `created_at`, `updated_at` — **no unnecessary `is_default`/`is_active` flags**.
- **Conditional Multi-Number Extension (`OQ-005` Option B):** If multiple numbers are approved, add `is_default` (`TINYINT(1)`), `is_active` (`TINYINT(1)`), and generated column `default_lock` (`TINYINT(1) GENERATED ALWAYS AS (CASE WHEN is_default = 1 THEN 1 ELSE NULL END) VIRTUAL`) with `UNIQUE(default_lock)`, plus app/transaction guard ensuring `is_default = 1` implies `is_active = 1` and blocking deletion of the default number.
- **Unique Constraints:** `uq_whatsapp_settings_phone` (`phone_number`).

### 2.3 `whatsapp_template_contexts` (Permanent Context Registry)
- **Purpose:** Permanent parent table representing the 4 confirmed WhatsApp contexts (`order`, `product_inquiry`, `availability_inquiry`, `general_contact`) (`FR-006`, `FR-007`, `BR-002`). Holds **no** circular `active_template_id` FK (`DB-CRIT-001` resolution).
- **Attributes:** `id`, `context_key`, `name`, `created_at`, `updated_at`.
- **Primary Key:** `id`.
- **Unique Constraints:** `uq_wa_contexts_key` (`context_key`).
- **Cardinality:** 1 context -> 1..N `whatsapp_templates` (with exactly 1 active).

### 2.4 `whatsapp_templates` (Context-Scoped Message Templates)
- **Purpose:** Stores plain-text WhatsApp message templates with validated `{variable}` placeholders (`FR-007`–`FR-012`).
- **Attributes:** `id`, `context_id`, `name`, `body` (`TEXT`), `is_active` (`TINYINT(1)`), `active_context_id` (`BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN is_active = 1 THEN context_id ELSE NULL END) VIRTUAL`), `created_at`, `updated_at`.
- **Primary Key:** `id`.
- **Foreign Keys:** `context_id REFERENCES whatsapp_template_contexts(id) ON DELETE RESTRICT`.
- **Unique Constraints:**
  - `uq_wa_templates_active_context` (`active_context_id`) — enforces at-most-one active template per context at the DB level in both MySQL 8.0+ and SQLite 3.31.0+.
  - `uq_wa_templates_context_name` (`context_id, name`) — prevents duplicate template names within the same context (`DB-LOW-001`).
- **Indexes:** `idx_wa_templates_context` (`context_id`) — supports FK and admin template listing by context (`DB-MED-001` resolved: no redundant `(context_id, id)` index).

### 2.5 `categories` *(Food-Type Categories — Engineering Baseline `FR-019`, Pending `OQ-004`)*
- **Purpose:** Groups products into food-type categories (`FR-019`, `OQ-004`). Uses `is_active` only (no `archived_at` and no category soft-delete).
- **Attributes:** `id`, `name`, `slug`, `description` (nullable), `sort_order`, `is_active`, `created_at`, `updated_at`.
- **Unique Constraints:** `uq_categories_slug` (`slug`).
- **Category Lifecycle & Deletion (`ON DELETE RESTRICT`):**
  - **Activate / Deactivate category (`is_active`):** Inactive categories are hidden from public navigation/filters, and their products must not appear in public catalog, detail (`404`), or search—without deleting, archiving, unpublishing, or soft-deleting the product rows. Reactivating restores public eligibility for products that independently satisfy the canonical public visibility predicate.
  - **Delete category (only if unreferenced):** `products.category_id REFERENCES categories(id) ON DELETE RESTRICT` blocks deletion while any products reference the category (no cascade delete). Admins must reassign referencing products before deleting.

### 2.6 `products` (Catalog Items — Engineering Baseline)
- **Purpose:** Core catalog entity (`FR-002`–`FR-004`, `FR-014`, `FR-017`, `ADR-010`, `ADR-011`).
- **Attributes:** `id`, `category_id`, `name`, `slug`, `active_slug` (`VARCHAR(200) GENERATED ALWAYS AS (CASE WHEN deleted_at IS NULL THEN slug ELSE NULL END) VIRTUAL`), `description`, `price` (`BIGINT UNSIGNED`, **no default**), `is_available` (`TINYINT(1) DEFAULT 1`, boolean availability only — no `stock_quantity`), `is_published` (`TINYINT(1) DEFAULT 0`), `is_featured` (`TINYINT(1) DEFAULT 0`), `meta_title` (nullable), `meta_description` (nullable), `archived_at` (nullable), `deleted_at` (nullable, Laravel `SoftDeletes`), `created_at`, `updated_at`.
- **Foreign Keys:** `category_id REFERENCES categories(id) ON DELETE RESTRICT`.
- **Unique Constraints:** `uq_products_active_slug` (`active_slug`) — allows slug reuse after soft deletion while preventing active/archived/draft slug collisions (`ADR-010`).

### 2.7 `product_images` (Product Gallery Metadata — Engineering Baseline `ADR-008`)
- **Purpose:** Stores storage paths and metadata for multi-image product galleries (`FR-015`, `NFR-002`, `OQ-002`). **Never stores binary image data or arbitrary browser filesystem paths.**
- **Attributes:** `id`, `product_id`, `disk`, `path`, `alt_text` (nullable), `is_primary` (`TINYINT(1)`), `primary_product_id` (`BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN is_primary = 1 THEN product_id ELSE NULL END) VIRTUAL`), `sort_order`, `width` (nullable), `height` (nullable), `file_size_bytes` (nullable), `created_at`, `updated_at`.
- **Foreign Keys:** `product_id REFERENCES products(id) ON DELETE RESTRICT` (aligned with archive/soft-delete image retention, `ADR-010`).
- **Unique Constraints:** `uq_product_images_primary` (`primary_product_id`) — enforces at-most-one primary image per product at the DB level (`DB-HIGH-001`).
- **Indexes:** `idx_product_images_lookup` (`product_id, is_primary, sort_order`).

---

## 3. WhatsApp Template Lifecycle Evaluation (`DB-CRIT-001` Resolution)

### 3.1 Alternatives Evaluated
- **Alternative A (Simple `active_template_id` FK, no composite FK):** Still introduces a circular FK between `whatsapp_template_contexts` and `whatsapp_templates`, requiring `ALTER TABLE` FK addition that **fails on SQLite**.
- **Alternative B (Selected — Permanent Parent Context + `is_active` + Generated Nullable Unique `active_context_id`):**
  - **MySQL Compatibility:** Supported in MySQL 5.7.6+ / 8.0+ InnoDB.
  - **SQLite Compatibility:** Supported in SQLite 3.31.0+ (verified `3.54.1` in local PHP 8.5.13).
  - **Laravel Migration Support:** Clean single-pass `CREATE TABLE` using `$table->unsignedBigInteger('active_context_id')->virtualAs('CASE WHEN is_active = 1 THEN context_id ELSE NULL END')->nullable()->unique();` — **zero circular FKs, zero driver-specific `ALTER TABLE` hacks**.
  - **Concurrency & Locking:** `TemplateLifecycleService` locks the permanent parent row in `whatsapp_template_contexts` (`SELECT ... FOR UPDATE` in MySQL), then executes **deactivate old BEFORE activate new** inside `DB::transaction()`.
  - **At-most-one:** DB-enforced via `UNIQUE(active_context_id)`.
  - **At-least-one & Delete Protection:** Enforced via transactional bootstrap seeding + `TemplateLifecycleService` prohibiting direct `is_active = 0` or deleting an active template.
- **Alternative C (DB-specific partial unique index):** Unnecessary migration branching when Alternative B works identically in both engines.

### 3.2 Transaction Sequences

**1. Initial Bootstrap (Seeder Transaction):**
```sql
START TRANSACTION;
INSERT INTO whatsapp_template_contexts (id, context_key, name) VALUES (1, 'order', 'Order');
INSERT INTO whatsapp_templates (context_id, name, body, is_active) VALUES (1, 'Default Order', 'Halo {business_name}...', 1);
COMMIT;
```

**2. Atomic Template Activation / Replacement:**
```sql
START TRANSACTION;
SELECT id FROM whatsapp_template_contexts WHERE id = :context_id FOR UPDATE;
UPDATE whatsapp_templates SET is_active = 0, updated_at = NOW() WHERE context_id = :context_id AND is_active = 1;
UPDATE whatsapp_templates SET is_active = 1, updated_at = NOW() WHERE id = :target_template_id AND context_id = :context_id;
COMMIT;
```

---

## 4. Product and Image Modeling (`OQ-002`, `DB-HIGH-001`, `ADR-008`)

- Relational `product_images` table with DB-enforced primary image uniqueness via `primary_product_id` (`CASE WHEN is_primary = 1 THEN product_id ELSE NULL END`, `UNIQUE(primary_product_id)`).
- A product may have `0..N` gallery images (`Draft` may temporarily have `0`; `Published` must have `>= 1`) and `<= 1` primary image.
- Uploading a new image or reordering (`sort_order`) never silently replaces or duplicates the primary image; deleting a non-primary image leaves the primary image unchanged.
- **Primary Deletion & Concurrency:** Primary selection, deletion, and promotion serialize per product inside `DB::transaction()` (locking the parent `products` row via `FOR UPDATE`; live MySQL 8.0+ concurrency verification is a technical validation prerequisite). When the primary image is deleted and other images remain, the remaining image with smallest `(sort_order ASC, id ASC)` is promoted atomically (unsetting old `is_primary = 0` before setting new `is_primary = 1` if switching). Deleting the last image on a `Published` product is rejected (`422`) until unpublished.
- Physical deletion of replaced/removed files executes inside `DB::afterCommit()`, preserving Laravel `Storage` abstraction (`ADR-004`).

---

## 5. Inventory and Ordering Alternatives (`OQ-003`, `OQ-007`, `OQ-009`, `DB-HIGH-002`)

`is_available` and `stock_quantity` are **mutually exclusive alternatives** (never both editable independently):
- **Model A (Binary Availability — Provisional Baseline):** `products.is_available` (`TINYINT(1)`). `1` enables `order` + `product_inquiry`; `0` blocks `order` and offers `availability_inquiry`.
- **Model B (Numeric Stock — Conditional on `OQ-003`):** `products.stock_quantity` (`INT UNSIGNED`). Availability is derived (`stock_quantity > 0`). **No automatic stock decrement** on WhatsApp click (`BR-001`).
- **Ordering (`OQ-009`) & Logs (`OQ-007`):** MVP baseline is stateless single-product `POST /whatsapp/initiate`; cart/inquiry tables remain excluded until `OQ-007`/`OQ-009` are confirmed.

---

## 6. Product Lifecycle & Slug Strategy (`OQ-014`, `DB-HIGH-004`, `ADR-010`)

- **Canonical Persisted Fields:** `is_published`, `archived_at`, `deleted_at` (no redundant `status` column).
- **4 Mutually Exclusive Effective States:**
  1. **Draft:** `is_published = 0`, `archived_at IS NULL`, `deleted_at IS NULL`.
  2. **Published:** `is_published = 1`, `archived_at IS NULL`, `deleted_at IS NULL`.
  3. **Archived:** `archived_at IS NOT NULL`, `deleted_at IS NULL` (never publicly visible).
  4. **Soft Deleted:** `deleted_at IS NOT NULL`, `archived_at IS NULL`, `is_published = 0` (never simultaneously archived and never publicly visible).
- **Transitions (`Restored` is NOT a persistent state):**
  - `Unarchive` (`Archived` → `Draft`) clears `archived_at` and sets `is_published = 0`.
  - `Restore` (`Soft Deleted` → `Draft`) clears `deleted_at` and sets `is_published = 0` only after verifying `active_slug` uniqueness; collision fails safely (`422`) and preserves the trashed record until the admin explicitly corrects the slug.
  - **No permanent deletion** in normal CRUD or MVP scope.
- **Canonical Public Visibility Predicate:** A product is publicly visible only when `is_published = 1`, `is_available = 1`, `archived_at IS NULL`, `deleted_at IS NULL`, and its category has `is_active = 1`.
- **Slug Uniqueness (`active_slug`):** `CASE WHEN deleted_at IS NULL THEN slug ELSE NULL END` with `UNIQUE(active_slug)`. Slugs remain reserved by all non-soft-deleted products (including `Archived`); generated-column behavior and unique constraints require later MySQL 8.0+ verification.
- **Slug Changes:** Published product slug changes should either be locked or backed by `301` redirect handling (`AUD-006`).

---

## 7. Index and Query Strategy (`DB-MED-001`, `DB-MED-003`)

| Table | Index | Columns | Query Supported |
|---|---|---|---|
| `products` | `uq_products_active_slug` | `(active_slug)` | Product detail lookup `/products/{slug}` & active/archived slug uniqueness (`FR-003`, `ADR-010`). |
| `products` | `idx_products_public_catalog` | `(is_published, is_available, archived_at, deleted_at, created_at)` | Public catalog pagination matching canonical visibility predicate (`FR-002`). |
| `products` | `idx_products_featured` | `(is_published, is_featured, archived_at, deleted_at)` | Landing page featured products (`FR-001`). |
| `products` | `idx_products_admin_list` | `(updated_at)` | Admin product list pagination ordered by recent updates (`FR-014`, `DB-MED-003`). |
| `products` | `idx_products_category` | `(category_id, is_published, is_available, archived_at, deleted_at)` | Public catalog category filtering matching canonical visibility predicate (`FR-019`). |
| `product_images` | `uq_product_images_primary` | `(primary_product_id)` | DB-enforced single primary image per product (`DB-HIGH-001`). |
| `product_images` | `idx_product_images_lookup` | `(product_id, is_primary, sort_order)` | Eager-loading images without N+1 (`NFR-003`). |
| `whatsapp_template_contexts` | `uq_wa_contexts_key` | `(context_key)` | Context lookup by key (`FR-005`). |
| `whatsapp_templates` | `uq_wa_templates_active_context` | `(active_context_id)` | Active template lookup & at-most-one enforcement (`FR-007`). |
| `whatsapp_templates` | `idx_wa_templates_context` | `(context_id)` | FK index & admin template listing by context. |
| `whatsapp_templates` | `uq_wa_templates_context_name` | `(context_id, name)` | Distinct template names per context (`DB-LOW-001`). |

---

## 8. Component Readiness Classification

| Component | Classification | Notes |
|---|---|---|
| `users` | **Implemented (Phase 04.3) / Boundary Locked** | Standard Laravel `users` table; no `role` column added while `OQ-006` is unresolved (`/admin` returns HTTP `403`). |
| `whatsapp_settings` | **Preliminary Schema Ready** | Single-number baseline ready; multi-number waits on `OQ-005`. |
| `whatsapp_template_contexts` & `whatsapp_templates` | **Implemented (Phase 04.3) / MySQL Unverified** | Preserved unchanged; verified on SQLite, while live MySQL 8.0+ generated-column and concurrency verification is a technical validation prerequisite. |
| `categories` | **Engineering Baseline (Pending `OQ-004`)** | Food-type categories with `is_active` and `ON DELETE RESTRICT`. |
| `products` | **Engineering Baseline (Pending `OQ-003`, `OQ-004`, `OQ-014`)** | Boolean `is_available`, `archived_at`, `deleted_at`, `active_slug`, `category_id` FK. |
| `product_images` | **Engineering Baseline (Pending `OQ-002`, `OQ-014`)** | Multi-image gallery with `primary_product_id` unique & `ON DELETE RESTRICT`. |
| `carts` / `order_inquiries` | **Excluded from DB (MVP)** | Session-based cart (`ADR-009`, `OQ-009`); `order_inquiries` awaits `OQ-007`. |
| **Overall Database Design** | **Preliminary Schema Ready (Ready for Final Schema Review Once `OQ-*` Confirmed) / NOT Migration Ready** | Cannot proceed to migrations while `P0`/`P1` business decisions remain pending. |
