# Preliminary Data Dictionary
## Project: Dapoer Malika Banyuwangi

**Version:** 1.2 (Phase 06.5 Engineering Baseline Revision)  
**Target Engine:** MySQL 8.0+ (`InnoDB`, `utf8mb4_unicode_ci`) candidate with SQLite 3.31.0+ test compatibility *(live MySQL 8.0+ generated-column, unique-constraint, and concurrency verification is a technical validation prerequisite)*.

---

## 1. `users`

| Column | Type | Null | Default | Key / Constraint | Description | Traceability | Status |
|---|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PK` | Surrogate primary key | `FR-013` | Preliminary Ready |
| `name` | `VARCHAR(150)` | NO | — | — | Admin display name | `FR-013` | Preliminary Ready |
| `email` | `VARCHAR(255)` | NO | — | `UNIQUE (uq_users_email)` | Login email | `FR-013`, `SEC-001` | Preliminary Ready |
| `email_verified_at` | `TIMESTAMP` | YES | `NULL` | — | Retained for Laravel `User` compatibility & optional `OQ-015` reset | `FR-013`, `OQ-015` | Preliminary Ready |
| `password` | `VARCHAR(255)` | NO | — | — | Bcrypt/Argon2id password hash | `SEC-001` | Implemented (Phase 04.3) |
| `remember_token` | `VARCHAR(100)` | YES | `NULL` | — | Session remember token | `FR-013` | Implemented (Phase 04.3) |
| `created_at` | `TIMESTAMP` | YES | `NULL` | — | Record creation timestamp | `MNT-002` | Preliminary Ready |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | — | Record update timestamp | `MNT-002` | Preliminary Ready |

## 2. `whatsapp_settings` *(Single-Number MVP Baseline; Multi-Number Conditional on `OQ-005`)*

| Column | Type | Null | Default | Key / Constraint | Description | Traceability | Status |
|---|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PK` | Surrogate primary key | `FR-018` | Preliminary Ready |
| `label` | `VARCHAR(100)` | NO | `'Official'` | — | Label for WhatsApp number | `FR-018`, `OQ-005` | Preliminary Ready |
| `phone_number` | `VARCHAR(20)` | NO | — | `UNIQUE (uq_whatsapp_settings_phone)` | Normalized E.164 digits (`628...`) | `FR-018`, `OQ-001` | Preliminary Ready |
| `created_at` | `TIMESTAMP` | YES | `NULL` | — | Record creation timestamp | `MNT-002` | Preliminary Ready |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | — | Record update timestamp | `MNT-002` | Preliminary Ready |

## 3. `whatsapp_template_contexts`

| Column | Type | Null | Default | Key / Constraint | Description | Traceability | Status |
|---|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PK` | Surrogate primary key | `FR-006`, `FR-007` | Preliminary Ready |
| `context_key` | `VARCHAR(50)` | NO | — | `UNIQUE (uq_wa_contexts_key)` | Enum key (`order`, `product_inquiry`, `availability_inquiry`, `general_contact`) | `FR-006`, `BR-002` | Confirmed Rule |
| `name` | `VARCHAR(100)` | NO | — | — | Human-readable context label | `FR-007` | Preliminary Ready |
| `created_at` | `TIMESTAMP` | YES | `NULL` | — | Record creation timestamp | `MNT-002` | Preliminary Ready |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | — | Record update timestamp | `MNT-002` | Preliminary Ready |

## 4. `whatsapp_templates`

| Column | Type | Null | Default | Key / Constraint | Description | Traceability | Status |
|---|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PK` | Surrogate primary key | `FR-007` | Preliminary Ready |
| `context_id` | `BIGINT UNSIGNED` | NO | — | `FK -> whatsapp_template_contexts(id) ON DELETE RESTRICT`, `IDX (idx_wa_templates_context)`, `UNIQUE(context_id, name)` | Owning context | `FR-006`, `FR-007` | Preliminary Ready |
| `name` | `VARCHAR(120)` | NO | — | `UNIQUE (uq_wa_templates_context_name)` | Distinct template name within context | `FR-007` | Preliminary Ready |
| `body` | `TEXT` | NO | — | — | Plain-text body with `{variables}` | `FR-008`–`FR-012` | Preliminary Ready |
| `is_active` | `TINYINT(1)` | NO | `0` | — | Active flag (`1` = active, `0` = inactive) | `FR-007`, `BR-002` | Preliminary Ready |
| `active_context_id` | `BIGINT UNSIGNED` | YES | `NULL` | `GENERATED VIRTUAL`, `UNIQUE (uq_wa_templates_active_context)` | `CASE WHEN is_active = 1 THEN context_id ELSE NULL END`; enforces at-most-one active per context | `FR-007`, `BR-002` | Preliminary Ready |
| `created_at` | `TIMESTAMP` | YES | `NULL` | — | Record creation timestamp | `MNT-002` | Preliminary Ready |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | — | Record update timestamp | `MNT-002` | Preliminary Ready |

## 5. `categories` *(Food-Type Categories — Engineering Baseline `FR-019`, Pending `OQ-004`)*

| Column | Type | Null | Default | Key / Constraint | Description | Traceability | Status |
|---|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PK` | Surrogate primary key | `FR-019`, `OQ-004` | Engineering Baseline (`OQ-004`) |
| `name` | `VARCHAR(120)` | NO | — | — | Category display name | `FR-019`, `OQ-004` | Engineering Baseline (`OQ-004`) |
| `slug` | `VARCHAR(150)` | NO | — | `UNIQUE (uq_categories_slug)` | URL slug | `FR-019`, `NFR-011` | Engineering Baseline (`OQ-004`) |
| `description` | `TEXT` | YES | `NULL` | — | Optional category description | `FR-019`, `OQ-004` | Engineering Baseline (`OQ-004`) |
| `sort_order` | `INT UNSIGNED` | NO | `0` | — | Display ordering | `FR-019`, `OQ-004` | Engineering Baseline (`OQ-004`) |
| `is_active` | `TINYINT(1)` | NO | `1` | — | Category active flag (`1` = active; `0` = inactive — hides filter & products from public without mutating product rows) | `FR-019`, `OQ-004` | Engineering Baseline (`OQ-004`) |
| `created_at` | `TIMESTAMP` | YES | `NULL` | — | Record creation timestamp | `MNT-002` | Engineering Baseline (`OQ-004`) |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | — | Record update timestamp | `MNT-002` | Engineering Baseline (`OQ-004`) |

## 6. `products`

| Column | Type | Null | Default | Key / Constraint | Description | Traceability | Status |
|---|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PK` | Surrogate primary key | `FR-002`, `FR-014` | Preliminary Ready |
| `category_id` | `BIGINT UNSIGNED` | NO | — | `FK -> categories(id) ON DELETE RESTRICT`, `IDX (idx_products_category)` | Food-type category reference | `FR-019`, `OQ-004` | Engineering Baseline (`OQ-004`) |
| `name` | `VARCHAR(180)` | NO | — | — | Product name | `FR-002`, `FR-014` | Engineering Baseline |
| `slug` | `VARCHAR(200)` | NO | — | — | Canonical URL slug | `FR-003`, `NFR-011` | Engineering Baseline |
| `active_slug` | `VARCHAR(200)` | YES | `NULL` | `GENERATED VIRTUAL`, `UNIQUE (uq_products_active_slug)` | `CASE WHEN deleted_at IS NULL THEN slug ELSE NULL END` | `FR-014`, `ADR-010`, `OQ-014` | Engineering Baseline (`OQ-014`) |
| `description` | `TEXT` | NO | — | — | Product description | `FR-003`, `FR-014` | Engineering Baseline |
| `price` | `BIGINT UNSIGNED` | NO | *(None)* | — | Required unit price in IDR (integer, `>= 0`) | `BR-003`, `FR-014` | Engineering Baseline |
| `is_available` | `TINYINT(1)` | NO | `1` | `IDX (idx_products_public_catalog)` | Boolean availability (`1` = available, `0` = unavailable) | `FR-004`, `ADR-011`, `OQ-003` | Engineering Baseline (`OQ-003`) |
| `is_published` | `TINYINT(1)` | NO | `0` | `IDX (idx_products_public_catalog)`, `IDX (idx_products_featured)` | Public visibility flag (`0` = draft) | `FR-002`, `FR-014` | Engineering Baseline |
| `is_featured` | `TINYINT(1)` | NO | `0` | `IDX (idx_products_featured)` | Landing page highlight flag | `FR-001` | Engineering Baseline |
| `meta_title` | `VARCHAR(160)` | YES | `NULL` | — | Optional SEO title override | `FR-017`, `NFR-006` | Engineering Baseline |
| `meta_description` | `VARCHAR(320)` | YES | `NULL` | — | Optional SEO description override | `FR-017`, `NFR-006` | Engineering Baseline |
| `archived_at` | `TIMESTAMP` | YES | `NULL` | — | Archive timestamp (distinct from `deleted_at`) | `FR-014`, `ADR-010`, `OQ-014` | Engineering Baseline (`OQ-014`) |
| `deleted_at` | `TIMESTAMP` | YES | `NULL` | — | Soft-delete timestamp (Laravel `SoftDeletes`) | `FR-014`, `ADR-010`, `OQ-014` | Engineering Baseline (`OQ-014`) |
| `created_at` | `TIMESTAMP` | YES | `NULL` | — | Record creation timestamp | `MNT-002` | Preliminary Ready |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | `IDX (idx_products_admin_list)` | Record update timestamp | `FR-014`, `MNT-002` | Preliminary Ready |

## 7. `product_images`

| Column | Type | Null | Default | Key / Constraint | Description | Traceability | Status |
|---|---|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PK` | Surrogate primary key | `FR-015` | Provisional (`OQ-002`) |
| `product_id` | `BIGINT UNSIGNED` | NO | — | `FK -> products(id) ON DELETE RESTRICT`, `IDX (idx_product_images_lookup)` | Owning product (retained across archive/soft-delete) | `FR-015`, `ADR-008`, `ADR-010` | Engineering Baseline (`OQ-002`, `OQ-014`) |
| `disk` | `VARCHAR(32)` | NO | `'public'` | — | Laravel Storage disk name | `ADR-004` | Preliminary Ready |
| `path` | `VARCHAR(255)` | NO | — | — | Relative storage path (randomized name) | `FR-015`, `SEC-005` | Preliminary Ready |
| `alt_text` | `VARCHAR(255)` | YES | `NULL` | — | Accessible image alt text / SEO | `NFR-006` | Preliminary Ready |
| `is_primary` | `TINYINT(1)` | NO | `0` | `IDX (idx_product_images_lookup)` | Primary thumbnail indicator | `FR-002`, `OQ-002` | Provisional (`OQ-002`) |
| `primary_product_id` | `BIGINT UNSIGNED` | YES | `NULL` | `GENERATED VIRTUAL`, `UNIQUE (uq_product_images_primary)` | `CASE WHEN is_primary = 1 THEN product_id ELSE NULL END`; enforces single primary image | `FR-015`, `OQ-002` | Preliminary Ready |
| `sort_order` | `SMALLINT UNSIGNED` | NO | `0` | `IDX (idx_product_images_lookup)` | Gallery display order | `OQ-002` | Provisional (`OQ-002`) |
| `width` | `SMALLINT UNSIGNED` | YES | `NULL` | — | Pixel width (prevents CLS) | `NFR-001`, `NFR-002` | Preliminary Ready |
| `height` | `SMALLINT UNSIGNED` | YES | `NULL` | — | Pixel height (prevents CLS) | `NFR-001`, `NFR-002` | Preliminary Ready |
| `file_size_bytes` | `INT UNSIGNED` | YES | `NULL` | — | Stored file size in bytes | `NFR-002`, `SEC-005` | Preliminary Ready |
| `created_at` | `TIMESTAMP` | YES | `NULL` | — | Record creation timestamp | `MNT-002` | Preliminary Ready |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | — | Record update timestamp | `MNT-002` | Preliminary Ready |
