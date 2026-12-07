# Phase 06.4 — Dynamic Product Catalog: Technical Readiness Assessment
## Project: Dapoer Malika Banyuwangi

**Assessment Date:** 2026-12-07  
**Phase:** Phase 06.4 — Stage 1: Technical Readiness Assessment  
**Mode:** Strictly READ-ONLY Assessment (No code, migrations, models, or routes created)  
**Final Verdict:** **BLOCKED** *(Full Dynamic Product Catalog implementation is blocked by unresolved P0/P1 business decisions `OQ-002`, `OQ-003`, `OQ-004`, `OQ-009`, and `OQ-014`. Selected engineering prerequisites are ready to proceed independently.)*

---

## 1. Executive Summary

While the **public landing page foundation** (Phases 06.1–06.3.1) and the **WhatsApp template/link backend** (Phases 04.3–05.5) are implemented and verified, the **Dynamic Product Catalog** cannot be safely implemented end-to-end yet.

Specifically:
- **Database Schema Blockers:** `products`, `product_images`, and `categories` migrations were intentionally withheld in Phase 04.3 because `OQ-002` (image cardinality), `OQ-003` (inventory model), `OQ-004` (categories), `OQ-009` (single vs. cart ordering), and `OQ-014` (deletion/archival lifecycle) remain `PENDING BUSINESS CONFIRMATION`.
- **Provider Boundary:** `WhatsAppLinkGenerator` currently resolves `NullWhatsAppProductProvider` (`app/Services/WhatsApp/NullWhatsAppProductProvider.php`), intentionally rejecting product-scoped WhatsApp requests without dummy data.
- **Technical Debt to Address:** `AUD-P54-001` (`TemplateLifecycleService::delete()` TOCTOU race condition) must be fixed before Admin CRUD/template management is exposed; PHPUnit execution outside the sandbox (`AUD-P43-001`..`AUD-P55-001`) and MySQL 8.0+ integration testing remain unexecuted.

---

## 2. Documents and Source Files Inspected

- **Requirements:** `docs/requirements/SRS.md` (v1.1), `docs/requirements/SRS-REVIEW.md`, `docs/requirements/BUSINESS-DECISION-REGISTER.md` (v1.1)
- **Architecture:** `docs/architecture/SYSTEM-ARCHITECTURE.md` (v1.0), `ADR-003`, `ADR-004`, `ADR-005`, `ADR-007`
- **Database:** `DATABASE-DESIGN.md` (v1.1), `ERD.md` (v1.1), `DATA-DICTIONARY.md` (v1.1), `DATABASE-DECISION-LOG.md` (v1.1), `FINAL-DATABASE-VALIDATION.md`, `MVP-DATABASE-SCOPE.md`, `PHASE-04.3-IMPLEMENTATION-REPORT.md`, `PHASE-04.4-IMPLEMENTATION-REPORT.md`
- **Backend & Audits:** `PHASE-05.1`–`PHASE-05.5` implementation reports, independent audits (`PHASE-04.3`, `PHASE-04.4`, `PHASE-05.1`–`PHASE-05.5`), and remediation reports (`PHASE-04.3`, `PHASE-05.5`)
- **Frontend:** `PHASE-06.1-IMPLEMENTATION-REPORT.md`, `PHASE-06.2-REDESIGN-REPORT.md`, `PHASE-06.3-QUALITY-REPORT.md`, `PHASE-06.3.1-BROWSER-VERIFICATION.md`
- **Source Files Inspected:** `config/filesystems.php`, `config/whatsapp.php`, `app/Providers/AppServiceProvider.php`, `app/Http/Controllers/Public/HomeController.php`, `app/Http/Controllers/Public/SitemapController.php`, `app/Services/WhatsApp/*`, `resources/views/components/public/featured-products.blade.php`, `resources/views/pages/home.blade.php`, `routes/web.php`, `database/migrations/*`

---

## 3. Business Decision Dependency Matrix

| Decision | Topic | Documented Requirement Reference | Technical Consequences | Proceed Without Resolving? | Safest Temporary Boundary | Must NOT Be Assumed |
|---|---|---|---|---|---|---|
| **OQ-002** | Product images (single vs. gallery) | `SRS.md FR-003, FR-015`; `DATA-DICTIONARY.md §7` | Determines whether `product_images` gallery UI/ordering (`sort_order`, `is_primary`) is built or single primary image only. | **No** (for final schema/UI) | `product_images` relational table design (`DATABASE-DESIGN.md §4`) supports 1 primary image initially. | Single column on `products` or multi-upload gallery UI. |
| **OQ-003** | Product availability (binary vs. numeric stock) | `SRS.md FR-004, BR-005`; `BUSINESS-DECISION-REGISTER.md §4` | Mutually exclusive `is_available` (`TINYINT(1)`) vs. `stock_quantity` (`INT UNSIGNED`). External WhatsApp checkout cannot auto-decrement stock safely. | **No** | Keep `WhatsAppProductSnapshot::$isAvailable` (`bool`). | Automatic stock decrement or reservation on WhatsApp click. |
| **OQ-004** | Product categories in MVP | `SRS.md FR-002, §9`; `MVP-DATABASE-SCOPE.md §3` | Adds `categories` table, `products.category_id` FK, Admin Category CRUD, catalog filter query params, and canonical/sitemap rules. | **No** (for final schema/catalog filter) | Flat paginated catalog without categories (`MVP-DATABASE-SCOPE.md`). | That categories are required or permanently excluded. |
| **OQ-009** | Cart vs. single product | `SRS.md FR-005, FR-008`; `BUSINESS-DECISION-REGISTER.md §4` | Single-product `POST /whatsapp/initiate` vs. session/DB cart + `order_items` formatting. | **No** (for ordering UX) | `WhatsAppCustomerInput` supports single `productId` + `quantity`. | Multi-item cart or order persistence. |
| **OQ-010** | Content & asset ownership | `SRS.md §12`; `PHASE-06.2-REDESIGN-REPORT.md §9` | Determines when real product photos, names, descriptions, and prices are available for seeding/UAT. | **Yes** (code can be built once schema is unlocked) | Empty state (`Katalog Produk Sedang Dipersiapkan`) remains active. | Fake/AI product photos or dummy catalog data. |
| **OQ-014** | Product lifecycle (delete/soft-delete/archive) | `SRS.md FR-014, FR-015`; `DATABASE-DESIGN.md §6` | Determines `deleted_at`/`archived_at`, `active_slug` generated column, `product_images` FK `ON DELETE CASCADE` vs `RESTRICT`, and post-commit image deletion timing. | **No** | `is_published` (`0`/`1`) draft/live visibility only. | Soft-delete or permanent deletion without approval. |

*(Related unresolved decisions: `OQ-001` WhatsApp number, `OQ-005` multi-number routing, `OQ-006` Admin/Owner roles, `OQ-007` inquiry click logging, `OQ-008` production hosting/MySQL, `OQ-013` upload size/pixel bounds, `OQ-015` password recovery, `OQ-016` quantity/name limits.)*

---

## 4. Product Domain Readiness

- **Stable Fields (`DATABASE-DESIGN.md §2.6`):** `id` (`BIGINT UNSIGNED PK`), `name` (`VARCHAR(180)`), `slug` (`VARCHAR(200)`), `description` (`TEXT`), `price` (`BIGINT UNSIGNED NOT NULL`, no default), `is_published` (`TINYINT(1) DEFAULT 0`), `is_featured` (`TINYINT(1) DEFAULT 0`), `meta_title`, `meta_description`, `created_at`, `updated_at`.
- **Pending/Blocked Fields:** `category_id` (`OQ-004`), `is_available` vs `stock_quantity` (`OQ-003`), `deleted_at`/`archived_at`/`active_slug` (`OQ-014`), and `product_images` gallery/UI scope (`OQ-002`).
- **Contract Alignment:** `WhatsAppProductSnapshot` (`id`, `name`, `priceIdr`, `isAvailable`, `isPublished`) already defines the exact read contract needed by `WhatsAppLinkGenerator`.

---

## 5. Database Readiness

- **Implemented:** `users`, `cache`, `jobs`, `whatsapp_template_contexts`, `whatsapp_templates` (`Phase 04.3`).
- **Not Implemented (Blocked):** `products`, `product_images`, `categories`, `whatsapp_settings` (`OQ-005`), `order_inquiries`/`carts` (`OQ-007`, `OQ-009`).
- **Technical Validation Status:** `FINAL-DATABASE-VALIDATION.md` empirically verified `active_slug` and `primary_product_id` virtual unique columns on SQLite `3.54.1`; MySQL `8.0+` integration verification remains unexecuted (`OQ-008`).

---

## 6. Image Storage Readiness

- **Current Config (`config/filesystems.php`):** `public` disk points to `storage_path('app/public')` with URL `/storage` and `links` configured (`public_path('storage') => storage_path('app/public')`). `public/storage` symlink is **not yet created** (`storage:link` not run).
- **Readiness:** `ADR-004` (`Storage::disk('public')`) and PHP GD (`Phase 01`) are available for WebP conversion/resizing.
- **Blocked/Pending:** Max upload MB, max pixel dimensions, and thumbnail pixel dimensions await `OQ-013` (Technical Lead decision within hosting `upload_max_filesize`), gallery vs. single image awaits `OQ-002`, and post-commit image deletion vs. retention awaits `OQ-014`.

---

## 7. Public Catalog Readiness

- **Already Built:** `<x-public.featured-products :products="$featuredProducts" />` (`featured-products.blade.php`) already defines the exact card contract (`image_url`, `image_alt`, `image_width`, `image_height`, `name`, `description`, `price_formatted`, `availability_label`, `detail_url`) with `aspect-4/3` and `loading="lazy"`.
- **Needs Implementation (After Schema Unblock):**
  - Paginated catalog controller/route (`/products`) with server-side pagination (`12–24` items, `NFR-005`) and self-referencing canonicals (`AUD-007`).
  - Product detail controller/route (`/products/{slug}`) returning `404` for unpublished/missing slugs (`FR-003`).
  - JSON-LD `Product` schema (`NFR-010`) and dynamic product URLs in `SitemapController` (`NFR-008`).
  - Note: Do **not** implement `Product` JSON-LD before actual products exist.

---

## 8. Admin Management Readiness

- **Available:** `users` table & `User` model (`0001_01_01_000000_create_users_table.php`, `app/Models/User.php`), `auth.php` config.
- **Not Implemented:** Admin authentication routes/controllers (`/admin/login`, logout, `throttle`), `ProductPolicy`, `Admin\ProductController`, `ProductImageService`, and Admin Blade views.
- **Blocked/Pending:** Role separation (`OQ-006` — single admin vs. Owner + Admin), password policy/recovery (`OQ-015`), and deletion behavior (`OQ-014`). Do not invent admin roles while `OQ-006` is open.

---

## 9. WhatsApp Integration Readiness

- **Implemented & Verified (`Phase 05.5`):** `WhatsAppLinkGenerator`, `WhatsAppCustomerInput` (excludes price/total/phone), `WhatsAppProductSnapshot`, `WhatsAppProductProviderInterface`, `NullWhatsAppProductProvider`, `WhatsAppPhoneNormalizer`, `config/whatsapp.php`.
- **Integration Path:** When `products` is implemented, create `EloquentWhatsAppProductProvider` implementing `WhatsAppProductProviderInterface` (querying only `is_published = true` products, returning integer `price` as `priceIdr`) and bind it in `AppServiceProvider::register()`.
- **Constraints Preserved:** Browser input never supplies `priceIdr` or `order_total`; `HomeController` keeps WhatsApp CTA hidden while `WHATSAPP_BUSINESS_NUMBER` (`OQ-001`) is `null`.

---

## 10. Performance and SEO Readiness

- **SEO:** Layout metadata, canonical, OG tags, `Organization` JSON-LD, `/robots.txt` (`Disallow: /admin`), and `/sitemap.xml` are live and browser-verified (`Phase 06.3.1`). `SitemapController` will need cache invalidation + product URL queries once `products` exists.
- **Performance:** Vite production build (`app-CNjRJd7N.css` `14.04 kB` gzip, `app-DKR2akMH.js` `0.36 kB` gzip) is clean. When catalog is added, use eager loading (`with('primaryImage')`) to prevent N+1 queries, explicit `width`/`height` on `<img>`, and tag-free cache versioning (`catalog_cache_version`, `AUD-003`). Do not claim Lighthouse scores without live measurement (`lighthouse: NOT FOUND`).

---

## 11. Previous Audit Debt & Dependency Analysis

| Finding / Limitation | Source | Classification | Impact on Dynamic Product Catalog |
|---|---|---|---|
| **AUD-P54-001** (`TemplateLifecycleService::delete()` TOCTOU race condition) | `PHASE-05.4-IMPLEMENTATION-AUDIT.md` | **Must be resolved before public/admin exposure** | Must be fixed before exposing Admin Template CRUD; does not block product schema drafting. |
| **AUD-P43-001 / P44-001 / P51-001 / P52-001 / P53-002 / P55-001** (PHPUnit blocked in sandbox: `vendor/autoload.php` `is_readable() === false`) | Phases 04.3–05.5 Audits | **Must be resolved before public exposure** | Automated PHPUnit regression suite cannot run in sandbox; must run outside sandbox before sign-off. |
| **AUD-P53-001** (`$trustedSources` caller-attestation boundary) | `PHASE-05.3-IMPLEMENTATION-AUDIT.md` | **Can be deferred with documented risk** | Mitigated in `WhatsAppLinkGenerator` via `WhatsAppProductProviderInterface`; `EloquentWhatsAppProductProvider` must enforce DB-only pricing. |
| **AUD-P44-003 / P51-002 / P52-002 / P53-004** (Minor unit test coverage gaps) | Phases 04.4–05.3 Audits | **Can be deferred with documented risk** | Non-blocking test hardening items. |
| **MySQL 8.0+ Integration & Git Init (`AUD-P43-003`)** | Phase 04.3 Audit | **Must be resolved before public exposure** | `SELECT ... FOR UPDATE`, `virtualAs`, and `BIGINT UNSIGNED` checks require MySQL 8.0+ verification (`OQ-008`). |
| **Lighthouse Measurement (`Phase 06.3.1`)** | `PHASE-06.3.1-BROWSER-VERIFICATION.md` | **Can be deferred until catalog/production staging** | Run Lighthouse once real product images and catalog pages exist. |

---

## 12. Implementation Boundary (READY / BLOCKED / PREREQUISITE)

### A. READY WITHOUT BUSINESS APPROVAL
1. **Fix `AUD-P54-001` (`TemplateLifecycleService::delete()` TOCTOU):** Wrap lookup, parent context `lockForUpdate()`, and `is_active` check inside `DB::transaction()`. *Deps:* None. *Risk if premature:* None. *Verification:* Isolated SQLite + MySQL concurrency test.
2. **Resolve PHPUnit Sandbox / Local Test Execution & Initialize Git:** Run `php artisan test` outside restricted sandbox. *Deps:* Host environment. *Verification:* Full PHPUnit pass (`exit 0`).
3. **Admin Authentication Foundation (`/admin/login`, logout, `throttle`):** Uses existing `users` table (`FR-013`). *Deps:* None (role split `OQ-006` can default to single admin until confirmed). *Risk:* Minimal if gated behind `auth` middleware. *Verification:* Feature test.

### B. BLOCKED BY BUSINESS DECISIONS
1. **`products`, `product_images`, and `categories` Migrations & Models:** *Blocked by:* `OQ-002`, `OQ-003`, `OQ-004`, `OQ-014`. *Risk if premature:* Destructive schema rework on slug unique indexes, inventory columns, and image FKs.
2. **`EloquentWhatsAppProductProvider` & Public Order/Inquiry Endpoints:** *Blocked by:* `products` schema + `OQ-001`, `OQ-003`, `OQ-009`. *Risk if premature:* Broken ordering flow or unapproved cart assumptions.
3. **Admin Product & Image CRUD UI:** *Blocked by:* `products`/`product_images` schema + `OQ-002`, `OQ-006`, `OQ-013`, `OQ-014`. *Risk if premature:* Rebuilding upload forms and deletion/restore flows.
4. **`whatsapp_settings` Table & Admin Settings UI:** *Blocked by:* `OQ-005`, `OQ-001`. *Risk if premature:* Over- or under-engineering multi-number routing.

### C. TECHNICAL PREREQUISITES (Before Public Exposure)
1. **Confirm `OQ-013` (Image max size, max pixel dimensions, WebP target) & run `php artisan storage:link`:** *Deps:* Hosting `upload_max_filesize` (`OQ-008`). *Verification:* Upload validation tests.
2. **Implement tag-free cache versioning (`catalog_cache_version`, `AUD-003`) & slug-change handling (`AUD-006`):** *Deps:* `products` model. *Verification:* Cache invalidation & `301`/`404` tests.
3. **MySQL 8.0+ Migration & Concurrency Test Run:** *Deps:* `OQ-008`. *Verification:* `migrate:fresh`, `FOR UPDATE`, `UNSIGNED` price tests on MySQL.

---

## 13. Recommended Implementation Sequence

1. **Pre-requisite Engineering:** Fix `AUD-P54-001`, verify full PHPUnit suite outside sandbox, confirm `P0`/`P1` business decisions (`OQ-001`–`OQ-009`, `OQ-013`, `OQ-014`).
2. **Product Domain Contract (`Phase 06.4-A`):** Finalize `DATA-DICTIONARY.md` & `WhatsAppProductSnapshot` if `OQ-003`/`OQ-004` add stock/category fields.
3. **Database Schema & Migrations (`Phase 06.4-B`):** `categories` (if `OQ-004`), `products`, `product_images`, `whatsapp_settings`.
4. **Eloquent Models & Factories (`Phase 06.4-C`):** `Product`, `ProductImage`, `Category` (if `OQ-004`) with `$fillable` and `DB::afterCommit()` image safety.
5. **Product Provider Integration (`Phase 06.4-D`):** `EloquentWhatsAppProductProvider` bound in `AppServiceProvider`.
6. **Image Upload & Storage Lifecycle (`Phase 06.4-E`):** `ProductImageService` (GD/WebP resize, MIME/binary check, randomized names, post-commit delete).
7. **Admin Auth & Product Management (`Phase 06.4-F`):** `/admin/login` + Product CRUD + Image CRUD.
8. **Public Product Listing (`/products`) (`Phase 06.4-G`):** Paginated Blade SSR catalog, eager loading, cache versioning, self-referencing canonicals.
9. **Product Detail Page (`/products/{slug}`) (`Phase 06.4-H`):** Detail view, availability gating, JSON-LD `Product` schema.
10. **WhatsApp Product/Order Integration (`Phase 06.4-I`):** `POST /whatsapp/initiate` (CSRF + `throttle` + `WhatsAppLinkGenerator`).
11. **SEO, Sitemap, Automated Tests & Browser Verification (`Phase 06.4-J`):** Dynamic `SitemapController` product URLs, PHPUnit + MySQL tests, live browser & Lighthouse checks.

---

## 14. Risks and Assumptions

- **External WhatsApp Checkout Risk (`OQ-003`):** Without on-site payment, automatic stock decrement causes phantom out-of-stock; manual admin updates are required if numeric stock is chosen.
- **Sandbox/MySQL Parity Risk:** Local SQLite tests do not validate MySQL `FOR UPDATE` locking or `BIGINT UNSIGNED` enforcement.
- **Content Readiness (`OQ-010`):** Dynamic catalog pages will remain in empty state until real photos and copy are supplied.

---

## 15. Final Verdict

**Verdict: BLOCKED**

Full Dynamic Product Catalog implementation is **BLOCKED** pending Business Owner confirmation of **`OQ-002`, `OQ-003`, `OQ-004`, `OQ-009`, and `OQ-014`** (plus **`OQ-001`** for live WhatsApp ordering). Only the non-schema-blocking technical prerequisites listed in Section 12A (`AUD-P54-001` fix, out-of-sandbox PHPUnit verification, and Admin Auth foundation) may safely proceed while awaiting business sign-off.
