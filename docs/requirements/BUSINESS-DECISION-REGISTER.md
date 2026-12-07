# Business Decision Register
## Project: Dapoer Malika Banyuwangi

---

## 1. Document Information

- **Document Purpose:** Formal register tracking all unresolved decisions (`OQ-001` through `OQ-016`) affecting requirements, system architecture, database engineering (Phase 04), implementation scope, and deployment. This register separates **Business Decisions**, **Technical Decisions**, **Shared Decisions**, and **Operational Decisions**, and distinguishes conceptual design, preliminary schema, and migration-ready final schema.
- **Source Documents:**
  - `docs/requirements/SRS.md` (v1.1)
  - `docs/requirements/SRS-REVIEW.md`
  - `docs/requirements/SRS-CHANGELOG.md`
  - `docs/architecture/SYSTEM-ARCHITECTURE.md` (v1.0)
  - `docs/architecture/adr/ADR-001` through `ADR-007`
- **Version:** 1.2 (Phase 06.5 Engineering Baseline Revision)
- **Current Status:** Active — Developer Engineering Baseline Established; Pending Business Owner Sign-Off
- **Last Updated:** 2026-12-07

---

## 2. Decision Status & Classification Definitions

### 2.1 Decision Statuses

| Status | Meaning |
|---|---|
| `PENDING BUSINESS CONFIRMATION` | Decision requires explicit confirmation or input from the Business Owner / Project Sponsor. Cannot be assumed by engineering. |
| `PENDING TECHNICAL DECISION` | Decision falls within Technical Lead / engineering authority (within business & infrastructure constraints) and awaits technical finalization. |
| `APPROVED` | Explicitly confirmed and signed off with documented evidence and approval date. *(None of `OQ-001`–`OQ-016` currently hold this status.)* |
| `REJECTED` | Proposed option explicitly declined by the decision authority. |
| `DEFERRED` | Intentionally postponed to a post-MVP phase with explicit stakeholder agreement. |
| `NOT APPLICABLE` | Decision no longer applies due to another confirmed decision. |

### 2.2 Decision Type & Schema Impact Classifications

- **Decision Types:** `Business Decision`, `Technical Decision`, `Shared Decision`, `Operational Decision`.
- **Database Schema Impact Levels:**
  - `Conceptual Design Blocker`: Prevents defining core entities/relationships in the conceptual model.
  - `Preliminary Schema Dependency`: Affects optional/secondary columns or relationships, while core table drafting can proceed.
  - `Final Schema Blocker`: Prevents finalizing exact tables, columns, foreign keys, and constraints for migrations.
  - `Implementation-Only Dependency`: Affects validation, seeding, or application logic; does **not** block relational schema design.
  - `No Database Impact`: Configuration value, content, or schedule item with no schema impact.

### 2.3 Phase 06.5 Decision Classification (Engineering Baseline vs. Business Sign-Off)

Phase 06.5 establishes a **Developer Engineering Baseline** for technical specification and next-phase database design, while strictly preserving `PENDING BUSINESS CONFIRMATION` for all unconfirmed business policies:

| Classification | Meaning |
|---|---|
| **Developer Engineering Decision** | Technical baseline chosen by the engineering team to align SRS, Architecture, ERD, and ADRs (`OQ-002`: gallery; `OQ-003`: boolean availability; `OQ-004`: food-type categories; `OQ-009`: session-based multi-product cart; `OQ-014`: archive + soft delete + restore; `OQ-006`: admin-only extensible to RBAC; `BR-001`/`EXT-001`: manual payment + WhatsApp Click-to-Chat). |
| **Business Owner Confirmation Required** | Unconfirmed business policy that **remains `PENDING BUSINESS CONFIRMATION`** (`OQ-001`–`OQ-012`, `OQ-014`–`OQ-016`). Must not be marked `APPROVED` without owner evidence. |
| **Technical Implementation Constraint** | Non-negotiable engineering/security rule (server-derived prices/totals, no payment gateway, fail-closed `/admin` HTTP `403` boundary until `OQ-006` is resolved, storage path abstraction, existing Phase 04.3 WhatsApp schema preserved). |
| **Deferred Decision** | Post-MVP or contingent scope intentionally postponed (granular RBAC roles beyond admin-only boundary, DB-persisted carts/orders, Redis unless hosting/load justifies it, permanent purge automation). |

**Phase 06.5 Engineering Baseline Summary:**

| Area | Developer Engineering Decision | Related OQ | Business Owner Status |
|---|---|---|---|
| Authorization | Admin-only authorization, extensible to RBAC (keep `/admin` `403` until `OQ-006` resolved) | `OQ-006` | `PENDING BUSINESS CONFIRMATION` |
| Product Images | Multiple images per product (gallery) | `OQ-002` | `PENDING BUSINESS CONFIRMATION` |
| Availability | Boolean availability (`is_available`), no numeric stock | `OQ-003` | `PENDING BUSINESS CONFIRMATION` |
| Categories | Enabled, based on food types | `OQ-004` | `PENDING BUSINESS CONFIRMATION` |
| Ordering | Multi-product shopping cart (session-based for MVP) | `OQ-009` | `PENDING BUSINESS CONFIRMATION` |
| Product Lifecycle | Archive + soft delete + restore (no normal-CRUD hard delete) | `OQ-014` | `PENDING BUSINESS CONFIRMATION` |
| Checkout | WhatsApp Click-to-Chat (`wa.me`) | `OQ-001`, `OQ-005` | `Confirmed` (`EXT-001`) / Number `PENDING` |
| Payment | Manual, no payment gateway | `BR-001` | `Confirmed` (`OOS-001`) |

---

## 3. Master Decision Register

| OQ ID | Priority | Decision Topic | Decision Type | Current Status | Decision Authority | Schema Impact Level |
|---|---|---|---|---|---|---|
| **OQ-001** | P0 | Official business WhatsApp number | Business Decision | `PENDING BUSINESS CONFIRMATION` | Business Owner | `No Database Impact` (config value; schema depends on `OQ-005`) |
| **OQ-002** | P0 | Single product image vs. multiple images | Business Decision | `PENDING BUSINESS CONFIRMATION` | Business Owner | `Final Schema Blocker` (see Section 5.2 comparison) |
| **OQ-003** | P0 | Binary availability vs. numeric inventory | Business Decision | `PENDING BUSINESS CONFIRMATION` | Business Owner | `Conceptual Design Blocker` & `Final Schema Blocker` |
| **OQ-004** | P0 | Whether product categories are required in MVP | Business Decision | `PENDING BUSINESS CONFIRMATION` | Business Owner | `Conceptual Design Blocker` & `Final Schema Blocker` |
| **OQ-009** | P0 | Single-product ordering vs. multi-product cart | Business Decision | `PENDING BUSINESS CONFIRMATION` | Business Owner | `Conceptual Design Blocker` & `Final Schema Blocker` (if persisted) |
| **OQ-005** | P1 | Single global WhatsApp number vs. multiple numbers | Business Decision | `PENDING BUSINESS CONFIRMATION` | Business Owner | `Final Schema Blocker` (preliminary settings model can be drafted) |
| **OQ-006** | P1 | Who needs admin access vs. RBAC implementation | Shared Decision | `PENDING BUSINESS CONFIRMATION` | Business Owner (access scope) / Technical Lead (RBAC design) | `Preliminary Schema Dependency` (basic `users` table can be drafted) |
| **OQ-007** | P1 | Order/inquiry click-log persistence vs. stateless handoff | Business Decision | `PENDING BUSINESS CONFIRMATION` | Business Owner | `Conceptual Design Blocker` & `Final Schema Blocker` |
| **OQ-008** | P1 | Hosting constraints vs. production DB/cache/infra selection | Shared Decision | `PENDING BUSINESS CONFIRMATION` | Business Owner (budget/domain/hosting constraints) / Technical Lead (DB, cache, deployment stack) | `Implementation / Production Compatibility Dependency` (does not block conceptual/preliminary ERD) |
| **OQ-013** | P1 | Image file-size, dimension, and processing limits | Technical Decision | `PENDING TECHNICAL DECISION` | Technical Lead (within business photo quality & infra limits) | `Implementation-Only Dependency` (does not block relational schema) |
| **OQ-014** | P1 | Product removal/archival business expectation vs. delete mechanism | Business Decision | `PENDING BUSINESS CONFIRMATION` | Business Owner (recoverability/archival need) / Technical Lead (mechanism) | `Final Schema Blocker` (lifecycle columns & slug uniqueness) |
| **OQ-015** | P1 | Account recovery expectations vs. password policy & implementation | Shared Decision | `PENDING BUSINESS CONFIRMATION` | Business Owner (recovery UX expectation) / Technical Lead (security policy & implementation) | `Implementation-Only Dependency` (does not block `users` table) |
| **OQ-010** | P2 | Content ownership & delivery timeline for images/copy | Operational Decision | `PENDING BUSINESS CONFIRMATION` | Business Owner / Project Sponsor | `No Database Impact` |
| **OQ-011** | P2 | Message wording/fallback vs. variable registry & rendering | Shared Decision | `PENDING BUSINESS CONFIRMATION` | Business Owner (wording/fallback) / Technical Lead (registry/validation/rendering) | `Implementation-Only Dependency` (seed content; does not block `whatsapp_templates` schema) |
| **OQ-012** | P2 | Deadline/acceptance approval vs. performance measurement method | Shared Decision | `PENDING BUSINESS CONFIRMATION` | Business Owner (schedule/acceptance) / Technical Lead (NFR measurement methodology) | `No Database Impact` |
| **OQ-016** | P2 | Operational order limits vs. input-validation bounds | Shared Decision | `PENDING BUSINESS CONFIRMATION` | Business Owner (operational limits) / Technical Lead (safe validation bounds) | `Implementation-Only Dependency` |

---

## 4. Individual Decision Records

### OQ-001 — Official Business WhatsApp Number
- **Original Question:** What is the official business WhatsApp number (in international format, e.g., `628xxx`)?
- **Why It Matters:** Every `wa.me` link (`FR-005`, `FR-012`, `FR-018`) routes customers to this destination.
- **Available Options:** Provide one official active WhatsApp Business number (`628...`), or provide it prior to UAT/launch while using a test number in staging.
- **Advantages & Disadvantages:** Providing early enables live UAT; deferring until UAT does not block development.
- **Impact on System Behavior:** Determines destination of customer orders and inquiries.
- **Impact on Database Design:** `No Database Impact` — the phone number is a configuration value, not a schema structure. (Schema structure depends on `OQ-005`.)
- **Impact on Architecture:** Consumed by `WhatsAppLinkGenerator` via `FR-018`.
- **Impact on Implementation Scope:** Required for MVP launch.
- **Recommended Option:** Provide official number before UAT; use a dummy E.164 number in local/staging.
- **Decision Authority:** Business Owner (`Business Decision`)
- **Current Status:** `PENDING BUSINESS CONFIRMATION`
- **Actual Decision:** None yet.
- **Approval Evidence:** N/A
- **Date Approved:** N/A

### OQ-002 — Single Product Image vs. Multiple Images
- **Original Question:** Can a product have **multiple images** (gallery) or only a **single primary image**?
- **Why It Matters:** Determines UI gallery scope, admin upload UX, and whether single-image vs. multi-image modeling is needed.
- **Available Options:** Option A: Single primary image per product; Option B: Multiple gallery images per product.
- **Advantages & Disadvantages:** See Section 5.2 for architectural comparison (note: single-image support does not automatically force a single column on `products`).
- **Impact on System Behavior:** Changes catalog/detail page UI and admin product form.
- **Impact on Database Design:** `Final Schema Blocker` — determines whether `product_images` is required or optional, and cardinality constraints.
- **Impact on Architecture:** Affects `ProductImageService` and `Product` model relationships (`ADR-004`).
- **Impact on Implementation Scope:** Option B increases MVP admin & storefront UI effort.
- **Recommended Option:** Confirm business need first; technically, a `product_images` table can support 1 image initially while avoiding future schema migration (see Section 5.2).
- **Decision Authority:** Business Owner (`Business Decision`)
- **Current Status:** `PENDING BUSINESS CONFIRMATION`
- **Actual Decision:** None yet.
- **Approval Evidence:** N/A
- **Date Approved:** N/A

### OQ-003 — Binary Availability vs. Numeric Inventory
- **Original Question:** Does product availability require **numeric stock quantity** or only a **binary status** (`available` / `unavailable`)? If numeric stock is used, who updates stock after external WhatsApp payment confirmation, and should unavailable products block ordering?
- **Why It Matters:** Because payment occurs externally on WhatsApp (`BR-001`), the website cannot confirm payment completion.
- **Available Options:** Option A: Binary availability (`available` / `unavailable`); Option B: Numeric stock (`stock_quantity >= 0`) with manual admin updates after WhatsApp payment.
- **Advantages & Disadvantages:** Option A avoids phantom stock depletion from abandoned WhatsApp chats; Option B shows exact remaining units but requires manual admin stock maintenance.
- **Impact on System Behavior:** Controls detail-page CTA gating and quantity validation.
- **Impact on Database Design:** `Conceptual Design Blocker` & `Final Schema Blocker` — boolean flag vs. numeric stock column + constraints.
- **Impact on Architecture:** Affects `FR-004` / `FR-005` validation rules.
- **Impact on Implementation Scope:** Option B adds stock-display and admin stock-adjustment UX.
- **Recommended Option:** Option A (Binary) for culinary MVP unless strict daily quota display is required.
- **Decision Authority:** Business Owner (`Business Decision`)
- **Current Status:** `PENDING BUSINESS CONFIRMATION`
- **Actual Decision:** None yet.
- **Approval Evidence:** N/A
- **Date Approved:** N/A

### OQ-004 — Product Categories in MVP
- **Original Question:** Are **product categories** required in the MVP catalog (e.g., Kue Basah, Nasi Kotak, Minuman)?
- **Why It Matters:** Affects catalog navigation, filtering, SEO URLs, and admin CRUD scope.
- **Available Options:** Option A: Flat catalog in MVP (no categories); Option B: Categories in MVP (Category CRUD + catalog filter).
- **Advantages & Disadvantages:** Option A reduces MVP scope; Option B improves browsing for larger catalogs.
- **Impact on System Behavior:** Adds category filter UI and admin Category management.
- **Impact on Database Design:** `Conceptual Design Blocker` & `Final Schema Blocker` — determines `categories` table and `products` foreign key.
- **Impact on Architecture:** Adds Category module & cache invalidation keys.
- **Impact on Implementation Scope:** Adds 1 CRUD resource + public filter.
- **Recommended Option:** Option B if catalog >15 items; Option A if small.
- **Decision Authority:** Business Owner (`Business Decision`)
- **Current Status:** `PENDING BUSINESS CONFIRMATION`
- **Actual Decision:** None yet.
- **Approval Evidence:** N/A
- **Date Approved:** N/A

### OQ-005 — Multiple WhatsApp Numbers
- **Original Question:** Can administrators manage **multiple WhatsApp numbers** (e.g., per branch/admin CS), or is there only one global number?
- **Why It Matters:** Determines whether settings store one number or multiple routable numbers.
- **Available Options:** Option A: Single global WhatsApp number; Option B: Multiple WhatsApp numbers.
- **Advantages & Disadvantages:** Option A is simple; Option B supports multi-CS/branch routing at higher UI complexity.
- **Impact on System Behavior:** Single target vs. CS/branch selection.
- **Impact on Database Design:** `Final Schema Blocker` for settings/WhatsApp table (preliminary configuration table can still be drafted).
- **Impact on Architecture:** `WhatsAppNumberResolver` contract.
- **Impact on Implementation Scope:** Option B adds CRUD and routing logic.
- **Recommended Option:** Option A (single official number) for MVP.
- **Decision Authority:** Business Owner (`Business Decision`)
- **Current Status:** `PENDING BUSINESS CONFIRMATION`
- **Actual Decision:** None yet.
- **Approval Evidence:** N/A
- **Date Approved:** N/A

### OQ-006 — Admin Access Scope vs. RBAC Implementation
- **Original Question:** Who can access the admin panel—only one shared admin/owner role, or separate **Administrator** vs **Business Owner** roles with different permissions?
- **Why It Matters:** Business Owner defines who needs access and what must be restricted; Technical Lead designs RBAC policies (`SEC-002`) accordingly.
- **Available Options:** Option A: Single admin role; Option B: Distinct Owner and Staff Admin roles.
- **Advantages & Disadvantages:** Option A is simpler; Option B prevents staff from changing sensitive settings (e.g., WhatsApp number).
- **Impact on System Behavior:** Controls admin menu visibility and policy checks.
- **Impact on Database Design:** `Preliminary Schema Dependency` — basic `users` table can be drafted without finalizing complete RBAC.
- **Impact on Architecture:** `ProductPolicy`, `WhatsAppTemplatePolicy`, `WhatsAppSettingPolicy`.
- **Impact on Implementation Scope:** Option B adds role management & policy rules.
- **Recommended Option:** Option A if 1–2 trusted owners/admins; Option B if staff accounts are separated.
- **Decision Authority:** **Shared Decision** — Business Owner (who needs access) / Technical Lead (RBAC implementation).
- **Current Status:** `PENDING BUSINESS CONFIRMATION`
- **Actual Decision:** None yet.
- **Approval Evidence:** N/A
- **Date Approved:** N/A

### OQ-007 — Order / Inquiry Persistence
- **Original Question:** Does the business require **order/inquiry click logs** stored in the admin panel (e.g., recording initiated WhatsApp orders), or is WhatsApp itself the sole record?
- **Why It Matters:** Determines whether `FR-005` is stateless or persists inquiry logs.
- **Available Options:** Option A: Stateless `wa.me` handoff; Option B: Persist initiated inquiry logs in DB.
- **Advantages & Disadvantages:** Option A keeps DB lean; Option B records click-through history (without payment confirmation).
- **Impact on System Behavior:** Admin inquiry log viewer presence.
- **Impact on Database Design:** `Conceptual Design Blocker` & `Final Schema Blocker` — determines whether an `order_inquiries` table exists.
- **Impact on Architecture:** Changes `WhatsAppInitiationController` from read/redirect to write+redirect.
- **Impact on Implementation Scope:** Option B adds table, logging, and admin viewer.
- **Recommended Option:** Option A (stateless) for MVP.
- **Decision Authority:** Business Owner (`Business Decision`)
- **Current Status:** `PENDING BUSINESS CONFIRMATION`
- **Actual Decision:** None yet.
- **Approval Evidence:** N/A
- **Date Approved:** N/A

### OQ-008 — Hosting Constraints & Production Infrastructure Selection
- **Original Question:** What is the expected **production deployment environment** (shared hosting/cPanel, VPS with Nginx/MySQL, PaaS)?
- **Why It Matters:** Business Owner confirms budget, domain, and hosting constraints; Technical Lead selects the production-compatible database, cache, storage, and deployment stack.
- **Available Options:** Shared hosting (cPanel + MySQL), VPS (Nginx + PHP 8.3+ + MySQL), or managed PaaS.
- **Advantages & Disadvantages:** Shared hosting lowers cost but restricts CLI/Redis/Nginx tuning; VPS gives full control and predictable performance.
- **Impact on System Behavior:** Affects `NFR-003` TTFB feasibility, backups (`REL-003`), and caching (`ADR-005`).
- **Impact on Database Design:** `Implementation / Production Compatibility Dependency` — affects production engine selection and migration feature compatibility, **not** conceptual ERD readiness.
- **Impact on Architecture:** Finalizes `ADR-003`, `ADR-004`, `ADR-005`, and deployment runbook.
- **Impact on Implementation Scope:** Affects deployment scripts and backup setup.
- **Recommended Option:** Managed VPS or modern PHP 8.3+ / MySQL 8.0+ hosting.
- **Decision Authority:** **Shared Decision** — Business Owner (budget, domain, hosting constraints) / Technical Lead (DB, cache, deployment architecture).
- **Current Status:** `PENDING BUSINESS CONFIRMATION`
- **Actual Decision:** None yet.
- **Approval Evidence:** N/A
- **Date Approved:** N/A

### OQ-009 — Single-Product vs. Multi-Product Ordering / Cart
- **Original Question:** For the `order` context, do customers order **one product at a time** (with quantity) from the product detail page, or must the MVP support **multi-product ordering / cart**?
- **Why It Matters:** Major UX and ordering-flow decision (`HIGH-001`).
- **Available Options:** Option A: Single-product order initiation; Option B: Multi-product cart before WhatsApp handoff.
- **Advantages & Disadvantages:** Option A is stateless and fast to build; Option B improves UX for multi-item catering/snack orders at higher complexity.
- **Impact on System Behavior:** Presence of cart UI and multi-item checkout.
- **Impact on Database Design:** `Conceptual Design Blocker` & `Final Schema Blocker` (if cart/order items are persisted).
- **Impact on Architecture:** Shapes `FR-005` payload and `{order_items}` rendering.
- **Impact on Implementation Scope:** Option B adds significant cart state & UI scope.
- **Recommended Option:** Option A for lean MVP, or Option B if multi-item orders are the primary customer behavior.
- **Decision Authority:** Business Owner (`Business Decision`)
- **Current Status:** `PENDING BUSINESS CONFIRMATION`
- **Actual Decision:** None yet.
- **Approval Evidence:** N/A
- **Date Approved:** N/A

### OQ-010 — Product Content Ownership & Timeline
- **Original Question:** Who provides the official product images, descriptions, and brand copy, and in what timeline?
- **Why It Matters:** Affects content seeding, UAT, and launch readiness.
- **Available Options:** Business Owner provides assets, or external content provider delivers by a milestone date.
- **Advantages & Disadvantages:** Early delivery enables realistic UAT and SEO/performance checks.
- **Impact on System Behavior:** None directly; affects content quality.
- **Impact on Database Design:** `No Database Impact`.
- **Impact on Architecture:** None.
- **Impact on Implementation Scope:** Affects UAT/launch schedule.
- **Recommended Option:** Confirm asset owner and delivery date prior to UAT.
- **Decision Authority:** Business Owner / Project Sponsor (`Operational Decision`)
- **Current Status:** `PENDING BUSINESS CONFIRMATION`
- **Actual Decision:** None yet.
- **Approval Evidence:** N/A
- **Date Approved:** N/A

### OQ-011 — Message Wording/Fallback vs. Variable Registry & Rendering
- **Original Question:** What is the finalized list of **registered WhatsApp template variables** and the exact fallback text when optional variables (e.g., `customer_name`) are omitted?
- **Why It Matters:** Business Owner confirms message content, wording, and fallback wording; Technical Lead owns `WhatsAppVariableRegistry`, placeholder validation, and rendering.
- **Available Options:** Approve preliminary variables (`business_name`, `customer_name`, `product_name`, `product_price`, `quantity`, `order_items`, `order_total`) and fallback wording (e.g., `"Pelanggan"` vs. omitted).
- **Advantages & Disadvantages:** Early wording alignment avoids post-launch template edits.
- **Impact on System Behavior:** Controls wording of prefilled WhatsApp messages.
- **Impact on Database Design:** `Implementation-Only Dependency` — affects seeded template content, **does not block** core `whatsapp_templates` table design.
- **Impact on Architecture:** Finalizes `WhatsAppVariableRegistry` keys.
- **Impact on Implementation Scope:** Low effort once confirmed.
- **Recommended Option:** Confirm wording and fallback before seeding default templates.
- **Decision Authority:** **Shared Decision** — Business Owner (message content & wording) / Technical Lead (variable registry, validation, rendering).
- **Current Status:** `PENDING BUSINESS CONFIRMATION`
- **Actual Decision:** None yet.
- **Approval Evidence:** N/A
- **Date Approved:** N/A

### OQ-012 — Project Deadline, Acceptance Approval vs. NFR Measurement
- **Original Question:** What are the project deadline, staging review process, and final acceptance conditions (including approval of NFR targets)?
- **Why It Matters:** Business Owner approves schedule & business acceptance criteria; Technical Lead defines performance measurement methodology (`NFR-001`–`NFR-005`).
- **Available Options:** Formal sign-off on milestone dates and proposed NFR targets.
- **Advantages & Disadvantages:** Prevents release ambiguity.
- **Impact on System Behavior:** Governs UAT pass/fail thresholds.
- **Impact on Database Design:** `No Database Impact`.
- **Impact on Architecture:** Validates NFR measurement baseline.
- **Impact on Implementation Scope:** Defines release criteria.
- **Recommended Option:** Confirm launch target and approve proposed NFR targets subject to `OQ-008`.
- **Decision Authority:** **Shared Decision** — Business Owner / Project Sponsor (schedule & acceptance) / Technical Lead (NFR measurement methodology).
- **Current Status:** `PENDING BUSINESS CONFIRMATION`
- **Actual Decision:** None yet.
- **Approval Evidence:** N/A
- **Date Approved:** N/A

### OQ-013 — Image Upload Limits & Processing Parameters
- **Original Question:** What are the approved **image upload limits** (maximum file size in MB and maximum pixel dimensions) and target thumbnail dimensions?
- **Why It Matters:** Technical Lead sets safe upload, memory, and WebP optimization limits within business photo quality and hosting constraints (`SEC-005`, `NFR-002`).
- **Available Options:** Standard web limits (e.g., 5 MB max upload, max input dimensions, WebP thumbnail sizing).
- **Advantages & Disadvantages:** Protects server memory while supporting smartphone product photos.
- **Impact on System Behavior:** Validation bounds and image resizing behavior.
- **Impact on Database Design:** `Implementation-Only Dependency` — does not block relational schema design.
- **Impact on Architecture:** Configures `ProductImageService` and `StoreProductRequest`.
- **Impact on Implementation Scope:** Validation & processing constants.
- **Recommended Option:** Technical Lead sets 5 MB max upload + WebP resize (`<= 200 KB` target) unless hosting PHP `upload_max_filesize` dictates lower.
- **Decision Authority:** Technical Lead (`Technical Decision`)
- **Current Status:** `PENDING TECHNICAL DECISION`
- **Actual Decision:** None yet.
- **Approval Evidence:** N/A
- **Date Approved:** N/A

### OQ-014 — Product Removal / Archival Business Expectation
- **Original Question:** Should deleting a product in admin be a **permanent hard-delete** (removing image files immediately) or a **soft-delete/archive** (retaining images until purge)?
- **Why It Matters:** Business Owner decides whether removed products must remain recoverable or hidden from customers; Technical Lead chooses the implementation mechanism (see Section 5.3).
- **Available Options:** Option A: Permanent deletion; Option B: Archival / soft-deletion (recoverable).
- **Advantages & Disadvantages:** Permanent deletion keeps DB/storage minimal; archival/soft-delete enables recovery and preserves historical references if `OQ-007` logs exist.
- **Impact on System Behavior:** Whether deleted products can be restored in admin.
- **Impact on Database Design:** `Final Schema Blocker` — determines lifecycle columns (`deleted_at` / `archived_at`) and `slug` uniqueness constraints.
- **Impact on Architecture:** Governs `ProductImageService` deletion timing (`AUD-002`).
- **Impact on Implementation Scope:** Archival/soft-delete adds restore/filter UI if requested.
- **Recommended Option:** Confirm business need (recoverable vs. permanent); do not assume soft-delete is mandatory.
- **Decision Authority:** Business Owner (business expectation) / Technical Lead (implementation choice) — classified as `Business Decision` on the core policy.
- **Current Status:** `PENDING BUSINESS CONFIRMATION`
- **Actual Decision:** None yet.
- **Approval Evidence:** N/A
- **Date Approved:** N/A

### OQ-015 — Account Recovery Expectations vs. Password Policy
- **Original Question:** What is the required **admin password policy** (minimum length/complexity) and **password recovery mechanism** (email reset vs. CLI reset)?
- **Why It Matters:** Business Owner confirms whether self-service recovery is expected; Technical Lead determines secure password policy and reset implementation (`FR-013`, `SEC-001`).
- **Available Options:** Email-based self-service reset (requires SMTP) vs. technical-admin CLI reset.
- **Advantages & Disadvantages:** Email reset is convenient for non-technical owners but depends on reliable SMTP (`OQ-008`).
- **Impact on System Behavior:** Presence of "Lupa Password" flow on `/admin/login`.
- **Impact on Database Design:** `Implementation-Only Dependency` — does not block `users` table (Laravel's standard `password_reset_tokens` is optional).
- **Impact on Architecture:** Mailer configuration vs. CLI-only recovery.
- **Impact on Implementation Scope:** Email reset requires mail views & SMTP config.
- **Recommended Option:** Minimum 10–12 char password policy (Technical Lead) + email reset if SMTP is available.
- **Decision Authority:** **Shared Decision** — Business Owner (account recovery expectations) / Technical Lead (secure implementation).
- **Current Status:** `PENDING BUSINESS CONFIRMATION`
- **Actual Decision:** None yet.
- **Approval Evidence:** N/A
- **Date Approved:** N/A

### OQ-016 — Operational Order Limits vs. Input Validation Bounds
- **Original Question:** What are the maximum allowed **order quantity per item** and **customer_name max character length**?
- **Why It Matters:** Business Owner confirms realistic bulk/catering order limits; Technical Lead sets safe input-validation bounds (`FR-005`, `FR-012`).
- **Available Options:** Practical bulk cap (e.g., 100 or 999 units) and string cap (e.g., 100 chars).
- **Advantages & Disadvantages:** Prevents integer/URL abuse without blocking legitimate catering orders.
- **Impact on System Behavior:** Validation error (`422`) when exceeded.
- **Impact on Database Design:** `Implementation-Only Dependency`.
- **Impact on Architecture:** Validation rules in `OrderInitiationRequest`.
- **Impact on Implementation Scope:** Minimal.
- **Recommended Option:** Business confirms max bulk order quantity; Technical Lead sets `customer_name` max 100 chars.
- **Decision Authority:** **Shared Decision** — Business Owner (operational order limits) / Technical Lead (safe input validation).
- **Current Status:** `PENDING BUSINESS CONFIRMATION`
- **Actual Decision:** None yet.
- **Approval Evidence:** N/A
- **Date Approved:** N/A

---

## 5. Deep-Dive Architectural & Schema Analyses

### 5.1 WhatsApp Template Integrity (`CRIT-002` / `BR-002` / `FR-007`)
The confirmed business rule requires **exactly one active template per supported context** (`order`, `product_inquiry`, `availability_inquiry`, `general_contact`) at all times. This combines two distinct invariants:
- **At-most-one invariant ($\le 1$ active per context):** Must be enforced at the **database level** so concurrent requests or out-of-band scripts can never leave 2 active templates.
- **At-least-one invariant ($\ge 1$ active per context):** Enforced via **initial bootstrap/seeding** of all 4 contexts plus **application lifecycle guards** prohibiting direct deactivation or deletion of the currently active template.

**Comparison of Database-Level Integrity Strategies** *(preliminary architectural evaluation; no final schema created)*:

| Aspect | Alternative A: `whatsapp_template_contexts` Parent Table + `active_template_id` | Alternative B: Generated Nullable `active_context` Unique Column on `whatsapp_templates` |
|---|---|---|
| **Structure** | Permanent parent row per context (`context` PK) holding `active_template_id` FK to `whatsapp_templates`. | Single `whatsapp_templates` table with `is_active` and a generated/nullable column `active_context` (`context` when active, `NULL` when inactive) + `UNIQUE(active_context)`. |
| **At-most-one enforcement** | Structural: a single column `active_template_id` can only reference 1 template per context row. | Index-based: `UNIQUE(active_context)` permits at most 1 non-null row per context in MySQL 8.0+ and SQLite. |
| **At-least-one enforcement** | `active_template_id` can be `NOT NULL` (after bootstrap) via deferred/two-step seed, preventing any context from having `NULL`. | Relies on seeder + application guards (`TemplateLifecycleService`) because `UNIQUE` allows 0 active rows. |
| **Atomic switching & concurrency** | Locks **one permanent parent row** (`SELECT ... FOR UPDATE` on `whatsapp_template_contexts`) and updates `active_template_id` in a single `UPDATE`. Avoids empty-set gap locks. | Locks all rows for `context`, must execute **deactivate old BEFORE activate new** in two `UPDATE`s to avoid transient unique-index violation. |
| **FK & context consistency** | Requires composite FK `(context, active_template_id)` -> `whatsapp_templates(context, id)` (or app/trigger check) so a template from context X cannot be assigned as active for context Y. | Single-table row inherently belongs to its own `context`; no cross-context FK mismatch possible. |
| **Trade-off** | Stronger structural integrity and cleaner locking; slightly more complex bootstrap (circular FK during initial insert). | Simpler single-table schema; requires careful update ordering and MySQL 8.0+/SQLite generated-column support. |

### 5.2 Product Image Modeling (`OQ-002`)
Single-image business support does **not** automatically require a single `image_path` column on `products`:

| Modeling Option | Complexity | Data Integrity | Migration Cost if Expanded Later | MVP Trade-Off |
|---|---|---|---|---|
| **Direct Image Column on `products`** | Lowest (1 table, no joins). | Simple `NOT NULL`/nullable check; no multi-row primary flag needed. | **Medium-High:** Adding gallery later requires creating `product_images`, migrating existing paths, and refactoring views/controllers. | Fastest MVP if single-image is permanent. |
| **Separate `product_images` Table** (1 primary image initially) | Slightly higher (1-to-many relation, eager loading `with('primaryImage')`). | Supports `is_primary`, `sort_order`, and clean metadata per image. | **Zero:** Already supports multiple images when `OQ-002` or future phases expand to a gallery. | Clean future-proofing with minimal extra code. |

*`OQ-002` remains `PENDING BUSINESS CONFIRMATION` before finalizing.*

### 5.3 Product Lifecycle (`OQ-014`)
These five concepts are distinct and must not be conflated:
1. **Publishing / Unpublishing (`is_published`):** Business visibility control—drafting a product before launch or temporarily hiding it from the public catalog.
2. **Archiving:** Business state—retiring a seasonal/discontinued product from active catalog while keeping it in admin history.
3. **Soft Deletion (`SoftDeletes` / `deleted_at`):** Technical Laravel implementation—marks rows deleted while keeping them in the DB; **not mandatory** merely for accidental-deletion safety if publishing/archiving already covers business needs.
4. **Permanent Deletion (Hard Delete):** Permanently removes the DB row and associated image files.
5. **Image Retention & Cleanup:** If hard-deleted, images are removed post-commit (`DB::afterCommit()`); if archived/soft-deleted, images **must be retained** until permanent purge.

*Business Owner decides whether removed products must remain recoverable (`OQ-014`); Technical Lead selects the mechanism.*

---

## 6. Revised Phase 04 / 06.5 Readiness Matrix

| Component | Conceptual & Engineering Baseline | Implementation Status | Blocking Business Confirmations |
|---|---|---|---|
| **Users / Admins** | **Ready** (auth-only; `/admin` `403` fail-closed) | **Implemented with Conditions** (`Phase 04.3`, `06.4.1`) | `OQ-006` (admin authorization/RBAC), `OQ-015` (recovery UX) |
| **WhatsApp Settings** | **Ready** (single-number baseline) | **Not Implemented** (config fallback used) | `OQ-001` (number), `OQ-005` (single vs. multi-number) |
| **WhatsApp Templates** | **Ready** (`active_context_id` virtual unique) | **Implemented with Conditions** (`Phase 04.3` — SQLite verified, MySQL unverified) | `OQ-011` (seed wording/fallback), `OQ-008` (MySQL) |
| **Categories** | **Engineering Baseline Ready** (`FR-019`, `is_active`, `RESTRICT`) | **Not Implemented** | `OQ-004` (`PENDING BUSINESS CONFIRMATION`) |
| **Products** | **Engineering Baseline Ready** (`ADR-010`, `ADR-011`) | **Not Implemented** | `OQ-003`, `OQ-004`, `OQ-014` (`PENDING BUSINESS CONFIRMATION`) |
| **Product Images** | **Engineering Baseline Ready** (`ADR-008`, `primary_product_id`) | **Not Implemented** | `OQ-002`, `OQ-014` (`PENDING BUSINESS CONFIRMATION`) |
| **Inventory** | **Engineering Baseline Ready** (boolean `is_available`, no stock) | **Not Implemented** | `OQ-003` (`PENDING BUSINESS CONFIRMATION`) |
| **Shopping Cart** | **Engineering Baseline Ready** (session-based `ADR-009`, no DB table) | **Not Implemented** | `OQ-009`, `OQ-016` (`PENDING BUSINESS CONFIRMATION`) |
| **Inquiry Records** | **Excluded from MVP** (stateless `wa.me` handoff) | **Not Implemented** | `OQ-007` (`PENDING BUSINESS CONFIRMATION`) |
| **Audit Logs** | **Excluded from MVP** | **Not Implemented** | Tied to `OQ-007` (`PENDING BUSINESS CONFIRMATION`) |

---

## 7. Daftar Pertanyaan untuk Pemilik Bisnis (Non-Teknis — Bahasa Indonesia)

### A. Wajib Dikonfirmasi untuk Lingkup MVP

1. **Nomor WhatsApp Resmi (`OQ-001` & `OQ-005`):**
   - Nomor WhatsApp mana yang akan menjadi tujuan resmi pesanan pelanggan?
   - Apakah cukup **1 nomor WhatsApp utama**, atau perlu **beberapa nomor** (misalnya per admin CS atau per cabang)?
2. **Foto Produk (`OQ-002`):**
   - Apakah setiap produk cukup menampilkan **1 foto utama**, atau perlu **beberapa foto** (galeri, misalnya foto kemasan dan isi)?
3. **Ketersediaan Produk (`OQ-003`):**
   - Apakah cukup status **"Tersedia / Habis"**, atau perlu menampilkan **jumlah stok angka** (misalnya "Sisa 5 box")?
   - *Catatan:* Karena pembayaran dilakukan lewat WhatsApp, jika memakai angka stok, admin perlu mengubah stok secara manual setelah pembeli membayar di WhatsApp.
   - Jika produk sedang **Habis**, apakah tombol pesan diganti menjadi **"Tanya Ketersediaan via WhatsApp"**?
4. **Kategori Produk (`OQ-004`):**
   - Apakah katalog perlu dikelompokkan per **kategori** sejak awal (contoh: *Kue Basah*, *Nasi Kotak*, *Minuman*), atau cukup daftar produk langsung?
5. **Cara Pemesanan Pelanggan (`OQ-009`):**
   - Apakah pelanggan memesan **1 jenis produk per pesan WhatsApp**, atau perlu fitur **keranjang** untuk menggabungkan beberapa produk berbeda ke dalam 1 pesan WhatsApp?
6. **Penghapusan Produk (`OQ-014`):**
   - Jika admin menghapus produk yang tidak lagi dijual, apakah produk harus **terhapus permanen**, atau perlu **diarsipkan agar masih bisa dipulihkan** sewaktu-waktu?

### B. Dapat Dikonfirmasi Sebelum UAT / Peluncuran

7. **Pengelola Admin & Lupa Kata Sandi (`OQ-006` & `OQ-015`):**
   - Siapa saja yang akan mengakses halaman admin, dan apakah semua admin punya hak yang sama atau ada pembatasan antara **Pemilik** dan **Staf**?
   - Jika admin lupa kata sandi, apakah perlu fitur **"Lupa Password" via email**, atau cukup dibantu reset oleh tim teknis?
8. **Catatan Riwayat Klik Pesanan (`OQ-007`):**
   - Apakah website perlu mencatat **riwayat setiap klik tombol pesan WhatsApp** di halaman admin, atau riwayat pesanan cukup dilihat di chat WhatsApp saja?
9. **Domain, Hosting, & Jadwal (`OQ-008`, `OQ-010`, `OQ-012`):**
   - Apakah sudah ada **nama domain, anggaran/layanan hosting**, dan kapan **foto serta deskripsi produk resmi** siap diserahkan?
   - Kapan target tanggal peluncuran website yang diharapkan?
10. **Isi Pesan WhatsApp & Batas Pesanan (`OQ-011`, `OQ-016`):**
    - Jika pelanggan tidak mengisi nama saat memesan, kata sapaan apa yang diinginkan di pesan WhatsApp (misalnya **"Pelanggan"** atau dikosongkan)?
    - Berapa perkiraan jumlah maksimal pemesanan dalam satu kali pesan (misalnya untuk pesanan katering/kotakan)?

### C. Keputusan Teknis yang Dikelola Tim Pengembang (Tidak Perlu Diputuskan Pemilik Bisnis)
- Pemilihan stack database, cache, dan arsitektur deployment sesuai kendala hosting (`OQ-008`).
- Batas ukuran file upload, resolusi piksel, dan optimasi WebP (`OQ-013`).
- Desain teknis RBAC (`OQ-006`), kebijakan panjang/kompleksitas kata sandi & mekanisme reset (`OQ-015`), validasi placeholder template (`OQ-011`), batas validasi input (`OQ-016`), serta metodologi pengukuran performa (`OQ-012`).

---

## 8. Final Assessment

1. **Number of OQs:** **16** (`OQ-001` through `OQ-016`).
2. **Requiring Direct Business Owner Confirmation:**
   - **8** pure Business Decisions (`OQ-001`, `OQ-002`, `OQ-003`, `OQ-004`, `OQ-005`, `OQ-007`, `OQ-009`, `OQ-014`), **1** Operational Decision (`OQ-010`), plus the business-policy side of **6** Shared Decisions (`OQ-006`, `OQ-008`, `OQ-011`, `OQ-012`, `OQ-015`, `OQ-016`).
3. **Owned by Technical Lead:**
   - **1** pure Technical Decision (`OQ-013`), plus the technical implementation side of the **6** Shared Decisions (`OQ-006`, `OQ-008`, `OQ-011`, `OQ-012`, `OQ-015`, `OQ-016`).
4. **Actual Database Schema Blockers:**
   - **Conceptual & Final Schema Blockers:** `OQ-003` (inventory), `OQ-004` (categories), `OQ-007` (inquiry logs), `OQ-009` (cart/orders).
   - **Final Schema Blockers (Preliminary can start):** `OQ-002` (product images), `OQ-005` (multi-WhatsApp settings), `OQ-014` (product lifecycle).
   - **Preliminary Schema Dependency:** `OQ-006` (admin roles).
   - **Non-Schema Dependencies:** `OQ-001`, `OQ-008` (prod compatibility), `OQ-010`, `OQ-011`, `OQ-012`, `OQ-013`, `OQ-015`, `OQ-016`.
5. **Minimum Information Needed to Start Phase 04 Safely:**
   - **Preliminary schema drafting** can begin now for `users`, `whatsapp_settings` (single-setting baseline), `whatsapp_templates` (subject to choosing Alternative A vs. B in Section 5.1), and base `products` columns.
   - **Final migration-ready schema** requires Business Owner confirmation of **`OQ-002`, `OQ-003`, `OQ-004`, `OQ-005`, `OQ-007`, `OQ-009`, and `OQ-014`** (plus `OQ-006` for final `users` role columns).

---

## 9. Revision History

| Version | Date | Summary of Corrections |
|---|---|---|
| **1.0** | 2026-12-07 | Initial Business Decision Register covering `OQ-001`–`OQ-016`. |
| **1.1** | 2026-12-07 | Remediated per Phase 03.2.1: reclassified decision authorities (`Business`, `Technical`, `Shared`, `Operational`); separated conceptual, preliminary, final schema, and implementation-only dependencies (`OQ-001`, `OQ-005`, `OQ-006`, `OQ-008`, `OQ-011`, `OQ-013`, `OQ-015`, `OQ-016`); added WhatsApp template integrity comparison (`whatsapp_template_contexts` vs. generated unique column), product image modeling comparison, and product lifecycle distinctions; removed unapproved `DEFERRED` status on Audit Logs; updated Readiness Matrix and non-technical Indonesian questionnaire. |
| **1.2** | 2026-12-07 | Phase 06.5 Engineering Decision & Scope Revision: recorded Developer Engineering Baseline (gallery images, boolean availability, food-type categories, session-based multi-product cart, archive + soft-delete + restore lifecycle, admin-only extensible to RBAC) while preserving `PENDING BUSINESS CONFIRMATION` on all unresolved `OQ-*` items without marking any as `APPROVED`. |
