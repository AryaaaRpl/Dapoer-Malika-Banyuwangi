# PHASE 06.5.2 — PRODUCT LIFECYCLE & CATEGORY SEMANTICS REMEDIATION REPORT

**Project:** Dapoer Malika Banyuwangi  
**Date:** 2026-12-07  
**Mode:** Documentation Only (Zero application code, migrations, models, controllers, routes, or runtime changes)  
**Verdict:** **PASS WITH CONDITIONS**

---

## 1. Findings Addressed

This phase remediated the two **High-severity** findings from `docs/audits/PHASE-06.5.1-INDEPENDENT-DOCUMENTATION-AUDIT.md`:
1. **`AUD-P65-001` — Product Lifecycle Semantics:** Removed `Restored` as a persistent state; defined 4 mutually exclusive effective states (`Draft`, `Published`, `Archived`, `Soft Deleted`) over `is_published`, `archived_at`, and `deleted_at` without a redundant `status` column; specified deterministic transitions and `active_slug` collision handling.
2. **`AUD-P65-002` — Category Lifecycle & Visibility Semantics:** Standardized `categories.is_active` (`Activate category`, `Deactivate category`, `Delete category` only if unreferenced — no `archived_at` and no "archive category" terminology); defined how inactive categories hide assigned products from public views without mutating product rows; aligned `DATABASE-DESIGN.md` `§7` catalog/category indexes with `archived_at` and `deleted_at`.

---

## 2. Documents Modified & Created

### Modified
- `docs/requirements/SRS.md` (`FR-002`, `FR-003`, `FR-004`, `FR-014`, `FR-019`, `FR-020`)
- `docs/requirements/SRS-CHANGELOG.md` (added Phase 06.5.2 log `P652-001`, `P652-002`)
- `docs/architecture/adr/ADR-010-product-lifecycle-archive-and-soft-delete.md`
- `docs/architecture/SYSTEM-ARCHITECTURE.md` (`§4.2` module boundaries)
- `docs/database/DATABASE-DESIGN.md` (`§2.5`, `§6`, `§7`)
- `docs/database/DATA-DICTIONARY.md` (`§5` `categories`)

### Created
- `docs/engineering/PHASE-06.5.2-REMEDIATION-REPORT.md` (this report)

*(No unrelated ADRs, previous audit reports, or implementation files were modified. `BUSINESS-DECISION-REGISTER.md`, `ERD.md`, `MVP-DATABASE-SCOPE.md`, and `DATABASE-DECISION-LOG.md` required no edits for these two findings and remain consistent.)*

---

## 3. Canonical Product Lifecycle Model (`AUD-P65-001`)

Persisted fields: `is_published` (`boolean`), `archived_at` (`timestamp|null`), `deleted_at` (`timestamp|null`). No redundant `status` column is introduced. **`Restored` is NOT a persistent state.**

| Effective State | `is_published` | `archived_at` | `deleted_at` | Publicly Visible? |
|---|---|---|---|---|
| **Draft** | `false` | `NULL` | `NULL` | No (`404`) |
| **Published** | `true` | `NULL` | `NULL` | Only if `is_available = true` & `categories.is_active = true` |
| **Archived** | `false` or `true` | `NOT NULL` | `NULL` | Never (`404`) |
| **Soft Deleted** | `false` | `NULL` | `NOT NULL` | Never (`404`) |

---

## 4. Deterministic Transition Rules

| Operation | Allowed Source State(s) | Target State | Field Mutations & Guards |
|---|---|---|---|
| **Publish** | `Draft` | `Published` | Sets `is_published = true` (`archived_at` & `deleted_at` must be `NULL`). |
| **Unpublish** | `Published` | `Draft` | Sets `is_published = false`. |
| **Archive** | `Draft`, `Published` | `Archived` | Sets `archived_at = now()`, `deleted_at = NULL`; retains images. |
| **Unarchive** | `Archived` | `Draft` | Clears `archived_at = NULL`, forces `is_published = false` (never auto-publishes). |
| **Soft Delete** | `Draft`, `Published`, `Archived` | `Soft Deleted` | Sets `deleted_at = now()`, clears `archived_at = NULL`, forces `is_published = false` (no simultaneously archived + deleted state); retains images. |
| **Restore** | `Soft Deleted` | `Draft` | Verifies `active_slug` uniqueness first; if no collision, clears `deleted_at = NULL`, `archived_at = NULL`, forces `is_published = false` (never auto-publishes). |
| **Permanent Delete** | *None* | *Prohibited* | Prohibited in normal CRUD and outside MVP scope. |

---

## 5. Slug Uniqueness Behavior (`active_slug`)

- `active_slug` (`CASE WHEN deleted_at IS NULL THEN slug ELSE NULL END`) with `UNIQUE(active_slug)` reserves slugs for all non-soft-deleted products (`Draft`, `Published`, and `Archived`).
- Soft deletion sets `deleted_at` and turns `active_slug` to `NULL`, freeing the slug for reuse without losing trashed history.
- If another non-deleted product reuses that slug, restoring the soft-deleted product **fails safely (`422`)**, preserves the trashed record, and never overwrites or steals the active slug until the admin explicitly updates the slug.
- Generated-column behavior and unique constraints require later live MySQL 8.0+ verification (`OQ-008`).

---

## 6. Category Semantics (`AUD-P65-002`)

- Uses `categories.is_active` only (no `categories.archived_at`, no category soft-delete, and no "archive category" terminology).
- **Operations:** `Activate category`, `Deactivate category`, `Delete category (only if unreferenced)`.
- **Deactivation (`is_active = false`):** Hides the category from public navigation/filters and excludes its products from public catalog, product detail (`404`), and public search **without** deleting, archiving, unpublishing, or soft-deleting the product rows. Admins continue to see and manage those products in `/admin`.
- **Reactivation (`is_active = true`):** Restores public eligibility for products that independently satisfy publication, availability, and lifecycle requirements.
- **Deletion (`ON DELETE RESTRICT`):** Database FK + admin guard block deleting any category referenced by products (no cascade delete); admins must reassign products first.

---

## 7. Canonical Public Visibility Predicate

A product is publicly visible **only** when all five conditions hold:

1. `is_published = true`
2. `is_available = true`
3. `archived_at IS NULL`
4. `deleted_at IS NULL`
5. Its category is active (`categories.is_active = true`)

This identical predicate applies across: **Catalog listing**, **Product detail**, **Category filtering**, **Public search**, **Cart rendering**, and **WhatsApp checkout validation**. Admin views may display unavailable, unpublished, archived, and soft-deleted products according to authorization boundaries.

---

## 8. Validation Evidence

- Verified via `Select-String` across `SRS.md`, `SYSTEM-ARCHITECTURE.md`, `ADR-010`, `DATABASE-DESIGN.md`, and `DATA-DICTIONARY.md` that zero occurrences of `"archive category"`, `"archiving a category"`, or `Restored` as a persistent state remain.
- Verified via filesystem timestamp check that zero files in `app/`, `config/`, `database/`, `resources/`, `routes/`, or `tests/` were modified during Phase 06.5.2.
- Verified all `FR-*` IDs (`FR-002`, `FR-003`, `FR-004`, `FR-014`, `FR-019`, `FR-020`) and `BUSINESS-DECISION-REGISTER.md` `PENDING BUSINESS CONFIRMATION` statuses remain intact.

---

## 9. Remaining Business Decisions

All unresolved `OQ-*` items in `docs/requirements/BUSINESS-DECISION-REGISTER.md` remain `PENDING BUSINESS CONFIRMATION` (notably `OQ-001`–`OQ-009`, `OQ-014`–`OQ-016`; `OQ-013` remains `PENDING TECHNICAL DECISION`).

---

## 10. Explicit Verdict

**PASS WITH CONDITIONS**

`AUD-P65-001` and `AUD-P65-002` are fully resolved across requirements, architecture, ADR-010, database design, and data dictionary. Advancing to Phase 06.5.3 / Phase 06.6 remains conditioned on Business Owner confirmation (or explicit sponsor authorization to build on the Developer Engineering Baseline), preserving the `/admin` HTTP `403` boundary until `OQ-006` is resolved, and later live MySQL 8.0+ verification of generated columns (`active_slug`, `primary_product_id`, `active_context_id`).
