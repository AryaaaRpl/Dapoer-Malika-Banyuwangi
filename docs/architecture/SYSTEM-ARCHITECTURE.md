# High-Level System Architecture
## Project: Dapoer Malika Banyuwangi

**Document Version:** 1.1 (Phase 06.5 Engineering Baseline Revision — Pending P0/P1 Business Sign-Off)  
**Date:** 2026-12-07  
**Phase:** Phase 06.5 — Engineering Decision & Scope Revision  
**Requirements Baseline:** `docs/requirements/SRS.md` (v1.2), `docs/requirements/SRS-CHANGELOG.md`, `docs/requirements/BUSINESS-DECISION-REGISTER.md` (v1.2)

> **Epistemic & Governance Note:**  
> This architecture explicitly distinguishes:
> - **Confirmed Requirements** (mandated by `SRS.md` v1.1),
> - **Proposed Technical Decisions** (recommended by architecture, tracked in `docs/architecture/adr/`),
> - **Unresolved Business Decisions** (`OQ-001`–`OQ-016` — **never silently finalized here**), and
> - **Architectural Assumptions** (`ASM-001`–`ASM-004`).
>
> No database schema, ERD, or migration is finalized in this phase.

---

## 1. Architecture Goals

1. **Maintainability (`MNT-001`–`MNT-004`):** Clear module boundaries inside a Laravel 13 monolith without over-engineered repository layers or unnecessary microservices.
2. **Security (`SEC-001`–`SEC-008`):** Deny-by-default admin authorization, CSRF protection, strict file upload validation, server-side financial authority (`BR-003`), and SSTI-proof WhatsApp template rendering (`FR-009`).
3. **SEO (`NFR-006`–`NFR-012`):** Crawl-ready Blade SSR HTML, canonical URLs, dynamic `/sitemap.xml`, `/robots.txt`, and JSON-LD `Product` / `LocalBusiness` structured data.
4. **Web Performance (`NFR-001`–`NFR-005`):** Minimal client JS, optimized WebP images, N+1 query prevention, server-side pagination, and targeted application caching.
5. **Data Integrity (`REL-002`, `FR-007`):** Transactional atomicity for multi-step mutations and strict enforcement of **exactly one active WhatsApp template per context**.
6. **Operational Simplicity:** Single deployable Laravel application compatible with standard PHP + MySQL hosting (`OQ-008`).
7. **Testability (`MNT-003`):** Deterministic domain services (WhatsApp rendering, price calculation, image validation) easily testable with PHPUnit + `Storage::fake()`.
8. **Future Extensibility:** Clean abstraction seams (Laravel Storage, Cache, Context Registry) allowing future growth (e.g., categories, multi-item cart, Redis) without premature complexity.

---

## 2. Proposed Technology Baseline Evaluation

| Technology | Role in System | Status | Trade-offs & Constraints |
|---|---|---|---|
| **Laravel 13 Monolith** (`CON-004`) | Core web framework, routing, auth, validation, ORM, caching, storage. | **Confirmed Stack** (`CON-004`) | Single deployment unit; avoids distributed complexity (`ADR-001`). |
| **PHP 8.3+ (8.5.13 verified)** | Server runtime. | **Confirmed Stack** | Modern type safety & performance; verify third-party package compatibility with PHP 8.5. |
| **Blade SSR** (`ADR-002`) | Server-rendered HTML for Public Storefront and Admin Panel. | **Proposed** | Optimal SEO & fast first-byte HTML; avoids SPA hydration overhead. |
| **Tailwind CSS 4** | Utility-first styling via Vite 8. | **Confirmed in Repo** | Small purged CSS bundle; fast styling iteration. |
| **Alpine.js (Minimal)** | Progressive enhancement (mobile nav, quantity stepper, previews). | **Proposed** | Zero build complexity; avoid turning UI into a client-side state app. |
| **MySQL 8.0+ / MariaDB** (`ADR-003`) | Production relational database candidate. | **Proposed** (Pending `OQ-008`) | Supports row-level locking (`FOR UPDATE`) for atomic template replacement; broad hosting support. |
| **SQLite** (`ADR-003`) | Isolated automated test DB (and optional local dev). | **Proposed** | Very fast PHPUnit runs; requires MySQL compatibility verification before release. |
| **Laravel Storage (`Storage`)** (`ADR-004`) | Product image persistence abstraction (`public` disk / S3-ready). | **Proposed** | Easy testing (`Storage::fake()`), swappable disk; requires persistent storage (`ASM-004`). |
| **Laravel Cache** (`ADR-005`) | Read caching for catalog, landing page, active templates, sitemap. | **Proposed** | Uses `file`/`database` initially; zero extra infra. |
| **Redis** (`ADR-005`) | In-memory cache/session/queue store. | **Deferred** (Only if justified) | Not installed in Phase 01 environment; add only if hosting & traffic justify it (`OQ-008`). |
| **WhatsApp Click to Chat (`wa.me`)** (`ADR-006`) | External customer order/inquiry handoff. | **Confirmed** (`EXT-001`) | No API fees or Meta approval; cannot verify off-site message send or payment completion. |
| **No Payment Gateway** (`BR-001`) | Payment handled manually via WhatsApp. | **Confirmed** (`OOS-001`) | Eliminates PCI/gateway complexity; requires clear manual inventory/order workflow (`OQ-003`). |

---

## 3. System Context & Boundaries

### 3.1 System Context Diagram
*(Standalone source: [01-system-context.md](file:///c:/Users/Aryaaa/Documents/Dapoer-Malika-Banyuwangi/docs/architecture/diagrams/01-system-context.md))*

```mermaid
flowchart TD
    Visitor["Public Visitor / Customer (Unauthenticated Browser)"]
    Admin["Administrator / Business Owner (Authenticated Browser)"]
    Crawler["Search Engine Crawlers (Googlebot, etc.)"]

    subgraph TrustBoundary["Trust Boundary: Dapoer Malika Web Platform"]
        App["Dapoer Malika Laravel 13 Monolith (SSR + Admin + WhatsApp Engine)"]
        DB[("Database (MySQL Candidate / SQLite Test)")]
        Storage[("File Storage (Laravel Storage / Public Disk)")]
    end

    WhatsApp["WhatsApp Client / wa.me Deep Link (External Channel)"]

    Visitor -->|"HTTPS: Browse Landing, Catalog, Product Detail"| App
    Visitor -->|"HTTPS POST: Submit Order / Inquiry Action"| App
    App -->|"302 / Link: https://wa.me/{phone}?text=..."| Visitor
    Visitor -->|"Opens Prefilled Chat & Completes Payment Externally"| WhatsApp
    WhatsApp <-->|"Manual Order Confirmation & Payment"| Admin

    Admin -->|"HTTPS (Authenticated + CSRF): Manage Products, Images, Templates, WA Number"| App
    Crawler -->|"HTTPS GET: HTML Pages, /sitemap.xml, /robots.txt"| App

    App <-->|"SQL Queries & Transactions"| DB
    App <-->|"Read / Write / Delete Product Images"| Storage
```

### 3.2 Container & Component Diagram
*(Standalone source: [02-container-component.md](file:///c:/Users/Aryaaa/Documents/Dapoer-Malika-Banyuwangi/docs/architecture/diagrams/02-container-component.md))*

```mermaid
flowchart TB
    Browser["User Browser (Public / Admin)"]

    subgraph LaravelApp["Laravel 13 Monolith (PHP 8.3+)"]
        MW["HTTP Middleware Layer (CSRF, Auth, Throttle, Security Headers)"]

        subgraph PublicStorefront["Public Storefront Module"]
            PubCtrl["Public Controllers (Home, Catalog, Product, Sitemap)"]
            SeoSvc["SEO Metadata & JSON-LD Builder"]
            BladePub["Blade SSR Views (Tailwind CSS 4 + Minimal Alpine.js)"]
        end

        subgraph AdminApp["Admin Application Module (/admin)"]
            AuthCtrl["Admin Auth Controller"]
            AdminCtrl["Admin Controllers (Product, Template, WhatsApp Settings)"]
            Policies["Authorization Policies & Form Requests"]
            BladeAdm["Admin Blade Views"]
        end

        subgraph WaEngine["WhatsApp Template Engine"]
            WaSvc["WhatsApp Link Generator Service"]
            Registry["Context & Variable Registry"]
            Validator["Placeholder Allowlist Validator"]
            Renderer["Safe Plain-Text Renderer + RFC 3986 Encoder"]
        end

        subgraph SharedInfra["Shared Infrastructure"]
            Models["Eloquent Models (DB Access & Transactions)"]
            ImgSvc["Image Processing & Storage Service"]
            CacheLayer["Laravel Cache (Explicit Key Invalidation)"]
            LogLayer["Structured Logger & Exception Handler"]
        end
    end

    DB[("Database")]
    FS[("Laravel Storage (Public Disk)")]

    Browser --> MW
    MW --> PubCtrl
    MW --> AuthCtrl
    MW --> AdminCtrl

    PubCtrl --> SeoSvc
    PubCtrl --> BladePub
    PubCtrl --> CacheLayer
    PubCtrl --> WaSvc

    AdminCtrl --> Policies
    AdminCtrl --> BladeAdm
    AdminCtrl --> ImgSvc
    AdminCtrl --> Validator
    AdminCtrl --> Models

    WaSvc --> Registry
    WaSvc --> Renderer
    WaSvc --> Models
    WaSvc --> CacheLayer

    ImgSvc --> FS
    Models --> DB
    AdminCtrl --> CacheLayer
    LaravelApp --> LogLayer
```

### 3.3 Trust & Integration Boundaries
1. **Public Untrusted Boundary (Browser -> Laravel):** All inputs (`quantity`, `customer_name`, `page`, `slug`, login forms) are untrusted. Prices/totals sent by clients are ignored (`BR-003`).
2. **Admin Authenticated Boundary (`/admin/*`):** Protected by session auth, role/policy checks (`SEC-002`), CSRF (`SEC-003`), and login throttling (`SEC-006`). Admin template bodies are still treated as untrusted for code execution (`FR-009`).
3. **External Handoff Boundary (Laravel -> `wa.me`):** One-way Click to Chat URL handoff (`EXT-001`). No WhatsApp Business API callbacks or payment webhooks exist (`BR-001`).
4. **Crawler Boundary:** Read-only access to public HTML, `/sitemap.xml`, and `/robots.txt`; `/admin` is disallowed and `noindex`.

---

## 4. Application Component Architecture & Laravel Layer Mapping

To preserve operational simplicity (`MNT-001`), **no unnecessary repository pattern or generic CRUD service wrappers** are introduced. Eloquent Models are used directly for standard queries, while focused Service/Action classes encapsulate non-trivial domain logic.

### 4.1 Layer Responsibilities

| Laravel Layer | Responsibility | Examples |
|---|---|---|
| **Middleware** | Cross-cutting HTTP concerns: CSRF, `auth`, `throttle`, security headers, `noindex` header on `/admin`. | `Authenticate`, `ThrottleRequests`, `AdminSecurityHeaders` |
| **Form Requests** | Input validation, type coercion, sanitization (`customer_name` control-char stripping), upload rules (`SEC-005`). | `StoreProductRequest`, `InitiateWhatsAppRequest`, `StoreTemplateRequest` |
| **Controllers** | Thin HTTP orchestration: invoke Form Requests, call domain Services/Models, invalidate cache, return Blade views or redirects. | `CatalogController`, `ProductController`, `WhatsAppInitiationController`, `Admin\ProductController` |
| **Policies** | Authorization rules separating roles if required (`OQ-006`). | `ProductPolicy`, `WhatsAppTemplatePolicy`, `WhatsAppSettingPolicy` |
| **Services / Actions** | Non-trivial, reusable, unit-testable domain logic. | `WhatsAppLinkGenerator`, `TemplateValidator`, `TemplateRenderer`, `TemplateLifecycleService`, `ProductImageService`, `SeoMetadataBuilder` |
| **Eloquent Models** | Schema mapping, relationships, query scopes (e.g., `scopePublished`), accessors/casts, transactional operations. | `Product`, `WhatsAppTemplate`, `Setting`, `User` |
| **Framework Infra** | `DB::transaction`, `Storage`, `Cache`, `Log`, Exception Handler (`REL-001`–`REL-004`). | Native Laravel facades/services |

### 4.2 Module Boundaries
- **Public Storefront (`FR-001`–`FR-004`, `FR-019`, `NFR-006`–`NFR-012`):** Owns landing page, paginated catalog with active food-type category filtering (`FR-019`), product detail view with ordered gallery (`FR-015`), boolean availability (`FR-004`), and SEO metadata/JSON-LD generation. All public reads (catalog listing, product detail, category filtering, public search) enforce the canonical public visibility predicate: `is_published = true`, `is_available = true`, `archived_at IS NULL`, `deleted_at IS NULL`, and `categories.is_active = true`. Reads from Cache/DB; never mutates catalog data.
- **Session-Based Shopping Cart & WhatsApp Checkout Orchestration (`FR-020`, `FR-005`, `ADR-009`):** Stores only `product_id` and positive integer `quantity` (duplicate additions merge quantities, bounded per pending `OQ-016`) in the Laravel HTTP session (no DB cart/order tables in MVP). Removing the last item produces an empty cart where checkout is unavailable. On every cart render and WhatsApp checkout (`POST`), the server re-reads authoritative product and category state from the DB against the canonical public visibility predicate (`is_published = true`, `is_available = true`, `archived_at IS NULL`, `deleted_at IS NULL`, `categories.is_active = true`), surfaces any updated DB prices before WhatsApp handoff, marks/blocks ineligible items, and computes line subtotals and `order_total` server-side (`BR-003`). Generating/opening a `wa.me` URL does **not** automatically clear the cart (preserved until explicitly cleared/removed) and is not proof of order confirmation or payment (`BR-001`). Session expiration resets cleanly to an empty cart.
- **Admin Application & Authorization Boundary (`FR-013`–`FR-018`, `SEC-002`):** Separates authentication (`web` session guard) from authorization. Preserves the `/admin` HTTP `403` fail-closed boundary (`EnsureAdminAuthorized`) until `OQ-006` is approved—never granting dashboard access to general authenticated users and never inventing roles, user flags, or default admin accounts. Designed as an admin-only boundary extensible to RBAC Policies (`ProductPolicy`, `CategoryPolicy`, `WhatsAppTemplatePolicy`, `WhatsAppSettingPolicy`) once `OQ-006` is resolved. Owns Category management (`Activate category`, `Deactivate category`, `Delete category` only if unreferenced per `FR-019`), Product CRUD & 4-state Lifecycle (`Draft`, `Published`, `Archived`, `Soft Deleted` with `Unarchive`/`Restore` transitions to `Draft` per `FR-014`), Gallery Image Management (`FR-015`), Official WhatsApp Number Config (`FR-018`), and Template Lifecycle (`FR-007`). Admin views may inspect unpublished, unavailable, archived, and soft-deleted products according to authorization boundaries.
- **WhatsApp Template Engine (`FR-005`–`FR-012`):** Owns context definitions, variable registry, placeholder validation, active-template resolution, server-side financial calculation, plain-text rendering, and RFC 3986 URL construction. Preserves existing Phase 04.3 schema (`whatsapp_template_contexts`, `whatsapp_templates`).

---

## 5. Important Business Flows

*(All 7 sequence diagrams are maintained in [03-business-flows.md](file:///c:/Users/Aryaaa/Documents/Dapoer-Malika-Banyuwangi/docs/architecture/diagrams/03-business-flows.md); key flows are summarized below.)*

### 5.1 Public Catalog Browsing (`FR-002`, `NFR-004`, `NFR-005`)
```mermaid
sequenceDiagram
    actor V as Public Visitor
    participant C as CatalogController
    participant Cache as Laravel Cache
    participant DB as Database
    participant View as Blade SSR View

    V->>C: GET /products?page=1
    C->>C: Validate page param
    C->>Cache: Check cached catalog page
    alt Cache Hit
        Cache-->>C: Paginated product models
    else Cache Miss
        C->>DB: Query published products (eager load images, paginate)
        DB-->>C: Paginated result
        C->>Cache: Store under explicit catalog key
    end
    C->>View: Render HTML with canonical & SEO metadata
    View-->>V: 200 OK (HTML)
```

### 5.2 Product Detail Access (`FR-003`, `FR-004`, `NFR-010`)
```mermaid
sequenceDiagram
    actor V as Public Visitor
    participant C as ProductController
    participant DB as Database
    participant SEO as SEO & JSON-LD Builder
    participant View as Blade SSR View

    V->>C: GET /products/{slug}
    C->>DB: Find published product by slug
    alt Not Found or Unpublished
        DB-->>C: null
        C-->>V: 404 Not Found (Friendly Error Page)
    else Found
        DB-->>C: Product entity
        C->>SEO: Build meta tags, canonical URL, JSON-LD Product schema
        C->>View: Render detail page (order CTA if available, else availability_inquiry)
        View-->>V: 200 OK (HTML)
    end
```

### 5.3 WhatsApp Cart Checkout & Inquiry Initiation (`FR-005`, `FR-012`, `FR-020`, `BR-003`, `SEC-003`, `ADR-009`)
```mermaid
sequenceDiagram
    actor Cust as Customer
    participant MW as CSRF + RateLimit Middleware
    participant Ctrl as WhatsAppCheckoutController
    participant Sess as Laravel HTTP Session
    participant Orch as CartCheckoutService (Proposed)
    participant DB as Database
    participant WA as TemplateLifecycleService / Renderer
    participant Ext as WhatsApp (wa.me)

    Cust->>MW: POST /whatsapp/checkout (customer_name, _token)
    MW->>Ctrl: Forward valid CSRF & within rate limit
    Ctrl->>Sess: Read server-side cart lines (product_id, quantity)
    Ctrl->>Orch: Validate non-empty cart, sanitize customer_name (strip \r\n)
    Orch->>DB: Batch-load products + categories via canonical public visibility predicate
    alt Any Cart Line Ineligible or Empty
        Orch-->>Cust: 422 / Redirect back with updated cart & price/availability notice
    else All Lines Valid
        Orch->>Orch: Compute subtotals & order_total with overflow guard (ignore client prices)
        Orch->>WA: Render active 'order' template with DB-backed trustedSources
        WA-->>Ctrl: https://wa.me/{phone}?text={encoded}
        Ctrl-->>Cust: 302 Redirect / Open WhatsApp URL (cart preserved in session)
        Cust->>Ext: Send prefilled message & arrange payment externally
    end
```

### 5.4 Product Inquiry (`FR-005`, `FR-006`)
- `POST /whatsapp/initiate` with `context=product_inquiry` or `availability_inquiry` and `product_id` -> validates context & `customer_name`, fetches authoritative `product_name`/`product_price` via `WhatsAppLinkGenerator`, renders plain text, and redirects to `wa.me`.

### 5.5 Admin Product Creation & Multi-Image Gallery Upload (`FR-014`, `FR-015`, `SEC-005`, `REL-002`, `ADR-008`)
```mermaid
sequenceDiagram
    actor Adm as Authorized Admin (Post OQ-006)
    participant MW as Auth + EnsureAdminAuthorized + CSRF
    participant Ctrl as AdminProductController
    participant Img as ProductImageService
    participant FS as Laravel Storage
    participant DB as Database
    participant Cache as Laravel Cache

    Adm->>MW: POST /admin/products (category_id, fields, gallery images[])
    MW->>Ctrl: Authorized admin (currently HTTP 403 until OQ-006 resolved)
    Ctrl->>Ctrl: Validate FormRequest (category_id, price >= 0, active_slug, MIME, binary image, size/dims)
    alt Validation Fails
        Ctrl-->>Adm: 422 Validation Errors
    else Valid
        Ctrl->>Img: Process & optimize images (WebP, randomized filenames)
        Img->>FS: Store in non-executable public disk
        Ctrl->>DB: Begin Transaction -> Insert Product & product_images (sort_order, <=1 primary) -> Commit
        alt DB Failure
            DB-->>Ctrl: Exception
            Ctrl->>FS: Compensating delete of uploaded images
            Ctrl-->>Adm: 500 Friendly Error + Log
        else Success
            Ctrl->>Cache: Invalidate catalog/landing/sitemap keys
            Ctrl-->>Adm: Redirect with success flash
        end
    end
```

### 5.6 WhatsApp Template Activation & Replacement (`FR-007`, `BR-002`, `REL-002`)
```mermaid
sequenceDiagram
    actor Adm as Administrator
    participant Ctrl as AdminTemplateController
    participant Svc as TemplateLifecycleService
    participant DB as Database
    participant Cache as Laravel Cache

    Adm->>Ctrl: POST /admin/whatsapp-templates/{templateB}/activate
    Ctrl->>Svc: activate(templateB)
    Svc->>DB: Begin Transaction
    Svc->>DB: Lock rows for templateB.context (SELECT ... FOR UPDATE)
    Svc->>DB: Deactivate currently active templateA for context
    Svc->>DB: Activate templateB for context
    Svc->>DB: Commit Transaction
    Svc->>Cache: Invalidate active template cache for context
    Svc-->>Ctrl: Success
    Ctrl-->>Adm: Redirect (exactly 1 active template preserved)
```

### 5.7 Admin Authentication & Authorization (`FR-013`, `SEC-001`, `SEC-002`, `SEC-006`)
- Unauthenticated `/admin/*` -> `302` to `/admin/login`.
- `POST /admin/login` -> `throttle` middleware (`429` on excess) -> credential check (`Hash::check`) -> generic error on failure + structured log -> `session()->regenerate()` on success.

---

## 6. WhatsApp Template Architecture

Designed around the **4 confirmed contexts** (`order`, `product_inquiry`, `availability_inquiry`, `general_contact`) and the invariant that **exactly one active template exists per context at all times** (`FR-007`, `BR-002`, `ADR-007`).

1. **Template Resolution:** `WhatsAppLinkGenerator` resolves the active template for the requested context from Cache (falling back to DB) and the configured business WhatsApp number (`FR-018`).
2. **Variable Registry Ownership:** A server-side PHP registry class/enum (`WhatsAppVariableRegistry`) defines allowed `{placeholder}` keys per context (e.g., `business_name`, `customer_name`, `product_name`, `product_price`, `quantity`, `order_items`, `order_total` — finalized per `OQ-011`). Admin UI renders this list as read-only chips/help text.
3. **Placeholder Validation (`FR-009`):** On save or preview, `TemplateValidator` extracts all `{...}` tokens and rejects any token not in the context's registry, as well as expression-like syntax (`{{ }}`, `{!! !!}`, `<?php`). `eval()` and Blade compilation are strictly prohibited (`CON-002`, `SEC-008`).
4. **Plain-Text Rendering & Customer Input Safety (`FR-005`, `FR-010`):**
   - `customer_name` is trimmed, length-bounded (`OQ-016`), and stripped of `\r`, `\n`, and control characters before substitution.
   - Missing optional variables use deterministic fallback (`OQ-011`) and extra blank lines are collapsed.
   - Substitution uses literal `strtr()` on validated `{key}` tokens.
5. **Server-Derived Financial Values (`BR-003`):** `product_price` and `order_total` are computed exclusively from database product records and validated `quantity` on the server.
6. **URL Encoding (`FR-012`):** Line endings are normalized to `\n`, then encoded via `rawurlencode()` (RFC 3986) into `https://wa.me/{e164_digits}?text={encoded}`.
7. **Atomic Replacement & Concurrency (`FR-007`, `REL-002`):**
   - Initial deployment seeds 1 active template per context (`ASM-003`).
   - Direct deactivation or deletion of an active template is blocked in `TemplateLifecycleService` and UI.
   - Activation runs inside `DB::transaction()` using pessimistic row locking (`lockForUpdate()`) on the context's templates so concurrent admin requests cannot produce `0` or `> 1` active templates.
8. **Invalid Configuration Failure Behavior:** If an active template or business WA number is missing due to environmental misconfiguration, the system logs a `critical`/`error` event (`REL-004`) and returns a friendly Indonesian message to the customer without exposing stack traces.

### 6.1 Multi-Product Cart Contract & Backend Evolution (`AUD-P65-005`)

#### Implemented Backend Baseline (Verified at Code Level)
- `WhatsAppCustomerInput`: accepts only `?int $productId`, `?int $quantity`, `?string $customerName` (single-product DTO).
- `WhatsAppProductProviderInterface` / `NullWhatsAppProductProvider`: exposes `findPublishedById(int $productId): ?WhatsAppProductSnapshot` (`id`, `name`, `priceIdr`, `isAvailable`, `isPublished`).
- `WhatsAppLinkGenerator`: resolves single-product runtime values, enforces `intdiv(PHP_INT_MAX, $product->priceIdr)` overflow protection, and supplies `$trustedSources` (`database_product`, `server_computed`) to `TemplateLifecycleService::renderActive()`.
- `WhatsAppVariableRegistry` & `TemplateRenderer`: already register `order_items` (`formatted_list`, `server_computed`) and `order_total` (`formatted_currency`, `server_computed`), rendering `{{variable_name}}` tokens via single-pass `strtr()` without `eval()` or Blade compilation.

#### Proposed Multi-Product Contract (Not Yet Implemented)
- **Browser Input Boundary:** Controllers accept only `product_id`, positive integer `quantity` (`>= 1`, bounded per `OQ-016`), and optional `customer_name` (plus HTTP session cart state). Browser requests must **never** supply unit prices, subtotals, grand totals, discounts, `trustedSources` flags, or the official WhatsApp number.
- **Dedicated Cart Orchestration Service (Non-Breaking Evolution):** Preserve `WhatsAppCustomerInput` and `WhatsAppLinkGenerator::generate()` for single-product contexts (`product_inquiry`, `availability_inquiry`, `general_contact`). Introduce a dedicated cart checkout service (e.g., `CartWhatsAppCheckoutService`) paired with a batch provider method (e.g., `findPubliclyVisibleByIds(array $productIds)`) that:
  1. Reads cart lines (`product_id`, `quantity`) from the Laravel HTTP session.
  2. Validates product IDs and quantities (`>= 1`, bounded per `OQ-016`).
  3. Batch-loads products + categories from the database, enforcing the canonical public visibility predicate (`is_published = true`, `is_available = true`, `archived_at IS NULL`, `deleted_at IS NULL`, `categories.is_active = true`).
  4. Rejects checkout if the cart is empty or any line is missing/ineligible.
  5. Derives current unit prices from DB snapshots, calculates line subtotals and grand total with `intdiv` integer overflow protection, and formats `order_items` + `order_total` server-side.
  6. Attests `$trustedSources` (`order_items => 'server_computed'`, `order_total => 'server_computed'`) **exclusively** from DB-backed snapshots (`trustedSources` remains caller attestation, never automatic provenance—preserving the Phase 05.3 security boundary).
  7. Renders the active `order` template via `TemplateLifecycleService` / `TemplateRenderer` and generates `https://wa.me/{phone}?text={encoded}` using the configured business number.

---

## 7. Security Architecture

| Area | Control & Boundary | Threats Mitigated |
|---|---|---|
| **Authentication (`SEC-001`, `FR-013`)** | Laravel session auth (`bcrypt`/`argon2id`), `session()->regenerate()` on login, session invalidation on logout. | Credential theft, session fixation. |
| **Authorization (`SEC-002`)** | `auth` middleware on all `/admin/*` routes + Laravel Policies (`ProductPolicy`, `WhatsAppTemplatePolicy`, `WhatsAppSettingPolicy`) pending `OQ-006`. | Privilege escalation, IDOR on admin endpoints. |
| **CSRF (`SEC-003`)** | Laravel `VerifyCsrfToken` on all `POST`/`PUT`/`PATCH`/`DELETE` routes (admin forms + public `POST /whatsapp/initiate`). | Cross-Site Request Forgery. |
| **XSS & SSTI (`SEC-004`, `SEC-008`)** | Blade `{{ }}` auto-escaping; zero `{!! !!}` on user input; literal `strtr()` template engine (`FR-009`). | Stored/Reflected XSS, SSTI/RCE. |
| **Input Validation (`FR-005`)** | Dedicated Form Requests; control-char/newline stripping on `customer_name`; server-side price lookup (`BR-003`). | Price tampering, WhatsApp message line spoofing. |
| **File Upload Security (`SEC-005`, `FR-015`)** | Allowlist (`jpg`, `jpeg`, `png`, `webp` — no `svg`), binary image verification (`getimagesize`/GD), size & pixel bounds (`OQ-013`), randomized filenames in non-executable storage. | Arbitrary file upload / PHP web shell, decompression bombs. |
| **Rate Limiting (`SEC-006`)** | `throttle` middleware on `/admin/login` and `/whatsapp/initiate`. | Brute-force login, automated WhatsApp link spam. |
| **Secrets & Sessions (`SEC-007`)** | `.env` only (never committed/exposed), `HttpOnly`, `SameSite=Lax`, `Secure` cookies over HTTPS. | Secret leakage, session hijacking. |
| **Error Handling & Logging (`REL-001`, `REL-004`)** | `APP_DEBUG=false` in production; friendly `404`/`500` views; structured logs excluding passwords/secrets. | Information disclosure. |

---

## 8. SEO & Performance Architecture

### 8.1 SEO Architecture (`NFR-006`–`NFR-012`)
- **SSR HTML (`ADR-002`):** All public pages render complete semantic HTML on the server.
- **Metadata & Open Graph (`FR-017`, `NFR-006`):** `SeoMetadataBuilder` computes per-page `<title>`, `<meta name="description">`, and `og:*` tags with automatic fallbacks from product name/description/image.
- **Canonical URLs (`NFR-007`):** Explicit `<link rel="canonical">` on `/`, catalog (handling `?page=` cleanly), and `/products/{slug}`.
- **Sitemap & Robots (`NFR-008`, `NFR-009`):** Dynamic cached `/sitemap.xml` (published products with `lastmod` + static public routes) invalidated on product publish/update/delete; static or route-served `/robots.txt` disallowing `/admin`.
- **Structured Data (`NFR-010`):** JSON-LD `LocalBusiness` on `/` and `Product` (`name`, `image`, `description`, `offers.price`, `priceCurrency: "IDR"`, `availability`) on `/products/{slug}`.
- **Indexability (`NFR-012`):** `noindex, nofollow` meta/header on `/admin/*` and error pages.

### 8.2 Performance Architecture (`NFR-001`–`NFR-005`)
- **Image Pipeline (`NFR-002`):** `ProductImageService` resizes/converts uploads to WebP (exact dimensions/size limits pending `OQ-013`), outputs `width`/`height` attributes to prevent CLS, and uses `loading="lazy"` below the fold.
- **Query Discipline (`NFR-003`, `NFR-005`):** Eager loading (`with(...)`) to prevent N+1 queries; server-side pagination (`12–24` items/page) on catalog and admin lists.
- **Caching Boundaries (`NFR-004`, `ADR-005`):** Explicit cache keys for landing featured products, catalog pages, active WhatsApp templates, and `sitemap.xml`, invalidated deterministically on admin writes.
- **CWV Measurement & Hosting Dependency:** Recommended targets (`LCP <= 2.5s`, `INP <= 200ms`, `CLS <= 0.1`, `TTFB < 300ms`) will be verified via Lighthouse Mobile (simulated 4G) and depend on final production hosting (`OQ-008`).

---

## 9. Unresolved Decisions & Architecture Impact

*(All `OQ-*` items remain `PENDING BUSINESS CONFIRMATION` or `PENDING TECHNICAL DECISION`; Phase 06.5 established the Developer Engineering Baseline below for technical alignment.)*

| Question ID | Status | Affected Component | Phase 06.5 Engineering Baseline | What Can Be Designed / Implemented Now | What Must Wait for Business Confirmation |
|---|---|---|---|---|---|
| **OQ-001** | **P0 Open** | `FR-018`, `WhatsAppLinkGenerator` | Official WA number config | E.164 normalization, validation, settings abstraction. | Actual official phone number value. |
| **OQ-002** | **P0 Open** | `FR-003`, `FR-015`, `ProductImageService` | Multi-image `product_images` gallery (`ADR-008`) | `product_images` schema (`primary_product_id` unique, `sort_order`), `ADR-004` storage pipeline. | Owner sign-off on gallery UI scope. |
| **OQ-003** | **P0 Open** | `FR-004`, `FR-005`, `BR-005` | Boolean `is_available` only (`ADR-011`) | Canonical public visibility predicate & availability gating. | Owner confirmation of boolean vs. numeric stock. |
| **OQ-004** | **P0 Open** | `FR-002`, `FR-019`, `Admin`, `Sitemap` | Food-type `categories` (`is_active`, `ON DELETE RESTRICT`) | `categories` schema, `products.category_id` FK, catalog filter & canonicals. | Owner confirmation of categories in MVP. |
| **OQ-009** | **P0 Open** | `FR-005`, `FR-020`, `CartCheckout` | Session-based multi-product cart (`ADR-009`) | Session cart + dedicated `CartWhatsAppCheckoutService` contract (`§6.1`). | Owner confirmation of multi-product cart UX. |
| **OQ-005** | **P1 Open** | `FR-018`, `Admin Settings` | Single global WA number baseline | Single-number interface contract (`WhatsAppNumberResolver`). | Multi-number CRUD & selection logic. |
| **OQ-006** | **P1 Open** | `SEC-002`, `EnsureAdminAuthorized`, `Users` | Admin-only extensible to RBAC | Auth implemented; `/admin` fail-closed (`403`) without invented `role` column. | Role scope & granular permission matrix. |
| **OQ-007** | **P1 Open** | `FR-005`, `Admin` | Stateless `wa.me` handoff (no `order_inquiries`) | Stateless checkout & inquiry flow. | Inquiry log persistence & admin log viewer. |
| **OQ-008** | **P1 Open** | `DB`, `Cache`, `Storage`, `NFR-003` | Hosting & infra selection (MySQL 8.0+ prod candidate; SQLite test DB) | Laravel abstractions (`DB`, `Cache`, `Storage`). | Hosting tier, `CACHE_STORE`, backups *(live MySQL 8.0+ generated-column, unique-constraint, and concurrency verification is a separate technical validation prerequisite)*. |
| **OQ-013** | **P1 Open** | `SEC-005`, `NFR-002`, `ProductImageService` | Technical Lead upload bounds | Validation pipeline hooks. | Numeric max MB & pixel dimensions. |
| **OQ-014** | **P1 Open** | `FR-014`, `FR-015` | Archive (`archived_at`) + `SoftDeletes` + `active_slug` (`ADR-010`) | 4-state lifecycle model & image retention rules. | Owner confirmation of archive/soft-delete policy. |
| **OQ-015** | **P1 Open** | `FR-013`, `SEC-001` | Laravel `Hash` + login throttling | Session auth + throttling implemented (`Phase 06.4.1`). | Password complexity & email/CLI recovery UX. |

---

## 10. Architecture Decision Records (ADRs)

| ADR ID | Decision | Status | Link |
|---|---|---|---|
| **ADR-001** | Laravel 13 Modular Monolith vs. Microservices | Proposed (`CON-004`) | [ADR-001](file:///c:/Users/Aryaaa/Documents/Dapoer-Malika-Banyuwangi/docs/architecture/adr/ADR-001-modular-monolith-vs-microservices.md) |
| **ADR-002** | Blade SSR + Minimal Alpine.js vs. SPA | Proposed | [ADR-002](file:///c:/Users/Aryaaa/Documents/Dapoer-Malika-Banyuwangi/docs/architecture/adr/ADR-002-blade-ssr-vs-spa.md) |
| **ADR-003** | MySQL Production Candidate vs. SQLite Testing | Proposed (`OQ-008`) | [ADR-003](file:///c:/Users/Aryaaa/Documents/Dapoer-Malika-Banyuwangi/docs/architecture/adr/ADR-003-mysql-production-vs-sqlite-testing.md) |
| **ADR-004** | Laravel Storage Abstraction for Images | Proposed (`OQ-002`, `OQ-008`) | [ADR-004](file:///c:/Users/Aryaaa/Documents/Dapoer-Malika-Banyuwangi/docs/architecture/adr/ADR-004-laravel-storage-abstraction.md) |
| **ADR-005** | Laravel Cache First, Redis Only If Justified | Proposed (`OQ-008`) | [ADR-005](file:///c:/Users/Aryaaa/Documents/Dapoer-Malika-Banyuwangi/docs/architecture/adr/ADR-005-cache-strategy-laravel-cache-vs-redis.md) |
| **ADR-006** | WhatsApp Click to Chat vs. Business Cloud API | Accepted (`EXT-001`, `BR-001`) | [ADR-006](file:///c:/Users/Aryaaa/Documents/Dapoer-Malika-Banyuwangi/docs/architecture/adr/ADR-006-whatsapp-click-to-chat-vs-business-api.md) |
| **ADR-007** | Safe Placeholder-Based Plain-Text Template Engine | Accepted (`FR-009`, `SEC-008`) | [ADR-007](file:///c:/Users/Aryaaa/Documents/Dapoer-Malika-Banyuwangi/docs/architecture/adr/ADR-007-safe-placeholder-template-engine.md) |
| **ADR-008** | Product Image Gallery Architecture | Proposed (`OQ-002` — Engineering Baseline) | [ADR-008](file:///c:/Users/Aryaaa/Documents/Dapoer-Malika-Banyuwangi/docs/architecture/adr/ADR-008-product-image-gallery-architecture.md) |
| **ADR-009** | Session-Based Shopping Cart for MVP | Proposed (`OQ-009` — Engineering Baseline) | [ADR-009](file:///c:/Users/Aryaaa/Documents/Dapoer-Malika-Banyuwangi/docs/architecture/adr/ADR-009-session-based-shopping-cart.md) |
| **ADR-010** | Product Lifecycle: Archive & Soft Delete | Proposed (`OQ-014` — Engineering Baseline) | [ADR-010](file:///c:/Users/Aryaaa/Documents/Dapoer-Malika-Banyuwangi/docs/architecture/adr/ADR-010-product-lifecycle-archive-and-soft-delete.md) |
| **ADR-011** | Boolean Product Availability Model | Proposed (`OQ-003` — Engineering Baseline) | [ADR-011](file:///c:/Users/Aryaaa/Documents/Dapoer-Malika-Banyuwangi/docs/architecture/adr/ADR-011-boolean-product-availability-model.md) |
