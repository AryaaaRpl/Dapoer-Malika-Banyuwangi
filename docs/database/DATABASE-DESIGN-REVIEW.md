# Independent Database Design Review
## Project: Dapoer Malika Banyuwangi

**Reviewed Documents:**
- `docs/database/DATABASE-DESIGN.md` (v1.0)
- `docs/database/ERD.md`
- `docs/database/DATA-DICTIONARY.md`
- `docs/database/DATABASE-DECISION-LOG.md` (v1.0)

**Cross-Checked Against:** `SRS.md` (v1.1), `BUSINESS-DECISION-REGISTER.md` (v1.1), `SYSTEM-ARCHITECTURE.md` (v1.0), `ADR-001`–`ADR-007`  
**Review Date:** 2026-12-07  
**Phase:** Phase 04.2 — Independent Database Design Review  
**Executive Verdict:** **FAILS MIGRATION READINESS — REQUIRES TARGETED TECHNICAL REMEDIATION (PHASE 04.3) + P0/P1 BUSINESS SIGN-OFF**

---

## 1. Executive Verdict

The preliminary database design (`Phase 04.1`) is well-structured in its separation of core vs. conditional entities (`OQ-002`–`OQ-004`, `OQ-007`, `OQ-009`, `OQ-014`), integer Rupiah pricing, and avoidance of binary BLOB storage. However, an independent technical audit uncovered **1 Critical**, **4 High**, **4 Medium**, and **2 Low** findings—including a **fatal SQLite migration incompatibility** in the circular foreign-key design for `whatsapp_template_contexts` that would break `ADR-003` automated testing if not addressed.

---

## 2. Findings by Severity

### Critical Findings

#### DB-CRIT-001 — Circular Foreign Key `ALTER TABLE` Migration Breaks SQLite Testing (`ADR-003`)
- **Severity:** `Critical`
- **Affected Documents:** `DATABASE-DESIGN.md §2.3, §2.4, §3.1`; `DATA-DICTIONARY.md §3, §4`; `ERD.md`; `ADR-003`
- **Technical Explanation:**
  - `whatsapp_template_contexts` defines a composite FK `(id, active_template_id) REFERENCES whatsapp_templates(context_id, id)`, while `whatsapp_templates` defines `context_id REFERENCES whatsapp_template_contexts(id)`.
  - In MySQL, this circular FK **cannot** be created inside `CREATE TABLE whatsapp_template_contexts` because `whatsapp_templates` does not yet exist. It requires: (1) create `whatsapp_template_contexts` without the FK, (2) create `whatsapp_templates` with `UNIQUE(context_id, id)` and FK to `whatsapp_template_contexts`, and (3) `ALTER TABLE whatsapp_template_contexts ADD CONSTRAINT ... FOREIGN KEY`.
  - **SQLite Incompatibility:** Per `ADR-003`, isolated automated tests run on SQLite. **SQLite does not support `ALTER TABLE ... ADD CONSTRAINT ... FOREIGN KEY`**. Running a Laravel migration that adds the circular FK via `Schema::table(...)` will crash the SQLite test suite.
  - Additionally, `DATABASE-DESIGN.md` does not document the 3-step migration sequence or how SQLite tests will handle it.
- **Recommended Correction:**
  - Either (a) guard the `ALTER TABLE` composite FK behind `DB::getDriverName() !== 'sqlite'` in migrations (accepting that SQLite tests rely on application-level validation while MySQL integration tests enforce the DB composite FK), **OR** (b) re-evaluate whether the generated nullable `active_context` unique-column design (which requires **zero** circular FKs and works identically in both MySQL 8.0+ and SQLite) paired with `TemplateLifecycleService` guards is simpler and safer across both engines. Document the exact transaction & migration sequence in Phase 04.3.

---

### High Findings

#### DB-HIGH-001 — `product_images` Lacks DB-Level Uniqueness for Primary Image
- **Severity:** `High`
- **Affected Documents:** `DATABASE-DESIGN.md §2.7, §4`; `DATA-DICTIONARY.md §7`
- **Technical Explanation:** `DATABASE-DESIGN.md §4` states that `is_primary = 1` identifies the primary image and relies solely on application code to enforce 1 primary image per product. Under concurrent admin edits or partial updates, two rows for the same `product_id` can both have `is_primary = 1`, causing non-deterministic catalog thumbnails or duplicate product cards when joining.
- **Recommended Correction:** Enforce at-most-one primary image per product at the DB level (e.g., a generated nullable column `primary_product_id` = `product_id` when `is_primary = 1` else `NULL` with `UNIQUE(primary_product_id)`, supported in MySQL 8.0+ and SQLite), plus transactional switching in `ProductImageService`.

#### DB-HIGH-002 — Dual Source of Truth Between `is_available` and `stock_quantity` (`OQ-003`)
- **Severity:** `High`
- **Affected Documents:** `DATABASE-DESIGN.md §2.6, §5`; `DATA-DICTIONARY.md §6`; `ERD.md`
- **Technical Explanation:** `DATA-DICTIONARY.md §6` and `ERD.md` include both `is_available` (`TINYINT(1)`) and `stock_quantity` (`INT UNSIGNED NULL`) on `products`. If `OQ-003` selects numeric inventory, keeping `is_available` alongside `stock_quantity` creates a **duplicate source of truth** (e.g., `stock_quantity = 0` while `is_available = 1`, or vice versa) unless the exact relationship (mutually exclusive columns vs. manual override flag) is defined.
- **Recommended Correction:** Explicitly state in `DATABASE-DESIGN.md` and `DATA-DICTIONARY.md` that `is_available` and `stock_quantity` are **mutually exclusive alternatives** (unless Business Owner explicitly requests a manual override flag alongside numeric stock).

#### DB-HIGH-003 — `whatsapp_settings` Lacks `is_default` Uniqueness & `is_active` Consistency
- **Severity:** `High`
- **Affected Documents:** `DATABASE-DESIGN.md §2.2`; `DATA-DICTIONARY.md §2`
- **Technical Explanation:** `whatsapp_settings` has `is_default` and `is_active` booleans, but no DB constraint prevents multiple rows from having `is_default = 1` (if `OQ-005` allows multiple numbers) or having `is_default = 1` while `is_active = 0` (which would break `FR-005` default number resolution).
- **Recommended Correction:** Add a unique default constraint (if multi-row `OQ-005` is chosen) and an invariant requiring the default number to be active, or simplify to a single-row configuration if `OQ-005` confirms 1 global number.

#### DB-HIGH-004 — `products.price` `DEFAULT 0` Risk & Soft-Delete Slug Collision (`OQ-014`)
- **Severity:** `High`
- **Affected Documents:** `DATABASE-DESIGN.md §2.6, §6, §8`; `DATA-DICTIONARY.md §6`
- **Technical Explanation:**
  1. `DATA-DICTIONARY.md §6` sets `DEFAULT 0` on `products.price`, whereas `DATABASE-DESIGN.md §2.6` specifies no default. A default of `0` could silently create a `Rp 0` product if an insert path bypasses validation (`BR-003`).
  2. `DATA-DICTIONARY.md §6` defines `UNIQUE (uq_products_slug)` on `slug` alongside conditional `deleted_at`. As noted in `DATABASE-DESIGN.md §8`, this prevents reusing a slug after soft-deletion and does not address `301` redirect / historical URL preservation (`AUD-006`) if a published product's slug is edited.
- **Recommended Correction:** Remove `DEFAULT 0` on `products.price` (require explicit non-negative value on insert). Define the exact MVP slug strategy (e.g., lock or `301`-redirect slug changes; suffix slug on soft-delete or use `is_published` + hard-delete per `OQ-014`).

---

### Medium Findings

#### DB-MED-001 — Redundant Index on `whatsapp_templates.context_id`
- **Severity:** `Medium`
- **Affected Documents:** `DATABASE-DESIGN.md §2.4`; `DATA-DICTIONARY.md §4`
- **Technical Explanation:** `DATABASE-DESIGN.md §2.4` proposes both `UNIQUE(context_id, id)` and `idx_wa_templates_context (context_id)`. In MySQL InnoDB, `context_id` is the leftmost prefix of `UNIQUE(context_id, id)`, making `idx_wa_templates_context` redundant (adds write overhead with zero read benefit).
- **Recommended Correction:** Remove `idx_wa_templates_context` and rely on `uq_wa_templates_context_id_id (context_id, id)`.

#### DB-MED-002 — Cross-Document Inconsistencies (`DATABASE-DESIGN.md` vs. `DATA-DICTIONARY.md` vs. `ERD.md`)
- **Severity:** `Medium`
- **Affected Documents:** `DATABASE-DESIGN.md §2.6, §2.7, §7`; `DATA-DICTIONARY.md §4, §6, §7`; `ERD.md`
- **Technical Explanation:**
  1. `DATABASE-DESIGN.md §2.6` mentions `archived_at / deleted_at`, while `DATA-DICTIONARY.md §6` and `ERD.md` list only `deleted_at`.
  2. `DATABASE-DESIGN.md §2.7` specifies `ON DELETE CASCADE` (hard-delete) / `ON DELETE RESTRICT` (soft-delete) for `product_images.product_id`, while `DATA-DICTIONARY.md §7` omits the `ON DELETE` action.
  3. `DATABASE-DESIGN.md §7` lists `idx_products_category (category_id, is_published)`, which is missing from `DATA-DICTIONARY.md §6`.
  4. `ERD.md` draws `whatsapp_template_contexts |o--|| whatsapp_templates : "active_template_id"` (a template is active for `0 or 1` context, not `1 and only 1`; cardinality should be `|o--o|`).
- **Recommended Correction:** Synchronize all column names, defaults, FK delete rules, index names, and ERD cardinalities across all four documents in Phase 04.3.

#### DB-MED-003 — Missing Index for Admin Product Listing (`FR-014`)
- **Severity:** `Medium`
- **Affected Documents:** `DATABASE-DESIGN.md §7`; `DATA-DICTIONARY.md §6`
- **Technical Explanation:** `DATABASE-DESIGN.md §7` indexes `(is_published, is_available, created_at)` for public catalog queries, but admin product management (`FR-014`) lists all products (including unpublished drafts) typically ordered by `updated_at DESC` or `created_at DESC`. Without an index on `(created_at)` or `(updated_at)`, admin pagination requires a filesort as the table grows.
- **Recommended Correction:** Add `idx_products_admin_list (updated_at)` (or `(created_at)`) to support admin pagination.

#### DB-MED-004 — Bootstrap & Transaction Sequence Not Explicitly Specified for `whatsapp_template_contexts`
- **Severity:** `Medium`
- **Affected Documents:** `DATABASE-DESIGN.md §3.1`
- **Technical Explanation:** `DATABASE-DESIGN.md §3.1` describes bootstrap in prose (`active_template_id = NULL` -> insert templates -> update `active_template_id`) but does not specify that `whatsapp_template_contexts` must reject `active_template_id = NULL` at the application/validation layer after bootstrap, nor does it show the exact SQL transaction sequence for initial creation and concurrent activation.
- **Recommended Correction:** Document the explicit SQL/transaction sequence (see Section 3 below) in Phase 04.3.

---

### Low & Informational Findings

#### DB-LOW-001 — `whatsapp_templates.name` Uniqueness Within a Context
- **Severity:** `Low`
- **Affected Documents:** `DATA-DICTIONARY.md §4`
- **Technical Explanation:** Two templates in the same context can have identical `name` values (e.g., two `"Default Order"` drafts), confusing admins during selection.
- **Recommended Correction:** Consider `UNIQUE(context_id, name)` if admin UX expects distinct template names per context.

#### DB-INFO-001 — `users.email_verified_at` Unused Without Email Verification Requirement
- **Severity:** `Informational`
- **Affected Documents:** `DATA-DICTIONARY.md §1`; `ERD.md`
- **Technical Explanation:** `users.email_verified_at` is included from Laravel's default migration, though `SRS.md` has no email verification requirement for seeded admins. Keeping it is harmless and preserves Laravel compatibility.

---

## 3. WhatsApp Template Lifecycle & Transaction Sequence Verification

### Validity of Selected Parent-Context Design (`DATABASE-DESIGN.md §3.1`)
- **Valid in MySQL 8.0+:**
  - *At-most-one:* **DB-enforced** (single `active_template_id` column).
  - *No cross-context assignment:* **DB-enforced** via composite FK `(id, active_template_id) -> whatsapp_templates(context_id, id)`.
  - *No accidental deletion of active template:* **DB-enforced** via `ON DELETE RESTRICT` on `active_template_id`.
  - *Safe concurrent activation:* **DB-enforced** by locking the permanent context row (`SELECT ... FOR UPDATE`).
  - *At-least-one active template:* **Application/Seeder-enforced** (because `active_template_id` must be nullable during 2-step bootstrap, and `TemplateLifecycleService` prohibits setting it back to `NULL`).
- **Critical Caveat (`DB-CRIT-001`):** The composite FK `ALTER TABLE` fails on SQLite.

### Required Transaction Sequences

**1. Initial Bootstrap (Seeder Transaction):**
```sql
START TRANSACTION;
INSERT INTO whatsapp_template_contexts (id, context_key, name, active_template_id) VALUES (1, 'order', 'Order', NULL);
INSERT INTO whatsapp_templates (id, context_id, name, body) VALUES (1, 1, 'Default Order', 'Halo {business_name}...');
UPDATE whatsapp_template_contexts SET active_template_id = 1 WHERE id = 1;
COMMIT;
```

**2. Atomic Template Activation / Replacement:**
```sql
START TRANSACTION;
SELECT id, active_template_id FROM whatsapp_template_contexts WHERE id = :context_id FOR UPDATE;
-- App verifies target :template_id exists and belongs to :context_id (also enforced by composite FK)
UPDATE whatsapp_template_contexts SET active_template_id = :template_id, updated_at = NOW() WHERE id = :context_id;
COMMIT;
```

---

## 4. MySQL vs. SQLite Compatibility Findings

| Feature | MySQL 8.0+ (InnoDB) | SQLite (Test Engine) | Impact |
|---|---|---|---|
| `ALTER TABLE ... ADD FOREIGN KEY` (Circular FK) | Supported | **Not Supported (Fails)** | Breaks migrations if `Schema::table` adds composite FK on SQLite (`DB-CRIT-001`). |
| `SELECT ... FOR UPDATE` | Row-level pessimistic lock | **Ignored / Unsupported** | SQLite tests do not validate MySQL concurrent locking or deadlock behavior. |
| `BIGINT UNSIGNED` | Enforces `>= 0` | Stored as signed `INTEGER` | Negative-value DB rejection is not tested on SQLite. |
| Case sensitivity on `slug` / `email` | `utf8mb4_unicode_ci` (case-insensitive) | `BINARY` (case-sensitive by default) | Duplicate slug/email case collisions behave differently unless normalized to lowercase in app. |

**Tests That MUST Run Against MySQL:**
1. Full migration & rollback suite (`whatsapp_template_contexts` composite FK + `product_images` constraints).
2. Concurrent template activation & deletion-restriction tests (`ON DELETE RESTRICT`).
3. Case-insensitive `slug` / `email` uniqueness tests.

---

## 5. Migration Readiness Assessment

- **Can migrations be written right now?** **No.**
  1. `DB-CRIT-001` (circular FK vs. SQLite) must be resolved in Phase 04.3.
  2. `DB-HIGH-001`–`DB-HIGH-004` (`product_images` primary uniqueness, `is_available` vs. `stock_quantity`, `whatsapp_settings` default constraint, `products.price` default & slug lifecycle) must be corrected.
  3. Business Owner confirmation is still required for `OQ-002`, `OQ-003`, `OQ-004`, `OQ-005`, `OQ-006`, `OQ-007`, `OQ-009`, `OQ-014` (`OQ-008` for production DB confirmation).
