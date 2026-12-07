# SRS Remediation Changelog
## Project: Dapoer Malika Banyuwangi

**Document:** `docs/requirements/SRS.md` (v1.0 -> v1.1)  
**Review Baseline:** `docs/requirements/SRS-REVIEW.md`  
**Date:** 2026-12-07  
**Phase:** Phase 02.2 — SRS Remediation

---

## Remediation Log

| Finding ID | Requirement IDs Affected | Change Made | Reason | Status (Confirmed vs. Provisional) |
|---|---|---|---|---|
| **CRIT-001** | `FR-006`, `FR-008`, `FR-010`, Section 9 (`MVP Scope`), `OQ-009`, `OQ-011`, `OQ-012` | Fixed invalid `OQ-*` cross-references: `FR-006` and Section 9 now point to `OQ-009` (single vs. multi-product ordering); `FR-008` and `FR-010` now point to `OQ-011` (registered template variables & fallback text). | Prevent downstream architecture/engineering teams from referencing unrelated open questions. | **Confirmed** (editorial/traceability fix; underlying `OQ-*` decisions remain unresolved). |
| **CRIT-002** | `FR-007`, `BR-002`, `FR-005`, `FR-016`, `REL-002`, `US-006`, `ASM-003` | Updated `BR-002` and `FR-007` to strictly enforce **exactly one active template per supported context** (`order`, `product_inquiry`, `availability_inquiry`, `general_contact`) at all times. Specified initial seeding/bootstrap, atomic replacement via transaction + locking, and prohibition of direct deactivation or deletion of the active template. | Aligns SRS with the agreed business rule and prevents any context from having 0 active templates through ordinary admin operations. | **Confirmed** (business rule agreed in Phase 02.2). |
| **HIGH-001** | `FR-005`, `FR-008`, Section 9 (`MVP Scope`), `OQ-007`, `OQ-009`, `OQ-016` | Clarified that single-product vs. multi-product/cart ordering (`OQ-009`) and order persistence (`OQ-007`) remain unresolved. Kept cart functionality out of confirmed MVP (`Could Have` / conditional). Added `OQ-016` for max quantity and `customer_name` length bounds. | Resolves contradiction between multi-item formula in `FR-005` and Post-MVP cart classification without inventing business decisions. | **Provisional** (pending Business Owner confirmation on `OQ-007`, `OQ-009`, `OQ-016`). |
| **HIGH-002** | `FR-004`, `BR-005`, `OQ-003` | Clarified the distinction between binary availability status and numeric stock quantity. Documented the external-WhatsApp-checkout stock-decrement hazard (abandoned chats vs. manual admin updates) and explicitly excluded automatic stock decrement/reservation assumptions. | Prevents premature inventory automation assumptions and surfaces operational trade-offs for Business Owner decision. | **Provisional** (pending Business Owner confirmation on `OQ-003`). |
| **HIGH-003** | `FR-005`, `FR-013`, `FR-014`, `FR-015`, `SEC-001`, `SEC-003`, `SEC-004`, `SEC-005`, `OQ-013`, `OQ-014`, `OQ-015`, `OQ-016` | Added `customer_name` control-char/newline sanitization (`FR-005`, `SEC-004`) and `POST`+CSRF clarity (`SEC-003`); marked image file size/pixel dimension limits as `TBD` (`OQ-013`); separated hard-delete vs. soft-delete image retention (`FR-014`, `FR-015`, `OQ-014`); marked admin password policy & recovery as `TBD` (`FR-013`, `SEC-001`, `OQ-015`). | Eliminates WhatsApp message injection risks, prevents invented arbitrary limits, and resolves soft-delete vs. image-cleanup conflicts. | **Confirmed** (security principles) / **Provisional** (`OQ-013`–`OQ-016` numeric/policy decisions). |
| **HIGH-004** | `FR-018` *(Added)*, `FR-005`, `FR-012`, `ROLE-003`, `ROLE-004`, `OQ-001`, `OQ-005`, `OQ-006` | Added `FR-018` specifying storage, E.164 international format validation, authorized admin configuration, and consumption of the official business WhatsApp number when generating `wa.me` links. | Closes missing functional requirement for configuring and validating the WhatsApp destination number. | **Provisional** (actual number `OQ-001` and single vs. multi-number `OQ-005` remain unresolved). |
| **MED-001** | `FR-016`, Section 9 (`MVP Scope`) | Reclassified `FR-016` (Admin Dashboard Overview) from `MVP — Should Have` to `Proposed / Could Have` UX enhancement and removed missing-template alerts made redundant by `CRIT-002`. | Prevents unconfirmed dashboard analytics from inflating MVP scope. | **Provisional** (pending stakeholder preference). |
| **MED-002** | `NFR-001`, `NFR-002`, `NFR-003`, `NFR-004`, `OQ-008`, `OQ-012`, `OQ-013` | Added explicit measurement conditions (Lighthouse Mobile simulated 4G, normal concurrency) and hosting-tier dependency (`OQ-008`) to `NFR-001`–`NFR-004`, retaining `[Recommended Target — Pending Approval]` labels. | Makes performance targets testable without turning engineering recommendations into unapproved SLAs. | **Provisional** (pending Business Owner approval via `OQ-012` and hosting `OQ-008`). |
| **MED-003** | `FR-001`, `FR-002`, `FR-012`, `FR-014`, `FR-016`, Section 8 | Added edge-case/failure Acceptance Criteria to `FR-001` (empty featured), `FR-002` (empty catalog & pagination), `FR-012` (URL length handling), `FR-014` (validation failure & update/delete), and `FR-016`. Added SEO/Reliability verification items to Section 8. | Improves testability and sign-off objectivity across functional and non-functional requirements. | **Confirmed** (quality/testability improvement). |
| **MED-004** | Section 13 (`RTM`) | Expanded the Requirement Traceability Matrix with `Constraints / Assumptions` and `Blocking Open Questions` columns, and traced `FR-018` and updated `OQ-*` IDs. | Enables immediate visibility of which requirements are unblocked vs. blocked by `P0`/`P1` decisions before System Architecture. | **Confirmed** (traceability improvement). |
| **LOW-001** | `FR-005` | Standardized currency example in `FR-005` Acceptance Criteria from `50.000` to `Rp 50.000`. | Consistent `IDR` formatting across `FR-005`, `BR-004`, and `US-003`. | **Confirmed** (editorial consistency; `BR-004` currency remains assumed). |
| **LOW-002** | `FR-014`, Section 9 (`MVP Scope`) | Marked admin product `search/filter` explicitly as `[Proposed / Should Have]` in `FR-014` and Section 9. | Distinguishes core CRUD (`Must Have`) from proposed admin UX convenience (`Should Have`). | **Provisional** (scope classification). |
| **LOW-003** | `US-002` | Aligned `US-002` heading from `(Public Visitor / Customer)` to `(Customer)` matching the story body (`As a Customer`). | Removes minor role-label inconsistency. | **Confirmed** (editorial consistency). |

---

## Phase 06.5 — Engineering Decision & Scope Revision (`v1.1` -> `v1.2`)

**Date:** 2026-12-07  
**Phase:** Phase 06.5 — Engineering Decision & Scope Revision

| Change ID | Requirement IDs Affected | Change Made | Reason | Classification & Status |
|---|---|---|---|---|
| **P65-001** | `FR-002`, `FR-019` *(Added)*, `OQ-004`, `§9`, `§13` | Enabled product categories based on food types (`FR-019`) with `is_active` visibility and `sort_order` ordering; updated `FR-002` catalog filtering. | Aligns SRS with Developer Engineering Baseline for browsable food-type categories. | **Developer Engineering Decision** (`OQ-004` remains `PENDING BUSINESS CONFIRMATION`). |
| **P65-002** | `FR-003`, `FR-015`, `OQ-002`, `§9`, `§13` | Adopted multi-image product gallery (`product_images`) with explicit `sort_order`, at most 1 primary image, image deletion fallback/promotion rules, and `ADR-004` storage abstraction. | Supports product photo galleries cleanly without future migration refactoring. | **Developer Engineering Decision** (`OQ-002` remains `PENDING BUSINESS CONFIRMATION`). |
| **P65-003** | `FR-004`, `BR-005`, `OQ-003` | Adopted boolean availability (`is_available`) as the engineering baseline; distinguished availability from publication/lifecycle states; explicitly excluded numeric stock and stock deduction. | Prevents phantom stock depletion under external WhatsApp checkout. | **Developer Engineering Decision** (`OQ-003` remains `PENDING BUSINESS CONFIRMATION`). |
| **P65-004** | `FR-014`, `FR-015`, `OQ-014` | Defined distinct product lifecycle states (`Published`, `Unpublished/Draft`, `Archived`, `Soft Deleted`, `Restored`), separating `archived_at` from `deleted_at`, and prohibiting normal-CRUD permanent deletion. | Prevents accidental data/image loss and eliminates ambiguous lifecycle transitions. | **Developer Engineering Decision** (`OQ-014` remains `PENDING BUSINESS CONFIRMATION`). |
| **P65-005** | `FR-005`, `FR-020` *(Added)*, `BR-001`, `BR-003`, `OQ-009` | Added `FR-020` (Session-Based Multi-Product Shopping Cart) and updated `FR-005` for consolidated WhatsApp checkout summary (`order_items`, server-derived prices/subtotals/`order_total`, cart revalidation on price/availability/lifecycle changes, and explicit non-confirmation/non-payment disclaimer). | Enables multi-item culinary ordering without DB cart/order tables or payment gateway. | **Developer Engineering Decision** (`OQ-009` remains `PENDING BUSINESS CONFIRMATION`). |
| **P65-006** | `FR-013`, `SEC-002`, `ROLE-003`, `ROLE-004`, `OQ-006` | Documented separation of authentication and authorization, preserving the `/admin` HTTP `403` fail-closed boundary while `OQ-006` is unresolved, with admin-only authorization extensible to RBAC. | Aligns SRS with Phase 06.4.1 remediation without inventing roles or default admin accounts. | **Technical Implementation Constraint** (`OQ-006` remains `PENDING BUSINESS CONFIRMATION`). |

---

## Phase 06.5.2 — Product Lifecycle & Category Semantics Remediation (`v1.2` -> `v1.2.1`)

**Date:** 2026-12-07  
**Phase:** Phase 06.5.2 — Remediation of `AUD-P65-001` & `AUD-P65-002`

| Change ID | Requirement IDs Affected | Change Made | Reason | Classification & Status |
|---|---|---|---|---|
| **P652-001** | `FR-014` (`AUD-P65-001`) | Removed `Restored` as a persistent state; defined 4 mutually exclusive states (`Draft`, `Published`, `Archived`, `Soft Deleted`) using `is_published`, `archived_at`, `deleted_at`; defined deterministic transitions (`Publish`, `Unpublish`, `Archive`, `Unarchive` → `Draft`, `Soft Delete` clearing `archived_at`/`is_published`, `Restore` → `Draft` with `active_slug` collision guard). | Resolves `AUD-P65-001` from Phase 06.5.1 audit. | **Developer Engineering Decision** (`OQ-014` remains `PENDING BUSINESS CONFIRMATION`). |
| **P652-002** | `FR-002`, `FR-003`, `FR-004`, `FR-019` (`AUD-P65-002`) | Standardized `categories.is_active` terminology (`Activate category`, `Deactivate category`, `Delete category` only if unreferenced; no "archive category"); clarified inactive categories hide assigned products from public views without mutating product records; unified the 5-part canonical public visibility predicate across catalog, detail, category filter, search, cart, and checkout. | Resolves `AUD-P65-002` from Phase 06.5.1 audit. | **Developer Engineering Decision** (`OQ-003`, `OQ-004` remain `PENDING BUSINESS CONFIRMATION`). |

---

## Phase 06.5.3 — Gallery & Cart Rules Remediation (`v1.2.1` -> `v1.2.2`)

**Date:** 2026-12-07  
**Phase:** Phase 06.5.3 — Remediation of `AUD-P65-003` & `AUD-P65-006`

| Change ID | Requirement IDs Affected | Change Made | Reason | Classification & Status |
|---|---|---|---|---|
| **P653-001** | `FR-015` (`AUD-P65-003`) | Established deterministic gallery invariants: Published products require >= 1 image; Draft may temporarily have 0; primary deletion promotes smallest `sort_order` (tie-broken by smallest `id`) atomically in a transaction; deleting the last image on a Published product requires unpublishing first (`422`); uploading/reordering does not silently replace primary; per-product serialization required. | Resolves `AUD-P65-003` from Phase 06.5.1 audit. | **Developer Engineering Decision** (`OQ-002` remains `PENDING BUSINESS CONFIRMATION`). |
| **P653-002** | `FR-020` (`AUD-P65-006`) | Established deterministic cart behavior: duplicate additions merge into one line (bounded by pending `OQ-016`); mandatory revalidation on render & checkout using Phase 06.5.2 predicate and current DB prices; updated prices surfaced before WhatsApp; cart retained after `wa.me` redirect until explicitly cleared; empty-cart checkout blocked. | Resolves `AUD-P65-006` from Phase 06.5.1 audit. | **Developer Engineering Decision** (`OQ-009`, `OQ-016` remain `PENDING BUSINESS CONFIRMATION`). |
