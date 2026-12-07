# PHASE 06.5.1 — INDEPENDENT ENGINEERING DOCUMENTATION AUDIT

**Project:** Dapoer Malika Banyuwangi  
**Date:** 2026-12-07  
**Audit Mode:** Strictly READ-ONLY (Zero existing files modified; only this audit report created)  
**Final Readiness Verdict:** **PASS WITH CONDITIONS** *(2 High, 3 Medium, 1 Low, and 1 Informational findings identified; remediate High/Medium specification gaps before finalizing Phase 06.6 migrations, and keep unresolved `OQ-*` items pending Business Owner confirmation.)*

---

## 1. Executive Summary

An independent, read-only engineering audit was performed across the Phase 06.5 revised documentation (`SRS.md` v1.2, `BUSINESS-DECISION-REGISTER.md` v1.2, `SRS-CHANGELOG.md`, `SYSTEM-ARCHITECTURE.md` v1.1, `ADR-008`–`ADR-011`, `MVP-DATABASE-SCOPE.md` v1.1, `DATABASE-DESIGN.md` v1.2, `ERD.md` v1.2, `DATA-DICTIONARY.md` v1.2, and `DATABASE-DECISION-LOG.md` v1.2) as well as existing PHP source files for backward compatibility.

The Phase 06.5 documentation successfully preserves the separation between **Developer Engineering Decisions** and **Business Owner Confirmation Required**, keeps `PENDING BUSINESS CONFIRMATION` intact on all unresolved `OQ-*` items, and preserves the Phase 04.3 WhatsApp schema and Phase 06.4.1 `/admin` HTTP `403` boundary.

However, the audit identified **two High-severity specification defects** (`AUD-P65-001` modeling `Restored` as a persistent lifecycle state instead of a transition; `AUD-P65-002` missing category-inactivation product visibility semantics and `archived_at` vs. `is_active` clarity), **three Medium-severity findings** (ambiguous primary-image deletion fallback & zero-image rule; stale sections in `SYSTEM-ARCHITECTURE.md`, `DATA-DICTIONARY.md`, `DATABASE-DESIGN.md`, and `BUSINESS-DECISION-REGISTER.md`; and undocumented `WhatsAppLinkGenerator`/`WhatsAppProductProviderInterface` multi-item extension needed for cart checkout), and **one Low-severity finding** (cart duplicate-add merge and post-handoff cart retention behavior).

---

## 2. Documents & Source Code Inspected

### Documentation (Conceptual Review)
- `docs/requirements/SRS.md` (v1.2)
- `docs/requirements/BUSINESS-DECISION-REGISTER.md` (v1.2)
- `docs/requirements/SRS-CHANGELOG.md`
- `docs/architecture/SYSTEM-ARCHITECTURE.md` (v1.1)
- `docs/architecture/adr/ADR-008-product-image-gallery-architecture.md`
- `docs/architecture/adr/ADR-009-session-based-shopping-cart.md`
- `docs/architecture/adr/ADR-010-product-lifecycle-archive-and-soft-delete.md`
- `docs/architecture/adr/ADR-011-boolean-product-availability-model.md`
- `docs/database/MVP-DATABASE-SCOPE.md` (v1.1)
- `docs/database/DATABASE-DESIGN.md` (v1.2)
- `docs/database/ERD.md` (v1.2)
- `docs/database/DATA-DICTIONARY.md` (v1.2)
- `docs/database/DATABASE-DECISION-LOG.md` (v1.2)

### Codebase (Code-Level Verification for Audit 6)
- `app/Services/WhatsApp/WhatsAppLinkGenerator.php`
- `app/Services/WhatsApp/WhatsAppCustomerInput.php`
- `app/Services/WhatsApp/WhatsAppProductSnapshot.php`
- `app/Services/WhatsApp/NullWhatsAppProductProvider.php`
- `app/Services/WhatsApp/TemplateLifecycleService.php`
- `app/Http/Controllers/Public/HomeController.php`

---

## 3. Audit Findings

### `AUD-P65-001` — `Restored` Incorrectly Modeled as a Persistent State Instead of a Transition
- **Severity:** **High**
- **Document & Section:** `docs/requirements/SRS.md` (`FR-014`, lines 327–332); `docs/architecture/adr/ADR-010-product-lifecycle-archive-and-soft-delete.md` (`Decision`, lines 12–18)
- **Evidence:** Both `FR-014` and `ADR-010` enumerate `Restored` as item #5 in a list of "five distinct, non-ambiguous lifecycle states" (`Published`, `Unpublished / Draft`, `Archived`, `Soft Deleted`, `Restored`). `FR-014` line 332 also leaves post-restore publication behavior non-committal ("recommended `is_published = false` or explicit review before public exposure if slug conflict occurred").
- **Technical Impact:** `Restored` has no distinct database column values (`is_published`, `archived_at`, `deleted_at`) separate from `Unpublished / Draft` or `Published`. Treating a transition as a persistent state creates ambiguity around: (1) whether restoring a soft-deleted product forces `is_published = false` or preserves its prior `is_published` value, (2) whether soft-deleting an already-`Archived` product and restoring it returns to `Archived` or `Unpublished / Draft`, and (3) what happens on `active_slug` collision during restore.
- **Recommended Resolution:** Define **4 persistent states** (`Unpublished / Draft`, `Published`, `Archived`, `Soft Deleted`) and define **Restore** / **Unarchive** explicitly as **transitions** with deterministic post-transition rules (e.g., `restore()` clears `deleted_at` and forces `is_published = false` for safety; `unarchive()` clears `archived_at` and sets `is_published = false` or preserves explicit admin intent; reject `restore()` with `422` if `active_slug` collides unless slug is updated). See Section 4 below.
- **Blocks Phase 06.6?** **Yes (Conditional)** — Must be clarified before implementing `Product` model lifecycle methods/states in Phase 06.6+.

### `AUD-P65-002` — Missing Category Lifecycle & Inactive-Category Visibility Semantics
- **Severity:** **High**
- **Document & Section:** `docs/requirements/SRS.md` (`FR-019`, lines 414–430); `docs/database/DATABASE-DESIGN.md` (`§2.5`, `§7`); `docs/database/DATA-DICTIONARY.md` (`§5`)
- **Evidence:**
  1. `FR-019` line 421 states "Inactive categories are hidden from public filter tabs" but does **not** define whether published products assigned to an inactive category (`categories.is_active = 0`) remain visible on `/products` and `/products/{slug}` or are hidden (`404`).
  2. `FR-019` line 422 states "Deleting or archiving a category that still has products assigned must be restricted (`ON DELETE RESTRICT` / validation guard)", yet `categories` in `ERD.md` and `DATA-DICTIONARY.md` has only `is_active` (no `archived_at` or `deleted_at`), leaving category archival vs. deletion indistinguishable.
  3. `DATABASE-DESIGN.md` `§7` defines `idx_products_category` on `(category_id, is_published)` and `idx_products_public_catalog` on `(is_published, is_available, created_at)` without covering `archived_at` and `deleted_at`, which are required by `scopePubliclyVisible()`.
- **Technical Impact:** Ambiguous catalog queries (`PublicProductController`), potential accidental hiding of live products when a category is toggled inactive, and suboptimal index selectivity once `archived_at`/`deleted_at` filters are applied.
- **Recommended Resolution:** Explicitly specify in `FR-019` whether `categories.is_active = 0` hides only the category filter tab or also hides its products (recommended: either block deactivating a category with published products, or clarify that `is_active = 0` hides only the filter tab while product publication remains controlled by `products.is_published`/`archived_at`/`deleted_at`). Clarify that categories use `is_active` + `ON DELETE RESTRICT` (no separate `archived_at` unless needed), and align `DATABASE-DESIGN.md` `§7` indexes with `archived_at`/`deleted_at`.
- **Blocks Phase 06.6?** **Yes (Conditional)** — Index definitions and category-deactivation semantics should be clarified before writing migrations/queries.

### `AUD-P65-003` — Ambiguous Primary-Image Deletion Rule & Zero-Image Published Product Edge Case
- **Severity:** **Medium**
- **Document & Section:** `docs/requirements/SRS.md` (`FR-015`, line 362); `docs/architecture/adr/ADR-008-product-image-gallery-architecture.md` (`Decision`)
- **Evidence:** `FR-015` line 362 states: "the lowest-`sort_order` remaining image is automatically promoted to primary (or the admin must designate another primary)", whereas `ADR-008` commits strictly to automatic promotion. Neither document specifies tie-breaking when two images share the same `sort_order` (default `0`), nor whether a **published** product is permitted to have `0` images if its sole image is deleted.
- **Technical Impact:** Implementers face conflicting specifications (auto-promote vs. validation rejection) and undefined tie-break order (`sort_order ASC, id ASC`).
- **Recommended Resolution:** Standardize on deterministic auto-promotion (`ORDER BY sort_order ASC, id ASC`) inside `DB::transaction()`, and explicitly state whether deleting the last remaining image on a published product is permitted (with placeholder fallback) or blocked (`422`) until unpublished.
- **Blocks Phase 06.6?** **No** (does not block schema DDL; must be resolved before Phase 06.6+ gallery controller implementation).

### `AUD-P65-004` — Stale Pre-Phase-06.5 Sections Across Cross-Referenced Documents
- **Severity:** **Medium**
- **Document & Section:**
  - `docs/architecture/SYSTEM-ARCHITECTURE.md` (`§5.3`, `§5.5`, `§9` lines 385–394)
  - `docs/database/DATA-DICTIONARY.md` (`§5` lines 55–66)
  - `docs/database/DATABASE-DESIGN.md` (`§8` lines 158–167)
  - `docs/requirements/BUSINESS-DECISION-REGISTER.md` (`§4`, `§6` lines 369–383)
- **Evidence:**
  - `SYSTEM-ARCHITECTURE.md` `§9` still describes `OQ-002`–`OQ-014` using pre-Phase-06.5 binary framing (e.g., "Single `image_path` column vs. `product_images`", "Single-product form vs. session/client multi-item cart") and `§5.3`/`§5.5` sequence diagrams still show single-product `product_id, quantity` and single `image file` upload.
  - `DATA-DICTIONARY.md` `§5` marks all `categories` columns `Final Schema Blocked` while `products.category_id` (`§6`) is marked `Engineering Baseline (OQ-004)`.
  - `DATABASE-DESIGN.md` `§8` line 160 still states `users`: "Final role/recovery columns wait on `OQ-006`, `OQ-015`" even though `§2.1` removed the `role` column.
  - `BUSINESS-DECISION-REGISTER.md` `§6` Readiness Matrix still marks `Categories: Blocked` and `Orders / Cart: Blocked` without reflecting the Phase 06.5 Engineering Baseline.
- **Technical Impact:** Risk of future implementers reading `§9` or `§5` of `SYSTEM-ARCHITECTURE.md` or `§5`/`§8` of the database docs and implementing the superseded single-product/no-category design.
- **Recommended Resolution:** Synchronize those remaining sections with the Phase 06.5 Engineering Baseline (while preserving `PENDING BUSINESS CONFIRMATION` on `OQ-*`).
- **Blocks Phase 06.6?** **No** (documentation synchronization debt; should be cleaned up prior to implementation).

### `AUD-P65-005` — Undocumented `WhatsAppLinkGenerator` & `WhatsAppProductProviderInterface` Multi-Item Extension
- **Severity:** **Medium** *(Code-Verified)*
- **Document & Section:** `docs/engineering/PHASE-06.5-ENGINEERING-DECISION-REPORT.md` (`§8`); `docs/architecture/SYSTEM-ARCHITECTURE.md` (`§4.2`, `§6`); inspected PHP files `app/Services/WhatsApp/WhatsAppLinkGenerator.php`, `WhatsAppCustomerInput.php`, `WhatsAppProductSnapshot.php`, `NullWhatsAppProductProvider.php`
- **Evidence:** Code inspection confirms `WhatsAppCustomerInput` accepts only `?int $productId`, `?int $quantity`, `?string $customerName`, and `WhatsAppProductProviderInterface` exposes only `findPublishedById(int $productId): ?WhatsAppProductSnapshot`. Additionally, `WhatsAppProductSnapshot` has `isAvailable` and `isPublished` without explicit `archived_at`/`deleted_at` fields.
- **Technical Impact:** Existing single-product code (`general_contact`, `product_inquiry`, `availability_inquiry`) remains backward compatible, **but** multi-product cart checkout (`FR-020`, `ADR-009`) cannot use `WhatsAppCustomerInput::$productId` as-is; it requires a cart/multi-item input DTO + batch product lookup (`findPublishedByIds()`) + `order_items` formatter, and the future Eloquent provider **must** enforce `archived_at IS NULL AND deleted_at IS NULL` inside `findPublishedById`/`findPublishedByIds`.
- **Recommended Resolution:** Document the non-breaking extension contract on `WhatsAppLinkGenerator` / `WhatsAppProductProviderInterface` for multi-item cart checkout and mandate `scopePubliclyVisible()` in the future Eloquent provider.
- **Blocks Phase 06.6?** **No** (does not block database migrations; required for cart checkout implementation).

### `AUD-P65-006` — Unspecified Cart Duplicate-Add Merge & Post-Checkout Cart Clearing Rules
- **Severity:** **Low**
- **Document & Section:** `docs/requirements/SRS.md` (`FR-020`, lines 431–452); `docs/architecture/adr/ADR-009-session-based-shopping-cart.md`
- **Evidence:** `FR-020` and `ADR-009` do not specify: (1) whether adding an already-present `product_id` increments/merges the quantity (subject to the `OQ-016` max cap) or replaces it, and (2) whether `POST /whatsapp/initiate` clears the session cart on redirect (given that `wa.me` handoff is not confirmation of sending or payment).
- **Technical Impact:** Minor UX inconsistency risk during cart controller implementation.
- **Recommended Resolution:** Define additive quantity merge (clamped/validated against `OQ-016` max cap) and explicitly specify whether cart persists until manual clear or clears upon checkout redirect (with user confirmation/undo).
- **Blocks Phase 06.6?** **No**.

### `AUD-P65-007` — MySQL 8.0+ Virtual Column & Concurrency Compatibility Remains Conceptual Only
- **Severity:** **Informational**
- **Document & Section:** `docs/database/DATABASE-DESIGN.md` (`§1`, `§2.6`, `§2.7`, `§3.1`); `docs/architecture/adr/ADR-008-product-image-gallery-architecture.md`; `docs/architecture/adr/ADR-010-product-lifecycle-archive-and-soft-delete.md`
- **Evidence:** `FINAL-DATABASE-VALIDATION.md` verified virtual generated columns (`active_context_id`, `primary_product_id`, `active_slug`) on SQLite `3.54.1` only. No live MySQL 8.0+ server was executed locally (`OQ-008` open).
- **Technical Impact:** MySQL 8.0+ DDL and `InnoDB` `FOR UPDATE` locking remain unverified at runtime until CI/staging MySQL testing is performed.
- **Recommended Resolution:** Keep MySQL compatibility qualified as "candidate / unverified at runtime" until executed against a live MySQL 8.0+ instance.
- **Blocks Phase 06.6?** **No** (must be verified prior to production release).

---

## 4. Lifecycle Transition Analysis (Audit 1)

### Current Defect
`SRS.md` (`FR-014`) and `ADR-010` list `Restored` alongside `Published`, `Unpublished / Draft`, `Archived`, and `Soft Deleted`. `Restored` is a **transition**, not a persistent state.

### Proposed Clear State & Transition Model *(Audit Recommendation Only — Not Applied to Files)*

**Persistent States (4 mutually clear combinations):**

| Persistent State | `is_published` | `archived_at` | `deleted_at` | Publicly Visible? | `/products/{slug}` |
|---|---|---|---|---|---|
| **Unpublished / Draft** | `0` | `NULL` | `NULL` | No | `404` |
| **Published** | `1` | `NULL` | `NULL` | Yes (if `categories.is_active` policy satisfied) | `200` |
| **Archived** | `0` or `1` *(hidden)* | `NOT NULL` | `NULL` | No | `404` |
| **Soft Deleted** | `0` or `1` *(hidden)* | `NULL` or `NOT NULL` | `NOT NULL` | No | `404` |

**Transitions:**
1. **Publish:** `Unpublished / Draft` → `Published` (`is_published = 1`).
2. **Unpublish:** `Published` → `Unpublished / Draft` (`is_published = 0`).
3. **Archive:** `Unpublished / Draft` or `Published` → `Archived` (`archived_at = now()`, recommended `is_published = 0` or ignored by `scopePubliclyVisible()`).
4. **Unarchive (Transition):** `Archived` → `Unpublished / Draft` (`archived_at = NULL`, `is_published = 0` for safe review before re-publishing).
5. **Soft Delete:** Any non-deleted state → `Soft Deleted` (`deleted_at = now()`; `active_slug` becomes `NULL`, freeing the slug for reuse).
6. **Restore (Transition):** `Soft Deleted` → `Unpublished / Draft` (or `Archived` if `archived_at IS NOT NULL`), clearing `deleted_at = NULL` and forcing `is_published = 0`. **Precondition:** Reject with `422` if another non-deleted row currently holds the same `active_slug`.
7. **Permanent Delete:** Explicitly prohibited in normal CRUD (`FR-014`).

**Slug Reuse:**
- Archiving keeps `deleted_at IS NULL`, so `active_slug` remains reserved (archived products keep their slug).
- Soft deletion sets `deleted_at`, making `active_slug = NULL`, allowing slug reuse without colliding with soft-deleted rows.

---

## 5. Database Constraint Analysis (Audits 2, 3, 5)

| Table | Constraint / Feature | Assessment |
|---|---|---|
| `product_images` | `primary_product_id` (`CASE WHEN is_primary = 1 THEN product_id ELSE NULL END`) + `UNIQUE(primary_product_id)` | Sound relational enforcement of at-most-one primary image (`DB-HIGH-001`). Requires `DB::transaction()` when switching primary (unset old before setting new) and `DB::afterCommit()` for file deletion. |
| `product_images` | `product_id FK ON DELETE RESTRICT` | Consistent with archive/soft-delete retention (`ADR-010`); prevents accidental cascade deletion of image metadata if `forceDelete()` were ever invoked accidentally. |
| `categories` | `uq_categories_slug` (`UNIQUE(slug)`) | Sound. Missing explicit rule on `categories.is_active = 0` impact on assigned products (`AUD-P65-002`). |
| `products` | `category_id FK ON DELETE RESTRICT` | Sound; prevents deleting categories with products. |
| `products` | `active_slug` (`CASE WHEN deleted_at IS NULL THEN slug ELSE NULL END`) + `UNIQUE(active_slug)` | Sound for `SoftDeletes` slug reuse; restore must guard against `active_slug` collisions. |
| `products` | Indexes (`§7` of `DATABASE-DESIGN.md`) | `idx_products_public_catalog` and `idx_products_category` omit `archived_at` and `deleted_at` (`AUD-P65-002`). |
| `whatsapp_template_contexts` & `whatsapp_templates` | Phase 04.3 schema (`active_context_id` virtual unique, `ON DELETE RESTRICT`) | Preserved intact without modification. |

*Compatibility Note:* Virtual generated column compatibility is empirically verified on SQLite `3.54.1` (`FINAL-DATABASE-VALIDATION.md`); live MySQL 8.0+ compatibility remains conceptual/unexecuted (`AUD-P65-007`).

---

## 6. Cart Consistency Analysis (Audit 4)

- **Session Storage (`ADR-009`, `FR-020`):** Stores only `product_id` and validated positive integer `quantity` (no DB `carts`/`orders` tables). Session expiration resets cleanly to an empty cart.
- **Server-Authoritative Pricing & Tampering Resistance:** Client prices/subtotals/totals are ignored (`BR-003`). Server computes `unit_price * quantity` and `order_total` from DB records.
- **Revalidation During Both Render and Checkout:** `FR-020` and `ADR-009` explicitly require DB revalidation on **both** cart page rendering and WhatsApp checkout submission (`POST`), detecting price changes, `is_available = false`, and unpublished/archived/soft-deleted products.
- **Minor Gap (`AUD-P65-006`):** Duplicate-add quantity merge cap and post-handoff cart retention/clearing behavior should be specified before controller implementation.

---

## 7. Cross-Document Traceability (Audit 5)

- `FR-002`–`FR-005`, `FR-013`–`FR-015`, `FR-019`, `FR-020`, `SEC-002`, and `ADR-008`–`ADR-011` trace cleanly across `SRS.md`, `SRS-CHANGELOG.md`, and `ERD.md`.
- **Remaining Drift (`AUD-P65-004`):** `SYSTEM-ARCHITECTURE.md` (`§5.3`, `§5.5`, `§9`), `DATA-DICTIONARY.md` (`§5`), `DATABASE-DESIGN.md` (`§8`), and `BUSINESS-DECISION-REGISTER.md` (`§6`) still contain pre-Phase-06.5 wording/statuses that should be synchronized.
- **Governance Check:** `BUSINESS-DECISION-REGISTER.md` correctly keeps all unresolved `OQ-*` items at `PENDING BUSINESS CONFIRMATION` (zero false `APPROVED` entries).

---

## 8. Backward Compatibility Analysis (Audit 6 — Code-Verified)

| Component | Verification Method | Compatibility Status |
|---|---|---|
| **Phase 04.3 WhatsApp Migrations** (`whatsapp_template_contexts`, `whatsapp_templates`, `users`) | Conceptual + Schema comparison | **Compatible** — No schema changes required; `active_context_id` and `ON DELETE RESTRICT` preserved. |
| **`TemplateLifecycleService`** | Code-inspected (`TemplateLifecycleService.php`) | **Compatible** — Unaffected by catalog/cart changes; `AUD-P54-001` lock order verified in Phase 06.4.1. |
| **`HomeController` & Existing Landing Page** | Code-inspected (`HomeController.php`) | **Compatible** — Uses `general_contact` and `featuredProducts = []`; unaffected until catalog provider is wired. |
| **`NullWhatsAppProductProvider`** | Code-inspected (`NullWhatsAppProductProvider.php`) | **Compatible** — Safely returns `null` for `findPublishedById()`. |
| **`WhatsAppProductSnapshot`** | Code-inspected (`WhatsAppProductSnapshot.php`) | **Compatible with Condition** — Future Eloquent provider must filter `is_published = 1 AND archived_at IS NULL AND deleted_at IS NULL` before constructing snapshot. |
| **`WhatsAppLinkGenerator` & `WhatsAppCustomerInput`** | Code-inspected (`WhatsAppLinkGenerator.php`, `WhatsAppCustomerInput.php`) | **Extension Needed (`AUD-P65-005`)** — Single-product contexts remain compatible, but multi-product cart checkout (`FR-020`) requires a new multi-item input/batch-lookup extension. |

---

## 9. Remediation Priorities

1. **P0 (Before Phase 06.6 Implementation):**
   - Fix `AUD-P65-001`: Reclassify `Restored` as a transition (not a persistent state) and mandate deterministic `is_published = 0` + `active_slug` collision guard on restore/unarchive.
   - Fix `AUD-P65-002`: Define `categories.is_active = 0` behavior on assigned products, clarify category archival vs. deletion, and include `archived_at`/`deleted_at` in `DATABASE-DESIGN.md` `§7` catalog indexes.
2. **P1 (Before Controller / Migration Coding):**
   - Fix `AUD-P65-004`: Synchronize stale sections in `SYSTEM-ARCHITECTURE.md` (`§5.3`, `§5.5`, `§9`), `DATA-DICTIONARY.md` (`§5`), `DATABASE-DESIGN.md` (`§8`), and `BUSINESS-DECISION-REGISTER.md` (`§6`).
   - Fix `AUD-P65-003` & `AUD-P65-005`: Standardize primary-image auto-promotion tie-breaker (`sort_order ASC, id ASC`), zero-image published product rule, and document `WhatsAppLinkGenerator` multi-item cart extension.
3. **P2 (Before Cart Controller Implementation):**
   - Fix `AUD-P65-006`: Define duplicate-add quantity merge and post-checkout cart retention behavior.

---

## 10. Final Readiness Verdict

**PASS WITH CONDITIONS**

Phase 06.5 documentation establishes a coherent, auditable engineering baseline that preserves Business Owner decision boundaries and backward compatibility with Phase 04.3–06.4.1 code. Proceeding to Phase 06.6 is conditioned on:
1. Resolving `AUD-P65-001` and `AUD-P65-002` (plus `AUD-P65-004` cross-document drift) so lifecycle states, category visibility, and index definitions are unambiguous,
2. Obtaining Business Owner confirmation (or explicit sponsor authorization to build on the Developer Engineering Baseline) for open `OQ-*` items, and
3. Maintaining the `/admin` HTTP `403` boundary until `OQ-006` is resolved.
