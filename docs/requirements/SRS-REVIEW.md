# SRS Quality Review Report
## Project: Dapoer Malika Banyuwangi

**Reviewed Document:** `docs/requirements/SRS.md` (Version 1.0, dated 2026-12-07)  
**Review Date:** 2026-12-07  
**Phase:** Phase 02.1 — Independent SRS Quality Review  
**Reviewer Role:** Senior Software Requirements Engineer  
**Review Outcome:** **Conditionally Ready — Revisions & P0 Business Decisions Required Before System Architecture**

---

## 1. Executive Summary

`docs/requirements/SRS.md` provides a well-structured baseline with clear separation between confirmed business requirements, proposed technical recommendations, and open questions. However, an independent audit identified **2 Critical**, **4 High**, **4 Medium**, and **3 Low** findings that must be resolved to prevent architectural rework, broken traceability, and ambiguous implementation invariants.

The most urgent issues concern:
1. **Broken Open-Question Cross-References (`OQ-009`, `OQ-011`, `OQ-012`)** across multiple functional requirements and the MVP scope table.
2. **WhatsApp Template Lifecycle Ambiguity** (`"exactly one"` vs. `"at most one"` active template per context).
3. **Product Ordering & Cart Scope Contradiction** (multi-item calculation in `FR-005` vs. Post-MVP cart classification in Section 9).
4. **Security & Data-Model Gaps** around input sanitization (`customer_name` newline injection), image size/soft-delete conflicts, admin password/recovery rules, and numeric stock vs. external WhatsApp checkout.

---

## 2. Detailed Findings by Severity

### Critical Findings

#### CRIT-001 — Broken Open-Question Cross-References Across Requirements and Scope
- **Affected IDs:** `FR-006`, `FR-008`, `FR-010`, Section 9 (`MVP Scope & MoSCoW Prioritization`), `OQ-009`, `OQ-011`, `OQ-012`
- **Explanation:** Several requirements reference the wrong `OQ-*` identifier:
  - `FR-006` (line 172) states: `order — Initiating a product order (single or multi-item, pending OQ-011)`. However, `OQ-011` is about registered template variables, whereas single vs. multi-product ordering is **`OQ-009`**.
  - `FR-008` (line 201) states: `Preliminary Variable Examples (Not finalized; pending OQ-012)`. However, `OQ-012` is about project deadline/acceptance conditions; template variables are **`OQ-011`**.
  - `FR-010` (line 235) states: `exact fallback text pending OQ-012` — this should reference **`OQ-011`**.
  - Section 9 (line 502) states: `Multi-item cart before WhatsApp checkout (pending OQ-011)` — this should reference **`OQ-009`**.
- **Recommended Resolution:** Correct all four cross-references (`FR-006` -> `OQ-009`; `FR-008` -> `OQ-011`; `FR-010` -> `OQ-011`; Section 9 -> `OQ-009`) and verify every `OQ-*` pointer across the SRS.

#### CRIT-002 — WhatsApp Template Lifecycle Inconsistency ("Exactly One" vs. "At Most One")
- **Affected IDs:** `FR-005`, `FR-007`, `FR-016`, `BR-002`, `REL-002`
- **Explanation (Investigation Area A):**
  - The business context states: *"Each context may have multiple templates, with **exactly one** active template per context."*
  - However, `BR-002` (marked `Confirmed`) states: *"at most one active template per context at any time"*, and `FR-007` mixes both: *"at most and ideally exactly one template is active per context"*, while `FR-007` Expected Result says *"At most one active template exists"*.
  - **"At most one" (0 or 1)** permits a context to have **zero** active templates (e.g., initial state before seeding, manual deactivation of the active template, or deletion of the active template). This requires runtime fallback handling (`FR-005`) and dashboard alerts (`FR-016`).
  - **"Exactly one" (strictly 1)** requires a strict invariant: (1) all 4 contexts must have seeded/default active templates at deployment, (2) creating the first template for a context auto-activates it (or templates are pre-seeded), (3) deactivating the sole active template directly is prohibited (admins can only switch by activating another template), and (4) deleting the sole active template is prohibited.
- **Recommended Resolution:** Do not silently alter the business rule. Confirm with the Business Owner whether **"exactly one"** (strict invariant, zero-downtime CTAs) or **"at most one"** (allows disabling a context/template) is intended, then align `BR-002`, `FR-007`, `FR-005`, and `FR-016` to match.

---

### High Findings

#### HIGH-001 — Product Ordering Scope Contradiction (Single-Item vs. Multi-Item Cart) & Missing Order Persistence Clarity
- **Affected IDs:** `FR-005`, `FR-008`, Section 9 (`MVP Scope`), `OQ-007`, `OQ-009`
- **Explanation (Investigation Area B):**
  - **Confirmed:** Customers initiate orders via WhatsApp (`BR-001`), prices/totals are computed server-side (`BR-003`), no payment gateway (`OOS-001`), no customer accounts (`OOS-002`).
  - **Contradiction / Undecided:** `FR-005` (lines 157–158) specifies `product_id/items with quantity` and `order_total = sum(unit_price * quantity)`, and `FR-008` includes `order_items`, which assumes **multi-item cart** support. Yet Section 9 classifies *"Multi-item cart before WhatsApp checkout"* as **Post-MVP (`Could Have`)**, while `OQ-009` leaves single-product vs. multi-product ordering undecided.
  - Additionally, `FR-005` does not define upper-bound quantity validation (e.g., max quantity per request or stock cap), nor whether `quantity` is optional/omitted for `product_inquiry` and `availability_inquiry`.
  - Order persistence (`OQ-007`) is also undecided, leaving open whether `FR-005` is purely stateless URL generation or must also write an inquiry/order log record.
- **Recommended Resolution:** Explicitly separate `FR-005` into confirmed **MVP Single-Product Order Initiation** (1 product + quantity from product detail page) vs. conditional **Post-MVP Multi-Item Cart** (`order_items` list), pending `OQ-009` and `OQ-007`. Define quantity bounds and per-context required inputs.

#### HIGH-002 — Product Availability Model & External WhatsApp Checkout Hazard
- **Affected IDs:** `FR-004`, `FR-005`, `BR-005`, `OQ-003`
- **Explanation (Investigation Area C):**
  - `SRS.md` properly flags binary (`available`/`unavailable`) vs. numeric stock as `OQ-003` (P0).
  - However, `SRS.md` does not surface the operational workflow implication of **numeric inventory without on-site payment**: if numeric stock is chosen, clicking "Order via WhatsApp" does not guarantee the customer completes payment on WhatsApp. Auto-decrementing stock on `wa.me` generation risks phantom out-of-stock from abandoned chats, whereas not auto-decrementing requires manual admin updates after WhatsApp payment confirmation.
  - Furthermore, for culinary businesses (made-to-order / pre-order), `unavailable` vs. `pre-order` may matter.
- **Recommended Resolution:** Document the stock-decrement workflow implication under `FR-004` / `OQ-003` so the Business Owner decides both the data model (binary vs. numeric) and stock-update ownership (manual admin update vs. other).

#### HIGH-003 — Security & Input Sanitization Gaps (Template Message Injection, Upload Bounds, Soft-Delete Image Conflict)
- **Affected IDs:** `FR-005`, `FR-013`, `FR-014`, `FR-015`, `SEC-004`, `SEC-005`, `SEC-006`
- **Explanation (Investigation Area F):**
  1. **WhatsApp Message Content Injection:** `FR-005` accepts optional `customer_name` from unauthenticated users and interpolates it into a plain-text WhatsApp message. Neither `FR-005` nor `SEC-004` specifies stripping control characters/newlines (`\r`, `\n`) or enforcing max length on `customer_name` (to prevent a user from injecting fake order lines or totals into the prefilled message).
  2. **Non-Testable File Upload Limits:** `SEC-005` states `max size (e.g., 2–5 MB)` without a fixed limit, and omits maximum image dimensions (width/height in pixels) to guard against image decompression bombs during GD/WebP processing.
  3. **Soft-Delete vs. Image Cleanup Conflict:** `FR-014` says `removes/soft-deletes the product and handles associated images cleanly`, while `FR-015` says `orphaned file is removed from storage`. If soft-delete is used, deleting the image file immediately breaks product restoration; if hard-delete is used, it should be stated explicitly.
  4. **Admin Password Policy & Recovery:** `FR-013` and `SEC-001` omit minimum password length/complexity rules and password reset/recovery mechanism (e.g., email reset vs. Artisan CLI reset).
  5. **WhatsApp Endpoint Method & CSRF:** `FR-005` does not clarify whether WhatsApp URL generation uses `POST` (with CSRF token) for `order` forms vs. `GET` for `general_contact`, and how `SEC-006` rate-limiting applies to each.
- **Recommended Resolution:** Specify concrete max file size & pixel dimensions in `SEC-005`, add plain-text input sanitization (strip newlines/control chars, max length) for `customer_name` in `FR-005`/`SEC-004`, resolve hard-delete vs. soft-delete image retention in `FR-014`/`FR-015`, and define admin password/recovery requirements in `FR-013`.

#### HIGH-004 — Missing Requirement for Official WhatsApp Number Storage & Validation
- **Affected IDs:** `FR-005`, `FR-012`, `ROLE-003`, `ROLE-004`, `OQ-001`, `OQ-005`
- **Explanation:** `FR-005` requires an official business WhatsApp number, and Section 3.2 Permission Matrix lists `Configure Official WhatsApp Number`, but there is **no Functional Requirement** specifying whether the number is configured via `.env` (static) or via an Admin Settings UI (dynamic), nor validation rules (E.164 digits only, no `+`, spaces, or leading `0` in `wa.me/{phone}`).
- **Recommended Resolution:** Add a dedicated requirement (e.g., `FR-018 — Business WhatsApp Number Configuration & Normalization`) tied to `OQ-001` and `OQ-005`.

---

### Medium Findings

#### MED-001 — Admin Dashboard (`FR-016`) Scope & Coupling to Template Rule
- **Affected IDs:** `FR-016`, `FR-007`, Section 9 (`MVP Scope`)
- **Explanation (Investigation Area D):**
  - The business requirements specify *"An admin panel for managing catalog content"* and *"Admin CRUD for products"*, not a metrics dashboard.
  - `FR-016` (Admin Dashboard Overview with catalog counts and missing-active-template alerts) is a **proposed enhancement** (`MVP — Should Have`), not a confirmed requirement. Moreover, if the Business Owner confirms **"exactly one"** active template per context (`CRIT-002`), missing-active-template alerts become unnecessary.
- **Recommended Resolution:** Explicitly label `FR-016` as a proposed UX convenience (minimal `/admin` landing page with navigation + optional summary) and clarify whether it is needed in MVP or can be simplified to redirecting `/admin` to Products/Templates.

#### MED-002 — Performance NFRs Need Measurement Context & Hosting Dependency
- **Affected IDs:** `NFR-001`, `NFR-002`, `NFR-003`, `NFR-004`, `OQ-008`
- **Explanation (Investigation Area E):**
  - `SRS.md` appropriately marks numeric targets (`LCP <= 2.5s`, `INP <= 200ms`, `CLS <= 0.1`, `<= 200 KB`, `TTFB < 300ms`, `12–24 items/page`) as `[Recommended Target]` rather than confirmed SLAs.
  - However, `NFR-001` and `NFR-003` lack **measurement conditions** (e.g., which pages, simulated Lighthouse mobile vs. field data, concurrent load, and dependency on hosting tier `OQ-008` where shared hosting may not sustain `< 300ms` TTFB without full-page caching). `NFR-002` also lacks target thumbnail pixel dimensions.
- **Recommended Resolution:** Add explicit measurement conditions (tool, page scope, concurrency assumption) and tie `NFR-003` feasibility to `OQ-008` hosting confirmation.

#### MED-003 — Acceptance Criteria Gaps on Non-Functional & Edge-Case Requirements
- **Affected IDs:** `FR-001`, `FR-002`, `FR-012`, `FR-014`, `FR-016`, `NFR-006`–`NFR-012`, `REL-001`–`REL-004`
- **Explanation:**
  - `FR-001`, `FR-002`, `FR-012`, and `FR-014` only include happy-path Acceptance Criteria (missing empty-state, pagination boundary, URL length limit, edit/delete, and validation-failure ACs).
  - `FR-016` lists `Alternative / Failure Behavior: N/A`.
  - `NFR-006`–`NFR-012` (SEO) and `REL-001`–`REL-004` have no concrete Acceptance Criteria in Section 5 or Section 8.
- **Recommended Resolution:** Expand Acceptance Criteria for edge/failure paths in Section 4 and add verifiable SEO/Reliability check criteria in Section 8.

#### MED-004 — Traceability Matrix (`Section 13`) Omissions
- **Affected IDs:** Section 13 (`RTM`), `CON-001`–`CON-004`, `ASM-001`–`ASM-004`, `OQ-001`–`OQ-012`
- **Explanation:** Section 13 maps `OBJ-001`–`OBJ-005` to high-level IDs, but does not trace which requirements depend on unresolved `OQ-*` blockers (`OQ-001`–`OQ-004`) or constraints/assumptions (`CON-*`, `ASM-*`), and `US-001`–`US-007` are not mapped 1-to-1 against every `FR-*`.
- **Recommended Resolution:** Add a requirement-to-open-question dependency column (or table) so System Architecture can immediately see which modules are unblocked vs. blocked by `P0` questions.

---

### Low Findings

#### LOW-001 — Currency Formatting Inconsistency in Examples
- **Affected IDs:** `FR-005`, `BR-004`, `US-003`
- **Explanation:** `FR-005` (line 167) writes `50.000` without `Rp`, whereas `US-003` (line 447) writes `Rp 60.000` and `BR-004` writes `Rp 25.000`.
- **Recommended Resolution:** Standardize currency formatting across all examples (e.g., `Rp 50.000`).

#### LOW-002 — Unconfirmed Admin Search/Filter Detail in `FR-014`
- **Affected IDs:** `FR-014`
- **Explanation:** `FR-014` (line 293) includes `(list/search/filter)` for admin product reading, which is a proposed UX detail not explicitly requested in the business brief.
- **Recommended Resolution:** Mark admin product search/filter as `[Proposed / Should Have]` or keep basic list as `Must Have` and search/filter as `Should Have`.

#### LOW-003 — Minor Role Label Mismatch in `US-002`
- **Affected IDs:** `US-002`
- **Explanation:** `US-002` heading (line 433) says `(Public Visitor / Customer)`, while the story body says `As a Customer`.
- **Recommended Resolution:** Align heading and story role label.

---

## 3. Consolidated Questions Requiring Business Owner Confirmation

*(In addition to `OQ-001`–`OQ-012` already in `SRS.md`, the following clarifications are needed from this review)*:

1. **Template Active-State Rule (`CRIT-002`):** Should each WhatsApp context strictly enforce **exactly one** active template at all times (meaning default templates are seeded and the sole active template cannot be deactivated/deleted), or **at most one** (allowing 0 active templates with a public fallback/disabled CTA)?
2. **Single-Product vs. Multi-Product Ordering (`HIGH-001` / `OQ-009`):** For MVP, do customers order **one product at a time** from the product detail page, or must the website support a **multi-product cart** before WhatsApp handoff?
3. **Numeric Stock & External WhatsApp Checkout (`HIGH-002` / `OQ-003`):** If numeric stock is required, who updates stock after a WhatsApp order is initiated (manual admin update after payment confirmation, or another rule)? Also, is a "Pre-Order" status needed?
4. **Product Deletion Policy (`HIGH-003`):** Should deleting a product in admin permanently delete it (and its image file) or archive/soft-delete it (retaining the image for restore)?
5. **Admin Dashboard & Analytics (`MED-001`):** Is a summary dashboard (`FR-016`) needed in MVP, or is direct navigation to Products and WhatsApp Templates sufficient?
6. **NFR Performance Targets (`MED-002`):** Does the Business Owner approve the recommended Core Web Vitals (`LCP <= 2.5s`, `INP <= 200ms`, `CLS <= 0.1`), thumbnail size (`<= 200 KB`), and pagination (`12–24` items/page) targets?

---

## 4. Readiness Assessment for System Architecture

**Assessment:** **NOT YET READY FOR FULL SYSTEM ARCHITECTURE — CONDITIONALLY READY FOR CORE SKELETON ONLY.**

- **What can proceed safely in architecture planning:**
  - Authentication/session boundary (`/admin`), CSRF/XSS/rate-limiting middleware, WhatsApp template engine architecture (safe placeholder registry + validator + plain-text renderer + RFC 3986 URL builder), and SEO infrastructure (`/sitemap.xml`, `/robots.txt`, canonical/JSON-LD strategy).
- **What is blocked until `SRS.md` is updated & P0 decisions are confirmed:**
  - **Database Schema & Migrations:** Blocked by `OQ-002` (single vs. multiple product images), `OQ-003` (binary vs. numeric availability), `OQ-004` (categories table or not), `OQ-005` (single setting vs. multi-WhatsApp numbers), `OQ-007` (order/inquiry log table or not), and `CRIT-002` (template active-state constraint).
  - **Ordering Flow & Cart State:** Blocked by `OQ-009` / `HIGH-001` (stateless single-product order vs. session/client cart).
  - **Deployment & Caching/Storage Design:** Blocked by `OQ-008` (shared hosting vs. VPS/MySQL/local disk).

### Recommended Next Step
Update `docs/requirements/SRS.md` to fix the broken `OQ-*` cross-references (`CRIT-001`) and security/clarity gaps (`HIGH-003`, `HIGH-004`, `MED-001`–`MED-004`), and obtain Business Owner sign-off on the **P0** questions before starting **Phase 03 — System Architecture**.
