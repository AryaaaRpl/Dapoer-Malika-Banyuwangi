# PHASE 06.5 — ENGINEERING DECISION & SCOPE REVISION REPORT

**Project:** Dapoer Malika Banyuwangi  
**Date:** 2026-12-07  
**Mode:** Strictly Documentation Only (No code, migrations, models, routes, middleware, or frontend changes)  
**Verdict:** **PASS WITH CONDITIONS**

---

## 1. Executive Summary

Phase 06.5 synchronized the requirements (`SRS.md`), changelog (`SRS-CHANGELOG.md`), decision register (`BUSINESS-DECISION-REGISTER.md`), system architecture (`SYSTEM-ARCHITECTURE.md`), architecture decision records (`ADR-008`–`ADR-011`), and database specifications (`MVP-DATABASE-SCOPE.md`, `DATABASE-DESIGN.md`, `ERD.md`, `DATA-DICTIONARY.md`, `DATABASE-DECISION-LOG.md`) around the **Developer Engineering Baseline**:

- **Authorization:** Admin-only authorization, extensible to RBAC, while preserving the Phase 06.4.1 `/admin` HTTP `403` fail-closed boundary until `OQ-006` is confirmed.
- **Product Images:** Multiple images per product (gallery) with `sort_order`, at most 1 primary image, primary-deletion promotion, and `ADR-004` storage abstraction.
- **Availability:** Boolean `is_available`, strictly distinct from publication/lifecycle states, with zero numeric stock or stock deduction.
- **Categories:** Food-type categories (`categories` + `products.category_id` `ON DELETE RESTRICT`), `is_active` visibility, and `sort_order`.
- **Ordering & Checkout:** Session-based multi-product shopping cart (`FR-020`) feeding one consolidated WhatsApp Click-to-Chat summary (`FR-005`) with server-derived prices/subtotals/totals and manual payment (`BR-001`).
- **Product Lifecycle:** Five distinct states (`Published`, `Unpublished/Draft`, `Archived`, `Soft Deleted`, `Restored`), separating `archived_at` from `deleted_at` and prohibiting permanent deletion in normal CRUD.

Crucially, **all unconfirmed `OQ-*` items remain `PENDING BUSINESS CONFIRMATION`** in `BUSINESS-DECISION-REGISTER.md`. Developer Engineering Decisions are explicitly separated from Business Owner sign-off.

---

## 2. Documents Inspected

- `docs/requirements/SRS.md` (v1.1)
- `docs/requirements/SRS-CHANGELOG.md`
- `docs/requirements/BUSINESS-DECISION-REGISTER.md` (v1.1)
- `docs/architecture/SYSTEM-ARCHITECTURE.md` (v1.0)
- `docs/architecture/adr/ADR-001` through `ADR-007`
- `docs/database/MVP-DATABASE-SCOPE.md` (v1.0)
- `docs/database/DATABASE-DESIGN.md` (v1.1)
- `docs/database/ERD.md` (v1.1)
- `docs/database/DATA-DICTIONARY.md` (v1.1)
- `docs/database/DATABASE-DECISION-LOG.md` (v1.1)
- `docs/frontend/PHASE-06.4-TECHNICAL-READINESS-ASSESSMENT.md`
- `docs/backend/PHASE-06.4.1-IMPLEMENTATION-REPORT.md` & `PHASE-06.4.1-REMEDIATION-REPORT.md`

---

## 3. Documents Created & Modified

### Modified
- `docs/requirements/SRS.md` (`v1.1` → `v1.2`)
- `docs/requirements/SRS-CHANGELOG.md` (added Phase 06.5 revision log)
- `docs/requirements/BUSINESS-DECISION-REGISTER.md` (`v1.1` → `v1.2`)
- `docs/architecture/SYSTEM-ARCHITECTURE.md` (`v1.0` → `v1.1`)
- `docs/database/MVP-DATABASE-SCOPE.md` (`v1.0` → `v1.1`)
- `docs/database/DATABASE-DESIGN.md` (`v1.1` → `v1.2`)
- `docs/database/ERD.md` (`v1.1` → `v1.2`)
- `docs/database/DATA-DICTIONARY.md` (`v1.1` → `v1.2`)
- `docs/database/DATABASE-DECISION-LOG.md` (`v1.1` → `v1.2`)

### Created
- `docs/architecture/adr/ADR-008-product-image-gallery-architecture.md`
- `docs/architecture/adr/ADR-009-session-based-shopping-cart.md`
- `docs/architecture/adr/ADR-010-product-lifecycle-archive-and-soft-delete.md`
- `docs/architecture/adr/ADR-011-boolean-product-availability-model.md`
- `docs/engineering/PHASE-06.5-ENGINEERING-DECISION-REPORT.md` (this report)

*(Zero previous audit reports were overwritten, and zero implementation files were modified.)*

---

## 4. Engineering Decisions & Rationale

| Area | Decision (`ADR`) | Rationale | Classification |
|---|---|---|---|
| **Authorization** | Admin-only boundary (`/admin` `403`), extensible to RBAC | Prevents unrestricted `/admin` access without inventing roles/flags/default accounts while `OQ-006` is open. | **Technical Implementation Constraint** + **Developer Engineering Decision** |
| **Product Images** | Multi-image `product_images` gallery (`ADR-008`) | Supports primary thumbnail + ordered gallery, `primary_product_id` virtual unique constraint, and `ADR-004` storage abstraction without future schema migration. | **Developer Engineering Decision** |
| **Availability** | Boolean `is_available` (`ADR-011`) | Prevents phantom stock depletion under external WhatsApp checkout (`BR-001`) and separates availability from publication/lifecycle. | **Developer Engineering Decision** |
| **Categories** | Food-type `categories` + `products.category_id` (`FR-019`) | Enables food-type browsing/filtering with `ON DELETE RESTRICT` referential integrity. | **Developer Engineering Decision** |
| **Shopping Cart** | Session-based multi-product cart (`ADR-009`, `FR-020`) | Supports multi-item orders with server-derived prices/totals and DB revalidation without DB cart/order tables. | **Developer Engineering Decision** |
| **Product Lifecycle** | Archive + Soft Delete + Restore (`ADR-010`, `FR-014`) | Separates `is_published`, `archived_at`, and `deleted_at`; preserves `active_slug` uniqueness and retains images across archive/soft-delete; prohibits normal-CRUD hard delete. | **Developer Engineering Decision** |
| **Checkout & Payment** | WhatsApp Click-to-Chat + Manual Payment (`ADR-006`, `BR-001`) | Preserves zero-gateway manual checkout; explicitly treats `wa.me` initiation as non-confirmation/non-payment. | **Confirmed Business Rule / Constraint** |

---

## 5. Business Confirmations Still Required

All unresolved `OQ-*` items in `BUSINESS-DECISION-REGISTER.md` retain `PENDING BUSINESS CONFIRMATION` (or `PENDING TECHNICAL DECISION` for `OQ-013`):
- **Schema/Scope Confirmations (`P0`/`P1`):** `OQ-001` (official WA number), `OQ-002` (gallery images), `OQ-003` (boolean availability), `OQ-004` (food-type categories), `OQ-005` (single vs. multi WA number), `OQ-006` (admin/owner access scope), `OQ-007` (stateless handoff vs. inquiry log), `OQ-008` (production hosting/MySQL), `OQ-009` (multi-product cart), `OQ-014` (archive + soft delete).
- **Operational / Policy (`P1`/`P2`):** `OQ-010` (content/photo delivery), `OQ-011` (template wording/fallback), `OQ-012` (launch schedule/NFR acceptance), `OQ-013` (upload size/pixel bounds — Technical Lead), `OQ-015` (password policy/recovery), `OQ-016` (max quantity / `customer_name` length).

---

## 6. Database Schema Impact

- **Preserved Unchanged:** `whatsapp_template_contexts`, `whatsapp_templates` (including `active_context_id` virtual unique constraint), and `users` (no invented `role` column).
- **Added to Proposed Baseline (`7` tables total):** `categories` (`id`, `name`, `slug` unique, `description`, `sort_order`, `is_active`).
- **Updated in Proposed Baseline:**
  - `products`: `category_id` (`FK -> categories(id) ON DELETE RESTRICT`), `is_available` only (removed `stock_quantity` alternative), `archived_at`, `deleted_at`, and `active_slug` (`UNIQUE`).
  - `product_images`: `product_id` (`FK -> products(id) ON DELETE RESTRICT`), `primary_product_id` (`UNIQUE`), `sort_order`, `disk`, `path`.
- **Excluded Intentionally:** No `carts`, `cart_items`, or `orders` tables (`ADR-009`).
- **Compatibility Note:** MySQL 8.0+ compatibility is **not** claimed from conceptual docs alone; live MySQL verification remains required in a subsequent implementation/CI phase (`OQ-008`).

---

## 7. Architecture Impact

- Keeps Laravel 13 modular monolith + Blade SSR + minimal Alpine.js (`ADR-001`, `ADR-002`) with no Redis or microservices (`ADR-005`).
- Adds Category (`FR-019`), Gallery (`FR-015`, `ADR-008`), Lifecycle (`FR-014`, `ADR-010`), and Session Cart (`FR-020`, `ADR-009`) boundaries.
- Preserves separation of authentication and authorization, keeping `/admin` returning `403` (`EnsureAdminAuthorized`) until `OQ-006` is confirmed.

---

## 8. Backward Compatibility Considerations

- Existing Phase 04.3 migrations (`users`, `whatsapp_template_contexts`, `whatsapp_templates`) and Phase 05.x WhatsApp services (`WhatsAppLinkGenerator`, `TemplateLifecycleService`) require **no** breaking schema changes.
- Existing public landing page (`/`, `/sitemap.xml`) and `WhatsAppProductSnapshot` read contract remain compatible; `NullWhatsAppProductProvider` continues to guard public landing until catalog implementation begins.

---

## 9. Risks & Unresolved Issues

1. **Business Owner Sign-Off Pending:** Implementing migrations/UI before Business Owner confirmation of `OQ-002`, `OQ-003`, `OQ-004`, `OQ-006`, `OQ-009`, `OQ-014` risks rework if the owner overrides the Developer Engineering Baseline.
2. **MySQL 8.0+ Concurrency & DDL Verification:** Virtual generated columns (`active_slug`, `primary_product_id`, `active_context_id`) and `InnoDB` `FOR UPDATE` locking remain unverified against a live MySQL instance (`OQ-008`).
3. **Cart Session Expiration & Price Drift:** Mitigated in spec (`FR-020`, `ADR-009`) via mandatory server-side DB revalidation on every cart render and checkout.

---

## 10. Validation Evidence

- **Cross-Document Traceability:** Verified `FR-002`–`FR-005`, `FR-013`–`FR-015`, `FR-019`, `FR-020`, `SEC-002`, `ADR-008`–`ADR-011`, `SRS-CHANGELOG.md`, `BUSINESS-DECISION-REGISTER.md`, `SYSTEM-ARCHITECTURE.md`, `MVP-DATABASE-SCOPE.md`, `DATABASE-DESIGN.md`, `ERD.md`, `DATA-DICTIONARY.md`, and `DATABASE-DECISION-LOG.md` align on all entity names, column names, constraints, and `OQ-*` statuses.
- **Code/Runtime Isolation Check:** Verified via filesystem timestamp check that zero files in `app/`, `bootstrap/`, `config/`, `database/`, `resources/`, `routes/`, or `tests/` were modified during Phase 06.5; only `docs/` files were created or updated.

---

## 11. Explicit Readiness Verdict

**PASS WITH CONDITIONS**

The engineering specification is internally consistent, auditable, and ready to serve as the **technical source of truth** for the next database engineering phase, **conditioned on**:
1. Business Owner confirmation of the open `OQ-*` items (or explicit sponsor authorization to proceed on the Developer Engineering Baseline), and
2. Preserving the `/admin` HTTP `403` boundary until `OQ-006` is resolved.
