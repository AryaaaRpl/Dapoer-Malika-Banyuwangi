# Software Requirements Specification (SRS)
## Dapoer Malika Banyuwangi

**Document Version:** 1.2 (Phase 06.5 Engineering Baseline Revision — Pending Business Owner Confirmation)  
**Date:** 2026-12-07  
**Project:** Dapoer Malika Banyuwangi Web Application  
**Phase:** Phase 06.5 — Engineering Decision & Scope Revision  
**Status:** Engineering Baseline Specification (Business Owner Confirmation Still Required on Open `OQ-*` Items)

> **Epistemic & Governance Note:**  
> This document strictly separates:
> - **Confirmed Business Requirements** (explicitly confirmed in the project brief / agreed rules like `BR-001`, `BR-002`),
> - **Developer Engineering Decisions** (Phase 06.5 engineering baseline selected by the developer as the technical design basis: gallery images, boolean availability, food-type categories, session-based multi-product cart, archive + soft-delete + restore lifecycle, admin-only extensible to RBAC),
> - **Technical Implementation Constraints** (non-negotiable security/integrity invariants, e.g., server-derived prices, no payment gateway, `/admin` HTTP `403` fail-closed boundary while `OQ-006` is unresolved), and
> - **Business Owner Confirmation Required** (`OQ-001`–`OQ-016` in Section 12 — **not** treated as approved without owner sign-off).

---

## 1. Project Overview

### 1.1 Purpose
This Software Requirements Specification (SRS) defines the functional, non-functional, security, integration, and operational requirements for the **Dapoer Malika Banyuwangi** web application. It serves as the authoritative baseline for system architecture, UI/UX design, implementation, and acceptance testing.

### 1.2 Product Vision
Dapoer Malika Banyuwangi requires a production-oriented web presence to showcase its brand and products, enable customers to browse a dynamic product catalog with accurate pricing and availability, and initiate orders or inquiries directly through WhatsApp using structured, context-aware prefilled messages—managed through a secure admin panel.

### 1.3 Target Platform Context (Verified Environment Baseline)
Per Phase 01 Environment Audit:
- Existing repository contains a **Laravel 13.45.0** skeleton (`PHP 8.5.13`, `Vite 8`, `Tailwind CSS 4`).
- Production deployment environment, domain name, and database engine hosting are **not yet confirmed** (see `OQ-008`).

---

## 2. Business Objectives

| ID | Objective | Confirmation Status |
|---|---|---|
| **OBJ-001** | Establish a professional, public-facing digital storefront for Dapoer Malika Banyuwangi. | Confirmed |
| **OBJ-002** | Present an accurate, up-to-date product catalog (images, names, descriptions, prices, availability). | Confirmed |
| **OBJ-003** | Streamline customer ordering and inquiries via prefilled WhatsApp messages without requiring on-site payment integration. | Confirmed |
| **OBJ-004** | Enable non-technical administrators to manage catalog content, product availability, and WhatsApp message templates independently. | Confirmed |
| **OBJ-005** | Maximize organic discoverability (SEO) and fast page load performance for mobile and desktop visitors. | Proposed / Technical Objective (Confirmed in Phase 01 brief, targets pending approval) |

---

## 3. Stakeholder Analysis & User Roles

> **Design Note:** Not every actor requires an authenticated account. Public visitors and customers interact anonymously without login.

### 3.1 Actor Summary

| Role ID | Actor | Authentication Required? | Primary Goal | Responsibilities & Interaction Boundaries |
|---|---|---|---|---|
| **ROLE-001** | **Public Visitor** | No | Discover Dapoer Malika Banyuwangi, browse products, and view details. | Read-only access to landing page, catalog, and product detail pages. Cannot access admin routes or mutate data. |
| **ROLE-002** | **Customer** | No *(Assumed; see `OOS-002`, `OQ-007`)* | Select product(s) or ask questions and initiate a WhatsApp conversation with prefilled context. | Same public read access as `ROLE-001`, plus initiating WhatsApp handoff actions (`order`, `product_inquiry`, `availability_inquiry`, `general_contact`). Completes payment and order confirmation externally on WhatsApp. |
| **ROLE-003** | **Administrator** | Yes (Email/Username + Password) | Maintain accurate catalog data, product images, availability, SEO fields, WhatsApp number configuration (pending `OQ-005`/`OQ-006`), and WhatsApp templates. | Authenticated access to `/admin` panel. Full CRUD on products, images, and WhatsApp templates (subject to business rules). Cannot bypass server-side validation or execute arbitrary code. |
| **ROLE-004** | **Business Owner** | Yes (Admin access or separate owner role — *Unconfirmed; see `OQ-006`*) | Oversee brand presentation, approve active WhatsApp templates/numbers, and receive customer WhatsApp orders. | Owns business policies, official WhatsApp number(s), product content approval, and final order fulfillment via WhatsApp. |

### 3.2 Permission Matrix (Proposed Baseline)

| Capability | Public Visitor (`ROLE-001`) | Customer (`ROLE-002`) | Administrator (`ROLE-003`) | Business Owner (`ROLE-004`) |
|---|---|---|---|---|
| View landing page, catalog, product details | Yes | Yes | Yes | Yes |
| Initiate WhatsApp message (`wa.me` handoff) | Yes (General/Inquiry) | Yes (All contexts) | Yes (Testing/Preview) | Yes |
| Access Admin Panel | No | No | Yes | Yes *(pending `OQ-006`)* |
| CRUD Products & Availability | No | No | Yes | Yes *(pending `OQ-006`)* |
| Upload / Delete Product Images | No | No | Yes | Yes *(pending `OQ-006`)* |
| Manage & Activate WhatsApp Templates | No | No | Yes *(pending `OQ-006`)* | Yes |
| Configure Official WhatsApp Number | No | No | Pending `OQ-005`, `OQ-006` | Yes |

---

## 4. Functional Requirements

### 4.1 Classification Overview
All functional requirements are grouped by domain:
- **FR-001 to FR-003**: Public Landing Page, Catalog, and Product Detail
- **FR-004**: Product Availability & Inventory Model
- **FR-005 to FR-006**: WhatsApp Order Initiation & Context Routing
- **FR-007 to FR-012**: WhatsApp Message Template Management & Rendering Engine
- **FR-013**: Admin Authentication, Password Policy & Session Control
- **FR-014 to FR-016**: Product CRUD, Image Management & Optional Admin Overview
- **FR-017**: SEO Content Management
- **FR-018**: Official Business WhatsApp Number Configuration & Validation
- **FR-019**: Product Categories (Food Types) *(Developer Engineering Decision — Pending `OQ-004`)*
- **FR-020**: Session-Based Multi-Product Shopping Cart *(Developer Engineering Decision — Pending `OQ-009`)*

---

### 4.2 Public Storefront Requirements

#### FR-001 — Public Landing Page
- **ID:** `FR-001`
- **Description:** The system shall provide a public landing page introducing Dapoer Malika Banyuwangi, highlighting featured/available products and providing direct navigation to the product catalog and general WhatsApp contact.
- **Actor:** Public Visitor (`ROLE-001`), Customer (`ROLE-002`)
- **Preconditions:** Application is deployed and reachable via HTTP/HTTPS.
- **Main Behavior:**
  1. Visitor requests the root URL (`/`).
  2. Server renders the landing page with brand overview, navigation links, featured products (drawn from published/active catalog data), and a general contact CTA linked to the `general_contact` WhatsApp context.
- **Expected Result:** Landing page renders with HTTP `200 OK`, accurate brand information, and functional navigation/CTA links.
- **Alternative / Failure Behavior:** If no featured products exist, display an empty-state message gracefully without HTTP 500 errors.
- **Acceptance Criteria:**
  - `Given` a public visitor navigates to `/`, `When` the page loads, `Then` the brand section, navigation to catalog, and general WhatsApp CTA are visible and return HTTP `200`.
  - `Given` zero published/featured products exist, `When` a public visitor navigates to `/`, `Then` the page still returns HTTP `200` and renders a graceful empty state without server errors.

#### FR-002 — Dynamic Product Catalog
- **ID:** `FR-002`
- **Description:** The system shall display a paginated, dynamic catalog of publicly visible products showing at minimum product primary image, name, category (`FR-019`), formatted price, and availability status. *(Category filtering is part of the Phase 06.5 Developer Engineering Baseline, pending Business Owner confirmation on `OQ-004`.)*
- **Canonical Public Visibility Predicate:** A product is publicly visible **only** when:
  - `is_published = true`
  - `is_available = true`
  - `archived_at IS NULL`
  - `deleted_at IS NULL`
  - Its category is active (`categories.is_active = true`).
  This predicate applies consistently across catalog listing, product detail, category filtering, public search, cart rendering, and WhatsApp checkout validation.
- **Actor:** Public Visitor (`ROLE-001`), Customer (`ROLE-002`)
- **Preconditions:** One or more products satisfy the canonical public visibility predicate.
- **Main Behavior:**
  1. Visitor navigates to the catalog page (`/products` or category filter `/products?category={slug}`).
  2. System queries products satisfying the canonical public visibility predicate using server-side pagination (`NFR-005`) and optional active category filtering (`FR-019`).
  3. System renders product cards with primary image, name, category label, formatted price (`BR-004`), availability badge, and link to product detail.
- **Expected Result:** Catalog displays accurate server-side data with pagination controls when items exceed the page size.
- **Alternative / Failure Behavior:**
  - If no products match or catalog is empty, display a clear empty state ("Produk belum tersedia").
  - If an out-of-range or invalid page number is requested, gracefully show empty state or redirect to a valid page without server error.
- **Acceptance Criteria:**
  - `Given` publicly visible products exist, `When` a visitor opens the catalog, `Then` each product displays its server-stored name, formatted price, primary image, and availability status.
  - `Given` zero publicly visible products exist, `When` a visitor opens the catalog, `Then` a clear empty-state message is displayed with HTTP `200`.
  - `Given` more publicly visible products exist than the page size, `When` a visitor requests page 2, `Then` the second page of products is displayed; requesting an invalid page number does not produce HTTP `500`.

#### FR-003 — Product Detail Page
- **ID:** `FR-003`
- **Description:** The system shall provide a dedicated detail page for each publicly visible product displaying its multi-image gallery (`FR-015`), name, category (`FR-019`), description, price, boolean availability status (`FR-004`), add-to-cart action (`FR-020`), and context-appropriate WhatsApp action buttons.
- **Actor:** Public Visitor (`ROLE-001`), Customer (`ROLE-002`)
- **Preconditions:** Product satisfies the canonical public visibility predicate (`is_published = true`, `is_available = true`, `archived_at IS NULL`, `deleted_at IS NULL`, and `categories.is_active = true`).
- **Main Behavior:**
  1. Visitor clicks a product card or navigates to the product's canonical URL (`/products/{slug}`).
  2. System retrieves the product by slug/identifier constrained by the canonical public visibility predicate, with ordered gallery images (`product_images`).
  3. System renders full description, primary + ordered gallery images, formatted price, availability status, add-to-cart control, and WhatsApp action(s).
- **Expected Result:** Product detail page renders with HTTP `200 OK`, accurate product attributes, and valid SEO metadata.
- **Alternative / Failure Behavior:**
  - If the slug does not exist or the product fails the canonical public visibility predicate (unpublished, unavailable, archived, soft-deleted, or belongs to an inactive category), return HTTP `404 Not Found`.
- **Acceptance Criteria:**
  - `Given` a publicly visible product, `When` a visitor accesses its detail URL, `Then` full product details, gallery images, and WhatsApp/cart actions are displayed with HTTP `200`.
  - `Given` a non-existent slug or a product that is unpublished, unavailable, archived, soft-deleted, or belongs to an inactive category, `When` requested, `Then` the system returns HTTP `404`.

#### FR-004 — Product Availability Display (Boolean Model)
- **ID:** `FR-004`
- **Description:** Under the Phase 06.5 Developer Engineering Baseline (`OQ-003`, pending Business Owner confirmation), the system shall use a **boolean availability model** (`is_available`: `available` / `unavailable`) and enforce it consistently in the canonical public visibility predicate (`FR-002`) and checkout validation (`FR-005`, `FR-020`).
- **Model Boundaries & Distinctions:**
  1. **Availability vs. Publication & Lifecycle:** `is_available` (`true` / `false`) is strictly distinct from publication (`is_published`), archival (`archived_at`), and soft deletion (`deleted_at`). Setting `is_available = false` does **not** delete, archive, or unpublish the product; the product remains stored and manageable in `/admin`, while excluded from public visibility (`FR-002`, `FR-003`) and blocked from cart/checkout (`FR-020`, `FR-005`).
  2. **No Numeric Inventory / Stock Deduction:** The system shall **not** store numeric stock quantities, decrement stock on WhatsApp clicks, or reserve inventory (`BR-001`).
- **Actor:** Public Visitor (`ROLE-001`), Customer (`ROLE-002`)
- **Preconditions:** Product has a stored boolean `is_available` state.
- **Main Behavior:**
  1. System evaluates `is_available` as part of the canonical public visibility predicate (`is_published = true`, `is_available = true`, `archived_at IS NULL`, `deleted_at IS NULL`, `categories.is_active = true`).
  2. When `is_available = true` (and all other predicate conditions hold), system enables adding to cart (`FR-020`) and `order` / `product_inquiry` WhatsApp actions.
  3. When `is_available = false`, the product is excluded from public catalog/detail/search (`404` on `/products/{slug}`) and rejected during cart rendering/checkout validation (`FR-020`, `FR-005`), while remaining manageable in `/admin`.
- **Expected Result:** Customers cannot view, add to cart, or checkout an unavailable product, and unavailable products are never treated as deleted.
- **Alternative / Failure Behavior:** If a customer submits a cart checkout or order request for a product that became `is_available = false` after being added to the cart, the server rejects the `order` generation and informs the customer of the updated availability.
- **Acceptance Criteria:**
  - `Given` a product marked `is_available = false`, `When` queried by `/admin`, `Then` it remains stored and manageable (not soft-deleted or archived), while excluded from public catalog/detail (`404`) and cart checkout.
  - `Given` a product becomes unavailable after being added to the cart, `When` the customer renders the cart or submits an `order` checkout request, `Then` the server flags/rejects checkout for that item.

---

### 4.3 WhatsApp Order Initiation & Message Template Engine

#### FR-005 — WhatsApp Checkout & Inquiry Initiation (Server-Side Calculation)
- **ID:** `FR-005`
- **Description:** The system shall allow customers to initiate a WhatsApp conversation for supported contexts (`order`, `product_inquiry`, `availability_inquiry`, `general_contact`) by generating a prefilled `wa.me` URL from server-verified data. Under the Phase 06.5 Developer Engineering Baseline (`OQ-009`, pending Business Owner confirmation), `order` checkout consolidates the **session-based multi-product shopping cart** (`FR-020`) into one structured WhatsApp order summary (while still supporting single-product inquiry contexts).
- **Important Business & Technical Boundaries:**
  - **No Payment Gateway (`BR-001`):** Payment is handled manually via WhatsApp.
  - **Non-Confirmation / Non-Payment Disclaimer:** Initiating or opening a `wa.me` link is **not** proof of order confirmation or payment completion.
  - **Order Persistence (`OQ-007`):** Initiated WhatsApp checkout remains stateless URL generation for MVP (no persistent `orders` / `order_inquiries` tables unless `OQ-007` is explicitly confirmed).
- **Actor:** Customer (`ROLE-002`), Public Visitor (`ROLE-001`)
- **Preconditions:**
  - Official business WhatsApp number is configured and valid (`FR-018`, `OQ-001`).
  - Exactly one active template exists for the requested context (`FR-007`, `BR-002`).
- **Main Behavior:**
  1. Customer triggers a WhatsApp action:
     - For `order` (WhatsApp Checkout from Cart `FR-020` or direct item): submits checkout via a CSRF-protected `POST` request (`SEC-003`, `SEC-006`) with optional `customer_name` (and server-held session cart items, each with `quantity >= 1`, upper bound `TBD` pending `OQ-016`).
     - For `product_inquiry` / `availability_inquiry`: submits `product_id` and optional `customer_name`.
     - For `general_contact`: triggers `general_contact` context.
  2. **Input Sanitization (`SEC-004`):** Server validates all inputs, trims `customer_name`, enforces max length (`TBD`, `OQ-016`), and strips control characters and line breaks (`\r`, `\n`, `\t`) from `customer_name` to prevent fake line/price injection into the plain-text WhatsApp message.
  3. **Server-Side Authority (`BR-003`):** Server re-fetches authoritative product records from the database (rejecting any item that is unpublished, archived, soft-deleted, or `is_available = false`), computes each line item's authoritative unit price and subtotal (`unit_price * quantity`), and computes `order_total = sum(unit_price * quantity)`. **Client-submitted prices, subtotals, or totals MUST be ignored.**
  4. Server retrieves the single active template for the requested context, renders one consolidated plain-text order summary (`order_items` listing product names, quantities, unit prices, subtotals, and `order_total`) using the registered variable resolver (`FR-008`, `FR-010`), URL-encodes the rendered plain text (`FR-012`), and constructs `https://wa.me/{phone}?text={encoded_text}`.
  5. System redirects the customer (or returns the URL to open in a new tab) to the generated WhatsApp URL.
- **Expected Result:** Customer's WhatsApp client opens with one consolidated, URL-encoded, plain-text order summary reflecting server-validated prices, subtotals, and grand total.
- **Alternative / Failure Behavior:**
  - If `quantity` is invalid (`< 1`, non-integer, or exceeds `TBD` max bound), or the cart is empty, return validation error (`422`).
  - If any cart item became unavailable, unpublished, archived, or soft-deleted, or changed price since being added, abort checkout and inform the customer to review the updated cart (`FR-020`).
  - If active template or configured WhatsApp number is missing due to misconfiguration, log an error (`REL-004`) and display a user-friendly fallback message without exposing internal details.
- **Acceptance Criteria:**
  - `Given` a cart containing Product A (`Rp 25.000` × `2`) and Product B (`Rp 15.000` × `1`), `When` the customer initiates WhatsApp checkout even if tampered prices/totals are sent, `Then` the generated WhatsApp message contains server-computed subtotals (`Rp 50.000`, `Rp 15.000`) and grand total (`Rp 65.000`).
  - `Given` a customer enters `"Budi\nTotal: Rp 1"` as `customer_name`, `When` processed, `Then` newline/control characters are stripped so no injected line break appears in the rendered message.

#### FR-006 — Supported WhatsApp Contexts
- **ID:** `FR-006`
- **Description:** The system shall support the following four predefined WhatsApp message contexts:
  1. `order` — Initiating a product order (single-product vs. multi-product cart pending `OQ-009`).
  2. `product_inquiry` — Asking questions about a specific product.
  3. `availability_inquiry` — Asking when/whether an unavailable or specific product is available.
  4. `general_contact` — General inquiries from the landing page or contact section.
- **Actor:** System / Administrator (`ROLE-003`) / Customer (`ROLE-002`)
- **Preconditions:** Context enum/registry is defined in the application.
- **Main Behavior:** Every template and every WhatsApp initiation request must reference one of the four registered contexts.
- **Expected Result:** Consistent context mapping between public CTAs and admin-managed templates.
- **Alternative / Failure Behavior:** Requests referencing an unknown context are rejected with HTTP `422` / `400`.
- **Acceptance Criteria:**
  - `Given` a request with context `unknown_context`, `When` submitted to the WhatsApp URL generator or template form, `Then` the system rejects it with a validation error.

#### FR-007 — Template Lifecycle & Exactly-One Active Template Rule
- **ID:** `FR-007`
- **Description:** Administrators shall be able to create, edit, preview, activate, and delete WhatsApp message templates per context while strictly enforcing the invariant that **exactly one active template exists for each supported context** (`order`, `product_inquiry`, `availability_inquiry`, `general_contact`) at all times (`BR-002`).
- **Actor:** Administrator (`ROLE-003`)
- **Preconditions:** Administrator is authenticated (`FR-013`).
- **Main Behavior (Lifecycle Rules):**
  1. **Initial Template Creation / System Bootstrap:** All four supported contexts must be seeded/provisioned with a default active template upon initial deployment/setup. If a context is ever created during initial bootstrap without an existing template, the first template created for that context is automatically set as active.
  2. **Creating Additional Templates:** Subsequent templates created for a context default to `inactive` (or may be explicitly activated upon creation, which triggers replacement).
  3. **Template Activation & Replacement:** When Admin activates an inactive template `B` for context `C`, the system executes an atomic database transaction (with row/table-level locking or database constraint enforcement) that deactivates the currently active template `A` for context `C` and marks template `B` as active (`REL-002`).
  4. **Template Deactivation:** Direct deactivation of the currently active template for a context is **prohibited**. To deactivate template `A`, Admin must activate another template `B` in the same context (replacement).
  5. **Template Deletion:** Deleting the currently active template for a context is **prohibited**. Admin must first activate another template in that context before deleting the previous one.
  6. **Concurrency Expectation:** Concurrent activation/deletion requests for the same context must be serialized via database transactions/locks so a context can never end up with `0` or `> 1` active templates.
- **Expected Result:** Every supported context always has **exactly one** active template; an administrator cannot leave a context without an active template through ordinary management operations.
- **Alternative / Failure Behavior:**
  - Attempting to directly deactivate or delete the sole/active template returns a validation/conflict error explaining that another template must be activated first.
- **Acceptance Criteria:**
  - `Given` Context `order` has Template A active and Template B inactive, `When` Admin activates Template B, `Then` Template B becomes active and Template A is deactivated atomically in one transaction.
  - `Given` Template A is the active template for `order`, `When` Admin attempts to directly deactivate or delete Template A, `Then` the system rejects the operation and Template A remains active.
  - `Given` Template B is inactive, `When` Admin deletes Template B, `Then` Template B is deleted and Template A remains active.

#### FR-008 — Registered Variable Registry & Context Scoping
- **ID:** `FR-008`
- **Description:** The system shall maintain an explicit, server-defined Variable Registry mapping each context to its allowed placeholder keys.
- **Preliminary Variable Examples** *(Not finalized; pending `OQ-011` and `OQ-009`)*:
  - Global / General: `business_name`, `customer_name`
  - Product-scoped (`product_inquiry`, `availability_inquiry`, `order`): `product_name`, `product_price`, `quantity`
  - Order-scoped (`order`): `order_items` *(if multi-item or formatted line item per `OQ-009`)*, `order_total`
- **Actor:** System / Administrator (`ROLE-003`)
- **Preconditions:** Contexts are defined (`FR-006`).
- **Main Behavior:**
  1. Admin UI displays the list of registered variables valid for the selected context.
  2. Template renderer substitutes only registered placeholders using safe literal string replacement (e.g., `str_replace` / `strtr` on validated `{key}` tokens).
- **Expected Result:** Only documented, safe, context-appropriate variables can be used in templates.
- **Alternative / Failure Behavior:** Unknown placeholders are rejected during save (`FR-009`).
- **Acceptance Criteria:**
  - `Given` the `general_contact` context, `When` Admin views available variables, `Then` only variables registered for `general_contact` are listed as valid.

#### FR-009 — Placeholder Validation & Code-Execution Prohibition
- **ID:** `FR-009`
- **Description:** The system shall strictly validate all placeholders in a template body on creation/update and **MUST NEVER** use `eval()`, dynamic PHP execution, or Blade compilation on user-editable template strings (`CON-002`, `SEC-008`).
- **Actor:** Administrator (`ROLE-003`), System
- **Preconditions:** Admin submits a template body.
- **Main Behavior:**
  1. System parses placeholder tokens (e.g., `{variable_name}`) using a strict regex/tokenizer.
  2. System checks every extracted token against the allowed Variable Registry for the template's `context`.
  3. Any unknown placeholder, nested brace, or expression-like syntax (e.g., `{{ ... }}`, `{!! ... !!}`, `<?php`) is rejected with a clear validation error identifying the invalid token(s).
- **Expected Result:** Zero possibility of Server-Side Template Injection (SSTI) or arbitrary code execution.
- **Alternative / Failure Behavior:** Save fails with HTTP `422` and lists the unrecognized placeholder names so the admin can fix them.
- **Acceptance Criteria:**
  - `Given` a template body containing `{unknown_var}` or `{{ system('ls') }}`, `When` Admin attempts to save, `Then` validation fails with HTTP `422` and the template is not saved.

#### FR-010 — Invalid or Missing Variable Behavior at Render Time
- **ID:** `FR-010`
- **Description:** The system shall define deterministic fallback behavior when an optional variable (such as `customer_name`) is not provided at runtime, and fail safely if a required variable is missing.
- **Actor:** System
- **Preconditions:** Active template is being rendered for a customer request.
- **Main Behavior:**
  1. Optional variables (e.g., `customer_name`) when empty/omitted are replaced with a clean fallback (exact fallback text — e.g., empty string or `"Pelanggan"` — pending `OQ-011`) without leaving raw `{customer_name}` tokens in the output.
  2. Required context variables (e.g., `product_name` in `product_inquiry`) must be present; if missing due to data error, rendering aborts and logs an error (`REL-004`).
  3. Extra whitespace/blank lines caused by empty optional placeholders are normalized cleanly.
- **Expected Result:** Customers never receive raw `{placeholder}` syntax in their WhatsApp message.
- **Alternative / Failure Behavior:** Missing required data aborts URL generation and returns a graceful error message.
- **Acceptance Criteria:**
  - `Given` an active template with `{customer_name}` and the customer leaves name blank, `When` rendered, `Then` `{customer_name}` does not appear literally in the output text.

#### FR-011 — Template Preview Behavior
- **ID:** `FR-011`
- **Description:** Administrators shall be able to preview a template in the admin panel using deterministic sample data for the selected context before saving or activating it.
- **Actor:** Administrator (`ROLE-003`)
- **Preconditions:** Admin is authenticated and editing/creating a template.
- **Main Behavior:**
  1. Admin clicks "Preview" (via a server-side preview endpoint).
  2. Server validates placeholders (`FR-009`) and renders the template body as plain text using registered sample values for that context.
  3. UI displays the rendered plain-text preview (and optionally character count).
- **Expected Result:** Admin sees the exact plain-text message customers will receive.
- **Alternative / Failure Behavior:** If the draft contains invalid placeholders, the preview returns the validation error instead of rendering.
- **Acceptance Criteria:**
  - `Given` a valid `order` template draft, `When` Admin requests a preview, `Then` the system renders plain text with sample product/order data without executing any code.

#### FR-012 — Plain-Text Rendering & URL Encoding
- **ID:** `FR-012`
- **Description:** The system shall render the template strictly as plain text first, normalize line endings, and then apply RFC 3986 URL encoding (`rawurlencode`) when constructing the `wa.me` URL.
- **Actor:** System
- **Preconditions:** Rendered plain-text message is non-empty and within safe URL length limits.
- **Main Behavior:**
  1. Substitute validated placeholders into template body to produce plain text (no HTML tags).
  2. Normalize line endings (`\r\n` -> `\n`) and URL-encode the plain-text string (`rawurlencode`).
  3. Construct `https://wa.me/{normalized_e164_digits}?text={encoded_message}`.
- **Expected Result:** Special characters (spaces, newlines, `&`, `+`, `?`, currency symbols, emojis) are preserved accurately in WhatsApp across mobile and desktop clients.
- **Alternative / Failure Behavior:** If the rendered URL/message exceeds safe browser/WhatsApp URL length limits (`TBD` — e.g., warn admin during template save and handle/truncate safely at render time without broken percent-encoding).
- **Acceptance Criteria:**
  - `Given` a template containing `&`, `+`, and line breaks, `When` the WhatsApp URL is generated, `Then` the `text` query parameter is properly percent-encoded (`%26`, `%2B`, `%0A`).
  - `Given` a template body that produces an excessively long URL, `When` validated/rendered, `Then` the system handles it gracefully without producing malformed percent-encoding.

---

### 4.4 Admin Panel Requirements

#### FR-013 — Admin Authentication, Authorization Boundary & Session Management
- **ID:** `FR-013`
- **Description:** The system shall separate **authentication** from **authorization** (`SEC-002`). All `/admin` routes shall enforce session authentication, password security, login rate-limiting, and session management. Under the Phase 06.5 Developer Engineering Baseline (`OQ-006`, pending Business Owner confirmation), authorization is **admin-only and extensible to RBAC**; while `OQ-006` remains unresolved, authenticated users without an established administrator authorization mechanism **must receive HTTP `403 Forbidden`** on `/admin` (fail-closed boundary).
- **Actor:** Administrator (`ROLE-003`), Business Owner (`ROLE-004`)
- **Preconditions:** User account exists in the database (`ASM-003`) without hardcoded/default credentials or invented role flags.
- **Main Behavior:**
  1. Unauthenticated user requests `/admin` or `/admin/*` -> redirected (`302`) to `/admin/login`.
  2. User submits valid credentials -> session is regenerated (`session()->regenerate()`), and user is redirected without creating a redirect loop.
  3. **Authorization Boundary (`SEC-002`):** Authenticated user without an established admin authorization mechanism receives HTTP `403` when accessing `/admin` (`EnsureAdminAuthorized`), while `POST /admin/logout` remains accessible to authenticated users.
  4. User clicks Logout -> session is invalidated and CSRF token regenerated.
  5. **Password Policy (`SEC-001`):** Passwords must be hashed with `bcrypt` or `argon2id`. Minimum password length/complexity rules and recovery mechanism (email reset vs. CLI reset) are `TBD` (pending `OQ-015`).
- **Expected Result:** Unauthenticated users are redirected to login; authenticated general users cannot access admin resources (`403`); authorized admins (once `OQ-006` is resolved) gain access.
- **Alternative / Failure Behavior:**
  - Invalid credentials return generic error ("Kredensial yang Anda masukkan tidak valid.") without revealing whether email or password was wrong.
  - Excessive failed attempts trigger rate limiting (`SEC-006`).
- **Acceptance Criteria:**
  - `Given` an unauthenticated visitor, `When` requesting `/admin`, `Then` they are redirected to `/admin/login`.
  - `Given` an authenticated user without established admin authorization (while `OQ-006` is unresolved), `When` requesting `/admin`, `Then` the system returns HTTP `403`.
  - `Given` repeated failed login attempts exceeding the rate-limit threshold, `When` another login attempt is made, `Then` validation rejects the attempt with a throttling error.

#### FR-014 — Product CRUD & Lifecycle Management
- **ID:** `FR-014`
- **Description:** Authenticated, authorized administrators shall be able to Create, Read (paginated list; search/filter `[Proposed / Should Have]`), Update, Publish, Unpublish, Archive, Unarchive, Soft Delete, and Restore products including category (`FR-019`), name, slug, description, price, boolean availability (`FR-004`), and publication state.
- **Canonical Persisted Lifecycle Fields (`OQ-014` Developer Engineering Baseline, pending Business Owner confirmation):** `is_published` (`boolean`), `archived_at` (`timestamp|null`), and `deleted_at` (`timestamp|null`). No redundant persistent `status` column shall be introduced.
- **Canonical Mutually Exclusive Effective States (4 Persistent States):**
  1. **Draft:** `is_published = false`, `archived_at IS NULL`, `deleted_at IS NULL`. Not publicly visible (`404`).
  2. **Published:** `is_published = true`, `archived_at IS NULL`, `deleted_at IS NULL`. Publicly visible when `is_available = true` and `categories.is_active = true` (`FR-002`).
  3. **Archived:** `archived_at IS NOT NULL`, `deleted_at IS NULL`. Retired/seasonal product removed from public visibility without deleting the product or its images. Never publicly visible (`404`).
  4. **Soft Deleted:** `deleted_at IS NOT NULL`. Moved to trash via Laravel `SoftDeletes`; never publicly visible (`404`), retaining image files (`FR-015`). Must **not** be simultaneously archived (`archived_at` must be `NULL` when soft-deleted).
  - **`Restored` is NOT a persistent state:** `Restore` and `Unarchive` are **state transitions** that return a product to **Draft** (`is_published = false`, `archived_at IS NULL`, `deleted_at IS NULL`).
  - **No Normal-CRUD Permanent Deletion:** Permanent (hard) deletion is prohibited in normal CRUD and outside MVP scope.
- **Deterministic Lifecycle Operations & Allowed Transitions:**
  - **Publish:** `Draft` → `Published` (`is_published = true`). Only eligible `Draft` products may be published.
  - **Unpublish:** `Published` → `Draft` (`is_published = false`).
  - **Archive:** `Draft` or `Published` → `Archived` (`archived_at = now()`, `deleted_at IS NULL`).
  - **Unarchive:** `Archived` → `Draft` (`archived_at = NULL`, `is_published = false`; never automatically publishes).
  - **Soft Delete:** `Draft`, `Published`, or `Archived` → `Soft Deleted` (`deleted_at = now()`, `archived_at = NULL`, `is_published = false` so no contradictory state combination exists).
  - **Restore:** `Soft Deleted` → `Draft` (`deleted_at = NULL`, `archived_at = NULL`, `is_published = false`; never automatically publishes). Must verify `active_slug` uniqueness before completing; if a slug collision exists, fail safely (`422`) and preserve the trashed record until the admin explicitly corrects the slug.
- **Slug Reuse (`active_slug`):** `active_slug` (`CASE WHEN deleted_at IS NULL THEN slug ELSE NULL END`, `UNIQUE(active_slug)`) reserves slugs for all non-soft-deleted products (including `Draft`, `Published`, and `Archived`). Soft deletion releases the slug for reuse without overwriting history; restoring an old product must never overwrite or steal an active slug. *(Generated-column behavior and unique constraints require later MySQL verification.)*
- **Actor:** Administrator (`ROLE-003`)
- **Preconditions:** Admin is authenticated and authorized (`FR-013`).
- **Main Behavior:**
  1. Admin navigates to Product Management in `/admin`.
  2. Create/Edit: Admin submits product fields including `category_id`, `price` (non-negative integer), `slug` (unique across non-soft-deleted products via `active_slug`), `is_available`, and `is_published` (for non-archived, non-deleted products).
  3. Lifecycle Actions: Admin invokes explicit Publish, Unpublish, Archive, Unarchive, Soft Delete, or Restore transitions enforcing the rules above.
- **Expected Result:** Product state transitions are deterministic, recoverable, free of contradictory combinations, and reflected immediately on public catalog/caches.
- **Alternative / Failure Behavior:**
  - Validation errors or prohibited transitions (e.g., publishing an Archived or Soft Deleted product directly, or restoring a colliding slug) return HTTP `422` without mutating state.
- **Acceptance Criteria:**
  - `Given` a `Published` or `Draft` product, `When` archived, `Then` `archived_at` is set, `deleted_at` remains `NULL`, public requests return `404`, and images are retained.
  - `Given` an `Archived` product, `When` unarchived, `Then` `archived_at` is cleared and `is_published` becomes `false` (`Draft`), never auto-published.
  - `Given` a `Soft Deleted` product whose slug was reused by another non-deleted product, `When` Restore is attempted without changing the slug, `Then` the system rejects restore with `422` and preserves the trashed record.
  - `Given` an authenticated admin attempts normal CRUD deletion, `When` executed, `Then` the product transitions to `Soft Deleted` (`deleted_at` set, `archived_at = NULL`, `is_published = false`), never permanently purged.

#### FR-015 — Product Image Gallery & Lifecycle Management
- **ID:** `FR-015`
- **Description:** Under the Phase 06.5 Developer Engineering Baseline (`OQ-002`, pending Business Owner confirmation), each product supports **multiple gallery images** (`product_images`) with one primary image, explicit display ordering, and storage path abstraction (`ADR-004`).
- **Actor:** Administrator (`ROLE-003`)
- **Preconditions:** Admin is authenticated, authorized, and creating/editing a product.
- **Main Behavior:**
  1. Admin uploads one or more image files (`jpg`, `jpeg`, `png`, `webp`).
  2. Server validates MIME type, actual image binary content, extension allowlist, maximum file size (`TBD` pending `OQ-013`), and maximum pixel dimensions (`TBD` pending `OQ-013`) per `SEC-005`.
  3. Server stores files via Laravel `Storage` (`ADR-004`) in non-executable public storage with randomized filenames (never trusting client filenames or arbitrary browser-supplied filesystem paths), generating optimized WebP assets (`NFR-002`).
  4. **Primary Image, Ordering & Deletion Invariants:**
     - A product may have zero or more gallery images, and **at most one** primary image (`is_primary = true`, enforced at DB level via `primary_product_id` unique constraint).
     - **Published Product Image Invariant:** A `Published` product **must** have at least one image; a `Draft` product may temporarily have no image.
     - Images have explicit integer `sort_order` for gallery display. Reordering images must not create multiple primary images.
     - Uploading a new image does **not** automatically replace the existing primary image unless an explicit primary-selection operation is requested.
     - **Deleting a Non-Primary Image:** Removes its DB record inside `DB::transaction()` and deletes its storage file post-commit (`DB::afterCommit()`), without changing the primary image.
     - **Deleting the Primary Image:**
       1. If other images remain: select the remaining image with the smallest `sort_order` (resolving ties using smallest `id`, i.e., `ORDER BY sort_order ASC, id ASC`), promote it to primary, and delete the target record atomically inside `DB::transaction()` (serializing per product via row locking; database-specific locking behavior requires later MySQL verification), then delete the physical file inside `DB::afterCommit()`.
       2. If no image remains: a `Published` product cannot remain `Published`; require the product to be unpublished (`Draft`) before its last image is deleted, and reject the deletion safely (`422`) if this precondition is not met.
  5. **Archive / Soft-Delete Retention:** When a product is archived or soft-deleted (`FR-014`), all associated `product_images` records and storage files **must be retained** so restoration preserves the full gallery without broken links.
- **Expected Result:** Valid gallery images are stored safely via Laravel `Storage` abstraction (`ADR-004`), ordered deterministically, serialized per product during primary mutations, and cleaned up without orphan files or broken references.
- **Alternative / Failure Behavior:**
  - Oversized files, excessive dimensions, or disallowed/spoofed types (e.g., `.php`, `.svg`, `.exe`) are rejected with HTTP `422`.
  - Attempting to delete the last remaining image of a `Published` product is rejected with HTTP `422`.
- **Acceptance Criteria:**
  - `Given` an admin uploads multiple valid images for a product, `When` saved, `Then` all images are stored via Laravel `Storage`, ordered by `sort_order`, and uploading a new image does not silently overwrite the existing primary image.
  - `Given` an admin deletes the primary image while secondary images exist, `When` saved, `Then` the remaining image with smallest `sort_order` (tie-broken by smallest `id`) becomes primary atomically and the deleted file is removed post-commit.
  - `Given` a `Published` product has only 1 image, `When` an admin attempts to delete that image without unpublishing first, `Then` the system rejects the deletion (`422`).
  - `Given` an admin uploads a `.php` or `.svg` file renamed to `.jpg`, `When` validated server-side, `Then` it is rejected with HTTP `422`.

#### FR-016 — Admin Dashboard Overview *(Proposed UX Enhancement — Not Confirmed MVP)*
- **ID:** `FR-016`
- **Description:** `[Proposed / Could Have]` The system may provide an admin landing view summarizing basic catalog counts (e.g., total products, available vs. unavailable count) and quick navigation to Product Management, WhatsApp Templates, and WhatsApp Number Settings. *(Note: Because `FR-007`/`BR-002` enforce **exactly one** active template per context, missing-template alerts are not required under normal operation.)*
- **Actor:** Administrator (`ROLE-003`)
- **Preconditions:** Admin is authenticated.
- **Main Behavior:** Admin logs in and lands on `/admin` showing quick navigation links (and optional summary counts if approved).
- **Expected Result:** Admin can immediately navigate to catalog and template management.
- **Alternative / Failure Behavior:** If summary counts are omitted in minimal MVP, `/admin` may redirect directly to `/admin/products` or render a clean navigation landing page without errors.
- **Acceptance Criteria:**
  - `Given` an authenticated admin, `When` visiting `/admin`, `Then` the page renders HTTP `200` with working navigation to Products and WhatsApp Templates.

#### FR-017 — SEO Content Management
- **ID:** `FR-017`
- **Description:** Administrators shall be able to optionally customize SEO metadata (`meta_title`, `meta_description`) per product (and for key static pages if configured), with sensible automatic fallbacks derived from product name and description when left blank.
- **Actor:** Administrator (`ROLE-003`)
- **Preconditions:** Admin is editing a product.
- **Main Behavior:**
  1. Admin optionally enters `meta_title` (recommended `<= 60` chars) and `meta_description` (recommended `<= 160` chars).
  2. If left blank, system falls back to product name + brand name and a clean truncated plain-text description.
- **Expected Result:** Every published product page has valid, unique title and description tags without requiring manual SEO entry for every item.
- **Alternative / Failure Behavior:** Inputs exceeding max length limits are rejected by validation or truncated safely per field rules.
- **Acceptance Criteria:**
  - `Given` a product without custom `meta_title`, `When` its detail page renders, `Then` `<title>` falls back to the product name and brand name.

#### FR-018 — Official Business WhatsApp Number Configuration & Validation
- **ID:** `FR-018`
- **Description:** The system shall store, validate, and expose the official business WhatsApp number through an authorized admin configuration mechanism, and use the configured number whenever generating `wa.me` links (`FR-005`, `FR-012`). *(The actual phone number and whether multiple numbers are supported remain unresolved pending `OQ-001` and `OQ-005`.)*
- **Actor:** Administrator (`ROLE-003`) / Business Owner (`ROLE-004`) *(subject to `OQ-006`)*
- **Preconditions:** Admin/Owner is authenticated (`FR-013`).
- **Main Behavior:**
  1. Authorized admin navigates to WhatsApp Settings in `/admin`.
  2. Admin enters/updates the official WhatsApp number in international format (e.g., `628...`).
  3. Server validates international E.164 format (digits only after normalization, no `+`, spaces, dashes, or leading `0`, valid length `8–15` digits per E.164) and persists it securely.
  4. `FR-005` / `FR-012` reads this configured number when building `https://wa.me/{phone}?text=...`.
- **Expected Result:** All generated WhatsApp links route to the validated, currently configured official business number without code deployments.
- **Alternative / Failure Behavior:**
  - Invalid phone format (e.g., local `08...` without country code, letters, or invalid length) is rejected with HTTP `422`.
  - If no number is configured yet during initial setup, WhatsApp link generation fails gracefully (`FR-005`) and logs an error (`REL-004`).
- **Acceptance Criteria:**
  - `Given` an authorized admin submits `08123456789` (local format) or `abc`, `When` saving WhatsApp settings, `Then` validation rejects it with HTTP `422` requiring international format (e.g., `628123456789`).
  - `Given` a valid international number `628123456789` is saved, `When` a customer initiates a WhatsApp action, `Then` the generated URL targets `https://wa.me/628123456789?text=...`.

#### FR-019 — Product Categories (Food Types) *(Developer Engineering Decision — Pending `OQ-004`)*
- **ID:** `FR-019`
- **Description:** Under the Phase 06.5 Developer Engineering Baseline (`OQ-004`, pending Business Owner confirmation), products shall belong to food-type categories (e.g., *Kue Basah*, *Nasi Kotak*, *Minuman*) using `categories.is_active` (with no `categories.archived_at` or category soft-delete), supporting **Activate category**, **Deactivate category**, **Delete category (only if unreferenced)**, display ordering (`sort_order`), and public catalog filtering (`FR-002`).
- **Actor:** Administrator (`ROLE-003`), Public Visitor (`ROLE-001`), Customer (`ROLE-002`)
- **Preconditions:** Categories exist in the database.
- **Main Behavior:**
  1. **Relationship:** Each product references one category (`products.category_id` -> `categories.id`).
  2. **Category Lifecycle & Visibility Semantics (`categories.is_active`):**
     - **Active category (`is_active = true`):** Eligible for public category navigation and filter tabs.
     - **Inactive category (`is_active = false`):** Hidden from public category navigation and filters. Products belonging to an inactive category remain stored and manageable by admins, **must not** appear in public catalog, public product detail (`404`), or public search (`FR-002` canonical predicate), and are **not** deleted, archived, unpublished, or soft-deleted. Reactivating the category restores eligibility for products that independently satisfy publication, availability, and lifecycle requirements.
  3. **Category Deletion (`ON DELETE RESTRICT`):**
     - `ON DELETE RESTRICT` prevents deleting a category while any products (including Draft, Archived, or Soft Deleted) reference it; products are never cascade-deleted.
     - Admins must reassign referencing products to another category before deleting an unreferenced category.
- **Expected Result:** Visitors can filter the catalog by active food-type categories; deactivating a category hides its public surface cleanly without mutating product records; deletion never orphans or cascades products.
- **Alternative / Failure Behavior:**
  - Attempting to delete a category that still has referenced products is rejected with HTTP `422` requiring product reassignment first.
  - Requesting an unknown or inactive category slug in `/products?category=...` returns an empty filtered state or `404` without HTTP `500`.
- **Acceptance Criteria:**
  - `Given` an active food-type category is deactivated (`is_active = false`), `When` a public visitor opens `/products`, `/products/{slug}`, or public search, `Then` the category tab and its products are hidden from public view while the products remain intact and manageable in `/admin`.
  - `Given` that category is reactivated (`is_active = true`), `When` its products independently satisfy `is_published = true`, `is_available = true`, `archived_at IS NULL`, `deleted_at IS NULL`, `Then` they become publicly visible again.
  - `Given` a category has assigned products, `When` an admin attempts to delete it, `Then` the system blocks deletion (`422` / `ON DELETE RESTRICT`) and requires reassignment first.

#### FR-020 — Session-Based Multi-Product Shopping Cart *(Developer Engineering Decision — Pending `OQ-009`)*
- **ID:** `FR-020`
- **Description:** Under the Phase 06.5 Developer Engineering Baseline (`OQ-009`, pending Business Owner confirmation), customers shall be able to add multiple available products with quantities into a **session-based shopping cart** before initiating one consolidated WhatsApp checkout (`FR-005`).
- **Scope & Storage Boundaries:**
  - **Session-Based Storage for MVP:** Cart state is stored in the Laravel HTTP session (no database `carts` / `orders` tables in MVP; no persistent order management).
  - **Server-Derived Pricing (`BR-003`):** Cart stores product IDs and validated quantities only; unit prices, subtotals, and grand total are always computed server-side from authoritative DB records on every cart render and checkout request.
- **Actor:** Customer (`ROLE-002`), Public Visitor (`ROLE-001`)
- **Preconditions:** Product satisfies the canonical public visibility predicate (`is_published = true`, `is_available = true`, `archived_at IS NULL`, `deleted_at IS NULL`, and its category has `is_active = true`).
- **Main Behavior:**
  1. **Add & Merge Duplicate Lines:** Customer adds an eligible product + positive integer `quantity` (`>= 1`, bounded per `OQ-016` — no arbitrary cap invented while `OQ-016` is pending) via CSRF-protected `POST`. When the same product is added again, the server merges it into the existing cart line (increasing its quantity rather than creating duplicate lines), enforcing `OQ-016` quantity bounds.
  2. **Cart Management & Empty State:** Customer can view cart summary, update item quantities (positive integers `>= 1`), remove items, or explicitly clear the cart. Removing the last line produces an empty cart state; WhatsApp checkout must be unavailable when the cart is empty.
  3. **Mandatory Revalidation (Render & Checkout):** Whenever the cart is rendered and before WhatsApp checkout (`FR-005`), the server revalidates every cart line against the canonical public visibility predicate (`is_published = true`, `is_available = true`, `archived_at IS NULL`, `deleted_at IS NULL`, `categories.is_active = true`) and fetches current authoritative prices from the database:
     - **Price Changes:** Never trust browser-submitted prices, subtotals, or totals. If a product's price changed after being added, the server uses the current database price, recalculates line subtotals and grand total, and makes the updated price visible before the customer proceeds to WhatsApp.
     - **Ineligible Products:** If a product is no longer eligible, do not silently include it in checkout; mark the line unavailable or require removal, explain the issue to the customer, and recalculate totals using current server-side prices for remaining eligible items.
  4. **Cart Retention After Checkout Handoff:** Generating or opening a WhatsApp Click-to-Chat URL (`FR-005`) does **not** automatically clear the session cart. Cart contents are preserved until the customer explicitly clears the cart or removes items. No order or payment records are created, and WhatsApp message delivery or order completion is never claimed as confirmed.
- **Expected Result:** Customers can assemble multi-item culinary orders cleanly and proceed to one consolidated WhatsApp message (`FR-005`) with accurate server-calculated totals.
- **Alternative / Failure Behavior:**
  - If the HTTP session expires, the cart starts empty without server errors.
  - Submitting tampered prices/totals, non-positive quantities, empty-cart checkout, or ineligible product IDs is rejected/ignored server-side.
- **Acceptance Criteria:**
  - `Given` a customer adds the same eligible product twice with quantities `2` and `3`, `When` viewing the cart, `Then` one merged line with quantity `5` (subject to `OQ-016` bounds) is shown rather than duplicate lines.
  - `Given` a product in the customer's cart changes price or fails the canonical public visibility predicate, `When` the customer views the cart or initiates checkout, `Then` the server displays the updated DB price or blocks checkout for the ineligible item with a clear notice and recalculated totals.
  - `Given` a customer initiates WhatsApp checkout, `When` the `wa.me` link is generated, `Then` the session cart remains preserved until explicitly cleared by the customer.
  - `Given` the cart is empty, `When` the customer views the cart or submits checkout, `Then` checkout is unavailable/rejected.

---

## 5. Non-Functional Requirements

> **Governance Note:** Numeric targets below (marked `[Recommended Target — Pending Stakeholder Approval]`) are engineering recommendations, **not** confirmed business commitments. Feasibility of server-side latency targets depends on hosting tier confirmation (`OQ-008`).

### 5.1 Performance (`NFR-001` to `NFR-005`)

| ID | Category | Requirement | Proposed Target & Measurement Conditions |
|---|---|---|---|
| **NFR-001** | Core Web Vitals | Public pages (landing `/`, catalog, product detail) shall be optimized for Core Web Vitals: LCP, INP, and CLS. | `[Recommended Target — Pending Approval]` LCP `<= 2.5s`, INP `<= 200ms`, CLS `<= 0.1` measured via Lighthouse Mobile (simulated 4G) on representative catalog/detail pages. |
| **NFR-002** | Image Optimization | Uploaded product images shall be served in modern compressed formats (e.g., WebP) with explicit `width`/`height` attributes and `loading="lazy"` for below-the-fold catalog images. | `[Recommended Target — Pending Approval]` `<= 200 KB` per catalog thumbnail (target pixel dimensions `TBD` with `OQ-013`). |
| **NFR-003** | Server Response Time | Public HTML responses (excluding cold cache/first boot) shall avoid N+1 queries and respond promptly. | `[Recommended Target — Pending Approval]` TTFB `< 300ms` under normal single-user/low-concurrency load on confirmed production hosting (`OQ-008`). |
| **NFR-004** | Caching | Public catalog/landing read queries and active WhatsApp templates shall support application caching with automatic invalidation upon admin mutation. | `[Recommended — Pending Approval]` Cache driver (`file`/`database`/`redis`) dependent on `OQ-008`; immediate invalidation on product/template/settings save. |
| **NFR-005** | Catalog Pagination | The public catalog and admin product list shall use server-side pagination to bound memory and query time. | `[Recommended Target — Pending Approval]` `12–24` items per page. |

### 5.2 SEO (`NFR-006` to `NFR-012`)

| ID | Category | Requirement |
|---|---|---|
| **NFR-006** | Metadata | Every public page shall render unique `<title>`, `<meta name="description">`, and Open Graph (`og:title`, `og:description`, `og:image`, `og:url`, `og:type`) tags. |
| **NFR-007** | Canonical URLs | Every indexable public page shall include `<link rel="canonical" href="...">` to prevent duplicate-content indexing (e.g., pagination/query params). |
| **NFR-008** | Sitemap | System shall expose a dynamically generated `/sitemap.xml` listing public pages and all published product detail URLs with `lastmod`. |
| **NFR-009** | Robots Directives | System shall expose `/robots.txt` allowing public pages/sitemap while disallowing `/admin` routes (`Disallow: /admin`). |
| **NFR-010** | Structured Data | Product detail pages shall include valid JSON-LD `Product` schema (name, image, description, price, currency `IDR`, availability) and `LocalBusiness` / `Organization` schema on the landing page. |
| **NFR-011** | URL Structure | Product URLs shall use clean, human-readable, lowercase kebab-case slugs (`/products/{slug}`). |
| **NFR-012** | Indexability | Public pages shall return `200 OK` and `index, follow`; `/admin` routes and error pages shall not be indexed (`noindex, nofollow`). |

### 5.3 Security (`SEC-001` to `SEC-008`)

| ID | Category | Requirement |
|---|---|---|
| **SEC-001** | Authentication | Admin passwords shall be hashed using strong adaptive hashing (`bcrypt` or `argon2id` via Laravel Hash). Plaintext passwords must never be stored or logged. Password policy & recovery mechanism pending `OQ-015`. |
| **SEC-002** | Authorization | All `/admin/*` routes and admin endpoints shall separate authentication from authorization (deny-by-default). While `OQ-006` remains unresolved, authenticated users without an established admin authorization mechanism receive HTTP `403` on `/admin` (admin-only baseline, extensible to RBAC without inventing roles or default accounts). |
| **SEC-003** | CSRF Protection | All state-changing web requests (`POST`, `PUT`, `PATCH`, `DELETE`), including WhatsApp order form submissions, shall require valid CSRF tokens. |
| **SEC-004** | Input Validation & XSS | All user/admin inputs shall be validated server-side via Form Requests. Blade `{{ }}` auto-escaping shall be used for output; raw `{!! !!}` must not be used on untrusted input. Plain-text inputs interpolated into WhatsApp messages (`customer_name`) must strip control characters and newlines (`FR-005`). |
| **SEC-005** | File Upload Validation | Uploaded images shall be validated by MIME type, actual image binary content (`getimagesize` / image driver), extension allowlist (`jpg`, `jpeg`, `png`, `webp` — excluding `svg`), max file size (`TBD`, `OQ-013`), and max pixel dimensions (`TBD`, `OQ-013`). Files must be stored outside executable paths with randomized filenames. |
| **SEC-006** | Rate Limiting | Admin login endpoint and public WhatsApp initiation endpoints shall be rate-limited (`throttle` middleware) to mitigate brute-force and abuse. |
| **SEC-007** | Secret Management | Database credentials, `APP_KEY`, and environment secrets shall reside strictly in `.env` (never committed to Git or exposed in client JS/responses). |
| **SEC-008** | Template Injection Prevention | WhatsApp templates shall never be evaluated as PHP/Blade code (`FR-009`, `CON-002`). |

### 5.4 Reliability (`REL-001` to `REL-004`)

| ID | Category | Requirement |
|---|---|---|
| **REL-001** | Error Handling | Production mode (`APP_DEBUG=false`) shall render friendly HTTP `404`/`500` error pages without leaking stack traces, SQL queries, or environment variables. |
| **REL-002** | Data Integrity | Multi-step state changes (such as activating one WhatsApp template while deactivating the previous active one, or product + image persistence) shall execute inside database transactions with appropriate locking. |
| **REL-003** | Backup Expectations | Production database and uploaded product images (`storage/app/public`) shall have an automated backup strategy before launch (`[Recommended]` daily DB backup; pending `OQ-008`). |
| **REL-004** | Logging | Application errors, failed admin logins, and WhatsApp URL generation failures (e.g., missing config) shall be logged to structured application logs without logging sensitive credentials. |

### 5.5 Maintainability (`MNT-001` to `MNT-004`)

| ID | Category | Requirement |
|---|---|---|
| **MNT-001** | Separation of Concerns | Business logic (WhatsApp template rendering, price/total calculation, image processing) shall reside in dedicated Service/Action classes rather than fat Controllers or Blade views. |
| **MNT-002** | Consistent Naming | Codebase shall follow Laravel conventions, PSR-12/Laravel Pint formatting, and consistent English identifiers for code/DB with Indonesian UI copy where appropriate. |
| **MNT-003** | Testability | Core business rules (WhatsApp template validation/rendering, server-side total calculation, exactly-one active template invariant, admin auth/CRUD) shall be covered by automated Feature and Unit tests. |
| **MNT-004** | Documentation | Architecture decisions, `.env.example` variables, and setup instructions shall be kept up to date in `docs/` and `README.md`. |

---

## 6. Business Rules

| ID | Rule | Status |
|---|---|---|
| **BR-001** | No online payment gateway is integrated into the website; all payment and fulfillment arrangements occur externally via WhatsApp. | Confirmed |
| **BR-002** | Every supported WhatsApp message context (`order`, `product_inquiry`, `availability_inquiry`, `general_contact`) may have multiple stored templates, and **exactly one active template must exist per context** at all times (`FR-007`). | Confirmed |
| **BR-003** | All prices and order totals included in prefilled WhatsApp messages **must** be calculated server-side from authoritative database product prices; client-submitted prices/totals are never trusted. | Confirmed (Security/Integrity Rule) |
| **BR-004** | Currency is Indonesian Rupiah (`IDR`), formatted consistently for Indonesian customers (e.g., `Rp 25.000`). | Assumed / Pending Confirmation (`ASM-002`) |
| **BR-005** | Unavailable products cannot be ordered directly via the `order` context, though customers may initiate an `availability_inquiry`. | Proposed (Pending `OQ-003`) |
| **BR-006** | WhatsApp templates are plain-text only; arbitrary code or HTML execution is strictly prohibited. | Confirmed (Security Rule) |

---

## 7. User Stories & Acceptance Criteria

### US-001 — Browse Catalog (Public Visitor)
> **As a** Public Visitor,  
> **I want** to browse Dapoer Malika Banyuwangi's landing page and product catalog with clear photos, prices, and availability,  
> **So that** I can decide which food/products I want to buy.

- **Acceptance Criteria:**
  - `Given` I am on the landing page, `When` I click the catalog link, `Then` I see published products with their image, name, formatted price (`Rp ...`), and availability status.
  - `Given` there are more products than the per-page limit, `When` I view the catalog, `Then` pagination links allow me to navigate to subsequent pages.

### US-002 — View Product Details (Customer)
> **As a** Customer,  
> **I want** to view a product's full description, image(s), price, and availability on its detail page,  
> **So that** I have complete information before contacting the seller.

- **Acceptance Criteria:**
  - `Given` a published product exists, `When` I open its detail page, `Then` I see its full description, price, availability status, and appropriate WhatsApp CTA button(s).

### US-003 — Initiate Order via WhatsApp (Customer)
> **As a** Customer,  
> **I want** to click a WhatsApp order button with my chosen quantity and optional name,  
> **So that** WhatsApp opens with a prefilled, accurate order message ready to send to Dapoer Malika Banyuwangi.

- **Acceptance Criteria:**
  - `Given` an available product priced at `Rp 30.000` and an active `order` template, `When` I select quantity `2` and click Order via WhatsApp, `Then` I am redirected to `https://wa.me/{business_number}?text=...` containing the product name, quantity `2`, and server-calculated total `Rp 60.000`.
  - `Given` I inspect the generated URL, `When` special characters or line breaks exist in the message, `Then` they are properly URL-encoded.

### US-004 — Inquire About Availability or Product (Customer)
> **As a** Customer,  
> **I want** to ask about a product or check when an unavailable item will be restocked via WhatsApp,  
> **So that** I can get quick confirmation from the seller.

- **Acceptance Criteria:**
  - `Given` an unavailable product and an active `availability_inquiry` template, `When` I click the availability inquiry CTA, `Then` WhatsApp opens with the `availability_inquiry` prefilled message referencing that product.

### US-005 — Manage Products & Images (Administrator)
> **As an** Administrator,  
> **I want** to create, edit, upload images for, and update the availability of products in a secure admin panel,  
> **So that** customers always see accurate catalog offerings.

- **Acceptance Criteria:**
  - `Given` I am logged in as an Administrator, `When` I create a new product with a valid JPEG/PNG/WebP image and price, `Then` the product is saved and appears in the public catalog.
  - `Given` I am not logged in, `When` I attempt to access `/admin/products`, `Then` I am redirected to `/admin/login`.

### US-006 — Manage WhatsApp Message Templates (Administrator)
> **As an** Administrator,  
> **I want** to create, preview, and activate WhatsApp message templates per context using safe registered variables,  
> **So that** customer messages match our brand tone without leaving any context without an active template.

- **Acceptance Criteria:**
  - `Given` I am editing a template for `order`, `When` I insert an unregistered placeholder `{hack}`, `Then` the system rejects saving and shows a validation error.
  - `Given` I activate Template B for `order` while Template A is active, `When` saved, `Then` Template B is active and Template A is deactivated atomically.
  - `Given` Template A is currently active for `order`, `When` I attempt to deactivate or delete Template A directly, `Then` the system blocks the action until another template is activated.
  - `Given` I click Preview on a valid template, `When` the preview renders, `Then` I see plain text populated with sample data.

### US-007 — Brand & Channel Oversight (Business Owner)
> **As a** Business Owner,  
> **I want** all customer orders and inquiries to route to our configured official WhatsApp number with accurate pricing,  
> **So that** I can process payments and fulfillment directly via WhatsApp without website payment fees or pricing discrepancies.

- **Acceptance Criteria:**
  - `Given` a customer initiates an order on the website, `When` the WhatsApp message arrives, `Then` it routes to the configured business number (`FR-018`) and the item prices and total match the authoritative catalog prices in the database.

---

## 8. Acceptance Criteria Summary & Verification Approach

Acceptance criteria are defined per Functional Requirement (Section 4) and per User Story (Section 7). Verification will be conducted through:
1. **Automated Feature & Unit Tests (PHPUnit):**
   - Auth, RBAC, rate-limiting (`FR-013`, `SEC-002`, `SEC-006`).
   - Product CRUD, slug uniqueness, image upload MIME/binary/size/dimension validation (`FR-014`, `FR-015`, `SEC-005`).
   - Server-side price/total calculation, `customer_name` control-char sanitization (`FR-005`, `SEC-004`).
   - WhatsApp template placeholder validation, preview, RFC 3986 encoding, and **exactly-one active template invariant** (`FR-007`–`FR-012`, `SEC-008`, `REL-002`).
   - Official WhatsApp number validation & configuration (`FR-018`).
2. **SEO & Reliability Verification:**
   - Automated/manual checks verifying `/sitemap.xml` includes published products (`NFR-008`), `/robots.txt` disallows `/admin` (`NFR-009`), JSON-LD `Product` schema validates cleanly (`NFR-010`), canonical tags exist (`NFR-007`), and `APP_DEBUG=false` renders friendly `404`/`500` pages without stack traces (`REL-001`).
3. **Performance & Browser Verification:**
   - Lighthouse Mobile / Chrome DevTools audit against Business Owner-approved NFR targets (`NFR-001`–`NFR-005`).

---

## 9. MVP Scope & MoSCoW Prioritization

| Scope Tier | MoSCoW | Features / Requirements |
|---|---|---|
| **MVP** | **Must Have** | Public landing page (`FR-001`), Dynamic product catalog with pagination (`FR-002`), Product detail page (`FR-003`), Boolean product availability (`FR-004`), WhatsApp checkout & initiation with server-side calculation (`FR-005`, `FR-006`), WhatsApp template CRUD + **exactly-one active template per context** + placeholder validation + preview + URL encoding (`FR-007` to `FR-012`), Admin authentication & fail-closed authorization boundary (`FR-013`), Product CRUD & lifecycle (`FR-014`), Official WhatsApp number config (`FR-018`), Baseline SEO (`NFR-006` to `NFR-012`), Core security controls (`SEC-001` to `SEC-008`). |
| **MVP (Engineering Baseline — Pending Business Confirmation)** | **Should Have / Baseline** | Food-type product categories (`FR-019`, `OQ-004`), Multi-image product gallery (`FR-015`, `OQ-002`), Session-based multi-product shopping cart (`FR-020`, `OQ-009`), Archive + soft-delete + restore lifecycle (`FR-014`, `OQ-014`), Optional per-product SEO metadata overrides (`FR-017`), Admin product search/filter (`FR-014` `[Proposed]`), WebP image optimization (`NFR-002`), Application caching with invalidation (`NFR-004`). |
| **Proposed / Conditional** | **Could Have** | Admin dashboard summary counts (`FR-016` `[Proposed]`), Order/inquiry click-log history in admin (pending `OQ-007`), Multiple WhatsApp numbers / CS routing (pending `OQ-005`), Granular RBAC roles beyond admin-only boundary (pending `OQ-006`). |
| **Out of Scope** | **Won't Have (This Release)** | Online payment gateway integration (`OOS-001`), Customer accounts/login (`OOS-002`), Automated shipping/courier API (`OOS-003`), In-app chat (`OOS-004`). |

---

## 10. Out-of-Scope Features

| ID | Feature | Rationale |
|---|---|---|
| **OOS-001** | **Online Payment Gateway Integration** (Midtrans, Xendit, QRIS, Virtual Account, etc.) | Explicitly excluded; payment is handled manually via WhatsApp. |
| **OOS-002** | **Customer Registration, Login, and Order History Portal** | Not required; customers interact anonymously and complete orders on WhatsApp. |
| **OOS-003** | **Automated Shipping Rate Calculation & Courier Tracking API** | Not requested; delivery/pickup arrangements happen on WhatsApp. |
| **OOS-004** | **Real-Time In-App Chat / Support Widget** | Replaced by direct WhatsApp handoff. |
| **OOS-005** | **Multi-Vendor / Marketplace Functionality** | Single-business storefront for Dapoer Malika Banyuwangi. |

---

## 11. Assumptions, Constraints & External Integrations

### 11.1 External System Integrations (`EXT-*`)

| ID | External System | Integration Mechanism | Notes |
|---|---|---|---|
| **EXT-001** | **WhatsApp (`wa.me` Deep Link)** | Client-side redirect / link to `https://wa.me/{phone}?text={encoded_text}`. | No WhatsApp Business Cloud API required for MVP; relies on user having WhatsApp app or WhatsApp Web. |

### 11.2 Constraints (`CON-*`)

| ID | Constraint |
|---|---|
| **CON-001** | No payment gateway integration may be implemented (`BR-001`). |
| **CON-002** | WhatsApp template engine must never use `eval()` or execute arbitrary PHP/Blade expressions (`FR-009`, `SEC-008`). |
| **CON-003** | Financial values in WhatsApp messages must be computed strictly server-side (`FR-005`, `BR-003`). |
| **CON-004** | Target stack is the existing Laravel 13 + PHP 8.5 + Vite 8 + Tailwind CSS 4 repository. |

### 11.3 Assumptions (`ASM-*`)

| ID | Assumption | Risk if False |
|---|---|---|
| **ASM-001** | Customers have access to WhatsApp (mobile app or WhatsApp Web) to complete orders. | Customers without WhatsApp cannot place orders online. |
| **ASM-002** | All product prices are in `IDR` without multi-currency requirements (`BR-004`). | Would require currency configuration and formatting updates. |
| **ASM-003** | An initial administrator account and default active WhatsApp templates for all 4 contexts will be seeded/provisioned during deployment (`FR-007`). | Admin cannot log in or WhatsApp CTAs fail until initial data is provisioned. |
| **ASM-004** | Production hosting will support PHP 8.3+ (e.g., 8.5), MySQL/MariaDB or SQLite, and persistent file storage for uploaded images. | Deployment architecture must be adjusted if using serverless/ephemeral storage. |

---

## 12. Open Questions (Prioritized for Business Owner Confirmation)

> **Action Required:** These questions represent unresolved business policies or infrastructure parameters. System architecture and implementation must not silently invent answers to `P0`/`P1` items.

| ID | Priority | Question | Why It Matters |
|---|---|---|---|
| **OQ-001** | **P0 (Blocker)** | What is the official business WhatsApp number (in international format, e.g., `628xxx`)? | Required for `FR-018` and all `wa.me` links to function. |
| **OQ-002** | **P0 (Blocker)** | Can a product have **multiple images** (gallery) or only a **single primary image**? | Determines database schema and UI/admin upload design (`FR-003`, `FR-015`). |
| **OQ-003** | **P0 (Blocker)** | Does product availability require **numeric stock quantity** or only a **binary status** (`available` / `unavailable`)? If numeric stock is used, who updates stock after external WhatsApp payment confirmation, and should unavailable products block ordering? | Determines inventory model, `FR-004`/`FR-005` validation, and operational workflow. |
| **OQ-004** | **P0 (Blocker)** | Are **product categories** required in the MVP catalog (e.g., Kue Basah, Nasi Kotak, Minuman)? | Determines whether categories CRUD and catalog filtering are in MVP (`FR-002`, Section 9). |
| **OQ-009** | **P0 (Blocker)** | For the `order` context, do customers order **one product at a time** (with quantity) from the product detail page, or must the MVP support **multi-product ordering / cart**? | Determines `FR-005` ordering flow, cart state, and `order_items` template variable (`FR-008`). |
| **OQ-005** | **P1 (High)** | Can administrators manage **multiple WhatsApp numbers** (e.g., per branch/admin CS), or is there only one global number? | Determines whether `FR-018` is a single setting or a multi-record entity. |
| **OQ-006** | **P1 (High)** | Who can access the admin panel—only one shared admin/owner role, or separate **Administrator** vs **Business Owner** roles with different permissions? | Determines RBAC/authorization policy design (`ROLE-003`, `ROLE-004`, `SEC-002`). |
| **OQ-007** | **P1 (High)** | Does the business require **order/inquiry click logs** stored in the admin panel (e.g., recording initiated WhatsApp orders), or is WhatsApp itself the sole record? | Determines whether `FR-005` is stateless or persists inquiry/order logs. |
| **OQ-008** | **P1 (High)** | What is the expected **production deployment environment** (shared hosting/cPanel, VPS with Nginx/MySQL, PaaS)? | Determines DB choice, cache/queue drivers, storage, backups (`REL-003`), and `NFR-003` feasibility. |
| **OQ-013** | **P1 (High)** | What are the approved **image upload limits** (maximum file size in MB and maximum pixel dimensions) and target thumbnail dimensions? | Finalizes testable bounds in `SEC-005` and `NFR-002`. |
| **OQ-014** | **P1 (High)** | Should deleting a product in admin be a **permanent hard-delete** (removing image files immediately) or a **soft-delete/archive** (retaining images until purge)? | Finalizes `FR-014` and `FR-015` image lifecycle rules. |
| **OQ-015** | **P1 (High)** | What is the required **admin password policy** (minimum length/complexity) and **password recovery mechanism** (email reset vs. CLI reset)? | Finalizes `FR-013` and `SEC-001`. |
| **OQ-010** | **P2 (Medium)** | Who provides the official product images, descriptions, and brand copy, and in what timeline? | Affects content readiness and launch schedule. |
| **OQ-011** | **P2 (Medium)** | What is the finalized list of **registered WhatsApp template variables** and the exact fallback text when optional variables (e.g., `customer_name`) are omitted? | Finalizes the Variable Registry specification (`FR-008`, `FR-010`). |
| **OQ-012** | **P2 (Medium)** | What are the project deadline, staging review process, and final acceptance conditions (including approval of NFR targets)? | Defines milestone schedule and sign-off criteria (`NFR-001`–`NFR-005`). |
| **OQ-016** | **P2 (Medium)** | What are the maximum allowed **order quantity per item** and **customer_name max character length**? | Finalizes numeric/string upper-bound validation in `FR-005`. |

---

## 13. Requirement Traceability Matrix (RTM)

| Objective | Functional / Security / NFR IDs | User Story | Constraints / Assumptions | Blocking Open Questions | Scope |
|---|---|---|---|---|---|
| **OBJ-001** (Public Storefront) | `FR-001`, `NFR-001`, `NFR-003`, `NFR-006`, `NFR-007`, `NFR-008`, `NFR-009`, `NFR-012` | `US-001` | `CON-004`, `ASM-004` | `OQ-008`, `OQ-010`, `OQ-012` | MVP |
| **OBJ-002** (Dynamic Catalog) | `FR-002`, `FR-003`, `FR-004`, `FR-019`, `NFR-002`, `NFR-004`, `NFR-005`, `NFR-010`, `NFR-011` | `US-001`, `US-002` | `ASM-002`, `ASM-004` | `OQ-002`, `OQ-003`, `OQ-004` *(Baseline proposed; owner confirmation pending)* | MVP |
| **OBJ-003** (WhatsApp Ordering) | `FR-005`, `FR-006`, `FR-010`, `FR-012`, `FR-018`, `FR-020`, `BR-001`, `BR-003`, `EXT-001`, `SEC-003`, `SEC-004`, `SEC-006` | `US-003`, `US-004`, `US-007` | `CON-001`, `CON-003`, `ASM-001` | `OQ-001`, `OQ-005`, `OQ-007`, `OQ-009` *(Baseline proposed)*, `OQ-011`, `OQ-016` | MVP |
| **OBJ-004** (Admin & Templates) | `FR-007`, `FR-008`, `FR-009`, `FR-011`, `FR-013`, `FR-014`, `FR-015`, `FR-016`*(Could Have)*, `FR-017`, `FR-018`, `BR-002`, `BR-006`, `SEC-001`–`SEC-008`, `REL-002` | `US-005`, `US-006`, `US-007` | `CON-002`, `ASM-003` | `OQ-002`, `OQ-005`, `OQ-006`, `OQ-013`, `OQ-014`, `OQ-015` | MVP |
| **OBJ-005** (SEO & Performance) | `FR-017`, `NFR-001`–`NFR-012`, `REL-001`, `REL-003`, `REL-004`, `MNT-001`–`MNT-004` | `US-001`, `US-002` | `CON-004`, `ASM-004` | `OQ-008`, `OQ-012` | MVP / Should Have |
