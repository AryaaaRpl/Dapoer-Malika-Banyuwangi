# Comprehensive UX & Functional Audit — WhatsApp Template Management

**Project:** Dapoer Malika Banyuwangi  
**Scope:** WhatsApp Template Management (`FR-006` – `FR-012`, `BR-002`, `BR-006`, `ADR-007`)  
**Mode:** STRICT READ-ONLY  
**Date:** 2026-12-08  
**Maturity Verdict:** **Not yet production-ready**

---

## 1. Executive Summary

A comprehensive UX, functional, backend, and accessibility audit was conducted on the **WhatsApp Template Management** feature from admin template authoring through public `wa.me` URL generation.

While the underlying security and persistence foundation is strong—featuring single-pass `strtr()` rendering without `eval()`/`Blade`, DB-enforced single-active-template uniqueness (`active_context_id`), atomic `lockForUpdate()` replacement, and strict placeholder syntax validation—the feature is **Not yet production-ready** due to **both** significant non-technical UX barriers and **3 High-severity runtime rendering mismatches**:

1. **Runtime Failure on Optional Variables (`WA-TPL-AUD-001`, High):** `TemplateRenderer` rejects any placeholder whose key is missing from `$runtimeValues`, while `WhatsAppLinkGenerator` omits `customer_name` (when blank) and `quantity` (on product detail inquiries). Any template using `{{customer_name}}`—including the example in the admin form's own placeholder—fails at runtime when a customer omits their name, violating `FR-010`.
2. **Multi-Item Cart vs. Single-Product `order` Variable Mismatch (`WA-TPL-AUD-002`, High):** `WhatsAppVariableRegistry` advertises `{{product_name}}`, `{{product_price}}`, and `{{quantity}}` for `order`, yet `WhatsAppLinkGenerator::generateForCart()` omits those keys whenever `count($eligibleItems) > 1`, breaking multi-product cart checkout if an admin includes them.
3. **Landing Page `general_contact` `allowPending` Mismatch (`WA-TPL-AUD-003`, High):** `HomeController` calls `generate('general_contact')` with `allowPending = false`, while every variable in `WhatsAppVariableRegistry` (including `{{business_name}}`) is marked `preliminary_pending_oq011`. Templates created and previewed successfully in Admin silently fail on `/`.
4. **High Non-Technical UX Barrier (`WA-TPL-UX-001` & `WA-TPL-UX-002`, High):** Admins must manually type raw `{{english_snake_case}}` syntax, have no click-to-insert variable picker, see all 4 contexts' variables at once on Create regardless of selected context, and receive English technical validation errors.

---

## 2. Feature Architecture and Flow

```text
Admin UI (/admin/whatsapp-templates*)
  ├─ GET  /admin/whatsapp-templates              -> WhatsAppTemplateController@index
  ├─ GET  /admin/whatsapp-templates/create       -> WhatsAppTemplateController@create
  ├─ POST /admin/whatsapp-templates              -> StoreWhatsAppTemplateRequest -> Controller@store
  ├─ GET  /admin/whatsapp-templates/{id}/edit    -> WhatsAppTemplateController@edit
  ├─ PUT  /admin/whatsapp-templates/{id}         -> UpdateWhatsAppTemplateRequest -> Controller@update
  ├─ POST /admin/whatsapp-templates/preview      -> PreviewWhatsAppTemplateRequest -> Controller@preview
  ├─ PATCH /admin/whatsapp-templates/{id}/activate -> Controller@activate -> TemplateLifecycleService::activate()
  └─ DELETE /admin/whatsapp-templates/{id}       -> Controller@destroy  -> TemplateLifecycleService::delete()

Domain & Persistence Layer
  ├─ WhatsAppVariableRegistry  (4 contexts, immutable server-side variable definitions)
  ├─ TemplateValidator         (regex tokenizer, blocks <?php/@php/{!! !!}/unbalanced braces/unknown vars)
  ├─ TemplateLifecycleService  (DB::transaction + lockForUpdate on Context & Template; uq_wa_templates_active_context)
  └─ TemplateRenderer          (single-pass strtr() substitution; newline normalization; trustedSource check)

Public Runtime Flow
  ├─ HomeController            -> WhatsAppLinkGenerator::generate('general_contact') [allowPending=false]
  ├─ CatalogController         -> WhatsAppLinkGenerator::generate('availability_inquiry'|'product_inquiry', allowPending=true)
  └─ CartController@checkout   -> WhatsAppLinkGenerator::generateForCart($summary, allowPending=true, allowConditional=true)
```

---

## 3. Complete Context–Variable Matrix

All variables in `WhatsAppVariableRegistry` currently carry `approvalStatus = preliminary_pending_oq011` (except `order_items`: `conditional_pending_oq009_oq011`).

| Context (`context_key`) | Variable Key | Human-Readable Meaning | Sample Value | Registry `required` | Data Source (`trustedSource`) | Always Available at Runtime? | Runtime Behavior When Unavailable |
|---|---|---|---|---|---|---|---|
| **`order`** | `business_name` | Nama toko/usaha | `Dapoer Malika Banyuwangi` | `true` | `app_config` | Yes | Falls back to `'Dapoer Malika Banyuwangi'` |
| **`order`** | `customer_name` | Nama pemesan (opsional) | `Pelanggan Contoh` | `false` | `sanitized_customer_input` | **No** (optional on `/cart`) | **FAILS (`WA-TPL-AUD-001`)** — key omitted, `TemplateRenderer` errors |
| **`order`** | `product_name` | Nama produk (pesanan 1 item) | `Nasi Tempong Banyuwangi` | `true` | `database_product` | **No** (omitted if cart > 1 item) | **FAILS (`WA-TPL-AUD-002`)** on multi-item cart |
| **`order`** | `product_price` | Harga satuan (IDR) | `Rp 25.000` | `true` | `database_product` | **No** (omitted if cart > 1 item) | **FAILS (`WA-TPL-AUD-002`)** on multi-item cart |
| **`order`** | `quantity` | Jumlah item (pesanan 1 item) | `2` | `true` | `validated_customer_input` | **No** (omitted if cart > 1 item) | **FAILS (`WA-TPL-AUD-002`)** on multi-item cart |
| **`order`** | `order_items` | Daftar rincian menu pesanan | `- Nasi Tempong x 2 = Rp 50.000` | `false` | `server_computed` | Yes (in `generateForCart`), **No** in single `generate('order')` | Fails if used in `generate('order')` |
| **`order`** | `order_total` | Total harga seluruh pesanan | `Rp 50.000` | `true` | `server_computed` | Yes | Computed server-side |
| **`product_inquiry`** | `business_name` | Nama toko/usaha | `Dapoer Malika Banyuwangi` | `true` | `app_config` | Yes | Always available |
| **`product_inquiry`** | `customer_name` | Nama pelanggan (opsional) | `Pelanggan Contoh` | `false` | `sanitized_customer_input` | **No** (no input on detail page) | **FAILS (`WA-TPL-AUD-001`)** |
| **`product_inquiry`** | `product_name` | Nama produk yang ditanyakan | `Nasi Tempong Banyuwangi` | `true` | `database_product` | Yes | `404` / error if product unpublished |
| **`product_inquiry`** | `product_price` | Harga satuan produk | `Rp 25.000` | `true` | `database_product` | Yes | Fails if price < 0 |
| **`product_inquiry`** | `quantity` | Jumlah produk (opsional) | `2` | `false` | `validated_customer_input` | **No** (`CatalogController` passes `null`) | **FAILS (`WA-TPL-AUD-001`)** |
| **`availability_inquiry`** | `business_name`, `customer_name`, `product_name`, `product_price`, `quantity` | Same as `product_inquiry` | Same | Same | Same | `customer_name` & `quantity` **No** | **FAILS (`WA-TPL-AUD-001`)** when `customer_name`/`quantity` omitted |
| **`general_contact`** | `business_name` | Nama toko/usaha | `Dapoer Malika Banyuwangi` | `true` | `app_config` | Yes | **FAILS on `/` (`WA-TPL-AUD-003`)** due to `allowPending=false` |
| **`general_contact`** | `customer_name` | Nama pelanggan (opsional) | `Pelanggan Contoh` | `false` | `sanitized_customer_input` | **No** (no input on `/`) | **FAILS (`WA-TPL-AUD-001`)** |

---

## 4. UX Findings

### `WA-TPL-UX-001` — Raw `{{variable_name}}` Technical Syntax Exposed Without Plain-Language Labels
- **Severity:** **High**
- **Affected Files & Lines:** `resources/views/pages/admin/whatsapp-templates/create.blade.php:58, 66, 123`, `edit.blade.php:60, 98`, `index.blade.php:56`
- **Observed Behavior:** The form label reads `"Isi Template (Teks Polos dengan {{variable_name}})"`, the placeholder shows raw `{{business_name}}` / `{{customer_name}}` / `{{order_items}}`, and the sidebar displays bare monospace tokens (`{{product_price}}`) with no Indonesian explanation or example values.
- **User & Technical Impact:** Non-technical store administrators must memorize and manually type double-brace English snake_case identifiers, causing high error rates and frustration.
- **Recommended Direction:** Display a human-readable Indonesian label, brief description, and example output for each variable (e.g., **Nama Toko** — *Dapoer Malika Banyuwangi*), while keeping `{{variable_name}}` as the underlying token inserted automatically.

### `WA-TPL-UX-002` — No Click-to-Insert Variable Picker & Unfiltered Multi-Context Sidebar on Create
- **Severity:** **High**
- **Affected Files & Lines:** `resources/views/pages/admin/whatsapp-templates/create.blade.php:23-39, 112-129`
- **Observed Behavior:** Selecting a context in `#context_id` does not filter the sidebar; all 4 contexts' variables are shown simultaneously, and none are clickable to insert into `#body`.
- **User & Technical Impact:** Admins can easily copy a variable from `order` into a `general_contact` template and hit a `422` validation failure.
- **Recommended Direction:** Dynamically show only the variables valid for the currently selected context, with clickable **"+ Sisipkan"** buttons that insert the token at the textarea's cursor position (accessible via keyboard `<button type="button">`).

### `WA-TPL-UX-003` — English Technical Jargon in Context Names & Validation Errors
- **Severity:** **Medium**
- **Affected Files & Lines:** `database/seeders/WhatsAppTemplateContextSeeder.php:18-21`, `app/Services/WhatsApp/TemplateValidator.php:36-120`, `resources/views/pages/admin/whatsapp-templates/index.blade.php:41-44`
- **Observed Behavior:** Contexts render as `Order (order)`, `Product Inquiry (product_inquiry)`, and `TemplateValidator` returns English errors (`"Variable [{{foo}}] is not registered for context [order]."`).
- **Recommended Direction:** Provide Indonesian display labels and actionable Indonesian validation messages naming the invalid token and listing valid alternatives.

### `WA-TPL-UX-004` — Missing Required/Optional Variable Distinction, Preview Warnings, and URL Length Guidance
- **Severity:** **Medium**
- **Affected Files & Lines:** `WhatsAppTemplateController.php:236`, `create.blade.php:103-108`, `edit.blade.php:85-90`
- **Observed Behavior:** `preview()` flashes `preview_warnings` to session, but neither `create.blade.php` nor `edit.blade.php` renders `session('preview_warnings')`. Character/URL-length (`2048` byte limit) and optional vs. required variable status are not communicated.
- **Recommended Direction:** Render `preview_warnings` (e.g., noting when a variable is optional or multi-item-only) and show rendered character count vs. safe WhatsApp URL limit.

### `WA-TPL-UX-005` — Preview Requires Full-Page Reload Instead of Instant Live Preview
- **Severity:** **Low**
- **Affected Files & Lines:** `create.blade.php:93-99`, `edit.blade.php:73-81`, `WhatsAppTemplateController.php:225-231`
- **Observed Behavior:** `WhatsAppTemplateController::preview()` already supports JSON responses, but the Blade views only use full-form `POST` reloads.
- **Recommended Direction:** Progressively enhance `"Pratinjau Pesan"` with `fetch()` against the existing JSON endpoint while keeping the `POST` fallback for no-JS.

---

## 5. Functional & Backend Findings

### `WA-TPL-AUD-001` — Optional Variables (`customer_name`, Inquiry `quantity`) Fail Runtime Rendering (`FR-010` Violation)
- **Severity:** **High**
- **Affected Files & Lines:** `app/Services/WhatsApp/TemplateRenderer.php:101-118`, `WhatsAppLinkGenerator.php:67-69, 157-159, 369-371`, `CatalogController.php:132`
- **Observed Behavior:** `TemplateRenderer::render()` rejects any placeholder in the template body whose key is missing from `$runtimeValues` or empty (`"Missing runtime value for placeholder..."`), even when `WhatsAppVariableDefinition::$required === false`. When customers leave `customer_name` blank on `/cart` or click inquiry on `/products/{slug}` (no `customer_name` or `quantity` input), `WhatsAppLinkGenerator` omits those keys, causing rendering to fail.
- **Technical & User Impact:** Any active template containing `{{customer_name}}` (including the admin form's own placeholder example) breaks customer WhatsApp checkout/inquiry whenever `customer_name` is not entered.
- **Recommended Direction:** Update `TemplateRenderer::render()` to substitute an empty string (or `OQ-011`-approved fallback) and normalize extra blank lines when `$definition->required === false` and the runtime value is missing/empty (`FR-010`).

### `WA-TPL-AUD-002` — Multi-Product Cart Fails If `order` Template Uses `product_name`, `product_price`, or `quantity`
- **Severity:** **High**
- **Affected Files & Lines:** `app/Services/WhatsApp/WhatsAppLinkGenerator.php:208-232`, `app/Services/WhatsApp/WhatsAppVariableRegistry.php:97-105`
- **Observed Behavior:** `generateForCart()` only populates `product_name`, `product_price`, and `quantity` when `$itemCount === 1`, leaving them unset when `$itemCount > 1`. Yet the `order` context in `WhatsAppVariableRegistry` and the Admin UI presents all 7 variables equally.
- **User & Technical Impact:** Single-item orders succeed, while multi-item cart orders fail at checkout if the admin included `{{product_name}}` or `{{quantity}}`.
- **Recommended Direction:** Either reject/warn when `order` templates combine `{{order_items}}` with single-item-only tokens (or scope `order` to cart-compatible variables `business_name`, `customer_name`, `order_items`, `order_total` per `OQ-009`), and update `sampleRuntimeData()` preview to test multi-item rendering.

### `WA-TPL-AUD-003` — `HomeController` Calls `generate('general_contact')` With `allowPending = false`
- **Severity:** **High**
- **Affected Files & Lines:** `app/Http/Controllers/Public/HomeController.php:109`, `app/Services/WhatsApp/WhatsAppVariableRegistry.php:24-40`
- **Observed Behavior:** `HomeController` calls `$whatsAppLinkGenerator->generate('general_contact')` without `allowPending: true`. Because `business_name` and `customer_name` are both `STATUS_PENDING_OQ011`, any `general_contact` template containing `{{business_name}}` is accepted by Admin (`allowPending: true`) yet fails silently on `/`, showing `"WhatsApp segera tersedia"`.
- **Recommended Direction:** Pass `allowPending: true` in `HomeController::resolveGeneralContactUrl()` (matching `CatalogController` and `CartController`) until `OQ-011` approves the registry variables.

### `WA-TPL-AUD-004` — `edit.blade.php` Preview Button Permanently Disables `_method=PUT` in DOM
- **Severity:** **Medium**
- **Affected Files & Lines:** `resources/views/pages/admin/whatsapp-templates/edit.blade.php:73-81`
- **Observed Behavior:** Clicking `"Pratinjau Pesan"` runs `onclick="var m = this.form.querySelector('input[name=_method]'); if (m) m.disabled = true;"`. If the user navigates back (bfcache) or cancels, `_method` stays disabled and subsequent `"Simpan Perubahan"` submits as `POST` (`405 Method Not Allowed`).
- **Recommended Direction:** Use a separate preview `<form>` or restore `_method.disabled = false` after async `fetch()` preview.

### `WA-TPL-AUD-005` — Fresh Database Without Seeder Shows Developer CLI Instructions
- **Severity:** **Low**
- **Affected Files & Lines:** `resources/views/pages/admin/whatsapp-templates/index.blade.php:22-27`
- **Observed Behavior:** Unseeded `whatsapp_template_contexts` displays `"Jalankan seeder konteks (WhatsAppTemplateContextSeeder) terlebih dahulu."` to non-technical admins.
- **Recommended Direction:** Seed the 4 confirmed contexts automatically during deployment/setup or via a safe idempotent check.

---

## 6. Accessibility Findings

- **Static Inspection (`create.blade.php`, `edit.blade.php`, `index.blade.php`):**
  - Positive: Explicit `<label for="...">` associations on `context_id`, `name`, and `body`; `role="status"` and `role="alert"` on feedback banners; `min-h-10` / `min-h-11` touch targets.
  - **`WA-TPL-A11Y-001` (Low):** `<label for="body">` embeds technical `@{{variable_name}}` code; `#body` lacks `aria-describedby` pointing to variable instructions/preview; `index.blade.php:73` table requires horizontal scrolling on `360px`–`390px` viewports to reach action buttons.
- **Browser Verification Limitation:** Individual template create/edit/preview screens were not separately exercised at `360px`/`390px` in this read-only audit (only `/admin/whatsapp-templates` index `HTTP 200` was previously browser-verified).

---

## 7. Test Evidence

Executed on **SQLite (`:memory:`)** via `php vendor/bin/phpunit`:

- **WhatsApp Template & Service Suite** (`WhatsAppTemplateModelsTest`, `AdminWhatsAppManagementTest`, `TemplateLifecycleServiceTest`, `TemplateRendererTest`, `TemplateValidatorTest`, `WhatsAppLinkGeneratorTest`, `WhatsAppVariableRegistryTest`):
  - Exit code `0` — `52` tests, `52` passed, `0` failed, `0` skipped, `261` assertions (`3,669 ms`).
- **Note on Coverage Gaps:** Existing tests pass because `TemplateRendererTest` tests `render()` with all placeholders supplied (or explicitly tests missing-key errors), `PublicLandingPageTest` uses a static `general_contact` body without `{{business_name}}`, and `PublicCartAndCheckoutTest` supplies `customer_name => 'Budi'` when `{{customer_name}}` is in the `order` template. The 3 runtime defects (`WA-TPL-AUD-001`, `WA-TPL-AUD-002`, `WA-TPL-AUD-003`) are therefore unmasked by existing tests.

---

## 8. Production-Readiness Assessment

| Dimension | Rating | Notes |
|---|---|---|
| 1. Functional Completeness | Partial | CRUD, preview, atomic activation, and delete guard exist; runtime optional-var & multi-item mismatches break real flows |
| 2. Non-Technical Usability | Low | Raw `{{...}}` typing, no click-to-insert, unfiltered sidebar, English errors |
| 3. Variable-System Correctness | Needs Fix | `WA-TPL-AUD-001`, `WA-TPL-AUD-002`, `WA-TPL-AUD-003` |
| 4. Preview & Validation | Partial | Safe `strtr()` validation; `preview_warnings` ignored; `_method` DOM mutation risk |
| 5. Error Handling | Partial | Good security rejection; English validator messages & CLI message on unseeded DB |
| 6. Accessibility | Moderate | Good labels/alerts; lacks `aria-describedby` and mobile card layout on index |
| 7. Maintainability | High | Clean separation of `Validator`, `Renderer`, `LifecycleService`, `Registry` |
| 8. Test Coverage | Partial | 52 passing tests, but missing optional-var omission & `general_contact` variable tests |

---

## 9. Prioritized Remediation Roadmap

1. **[P1 — High / Backend]** Fix optional variable fallback (`customer_name`, inquiry `quantity`) in `TemplateRenderer::render()` per `FR-010` (`WA-TPL-AUD-001`) + add regression tests for omitted `customer_name` across all 4 contexts.
2. **[P1 — High / Backend]** Align `HomeController::resolveGeneralContactUrl()` (`allowPending: true`) with `CatalogController` and `CartController` (`WA-TPL-AUD-003`).
3. **[P1 — High / Backend + UX]** Resolve `order` single-item vs. multi-item variable compatibility (`WA-TPL-AUD-002`) so admins cannot activate an `order` template that breaks multi-product cart checkout.
4. **[P1 — High / UX]** Replace raw `{{variable_name}}` documentation with an Indonesian **click-to-insert variable catalog** filtered dynamically by the selected context (`WA-TPL-UX-001`, `WA-TPL-UX-002`).
5. **[P2 — Medium / UX & Frontend]** Localize context names and `TemplateValidator` messages to Indonesian (`WA-TPL-UX-003`), render `preview_warnings` + character count (`WA-TPL-UX-004`), and eliminate `_method` DOM mutation on `edit.blade.php` (`WA-TPL-AUD-004`).
6. **[P3 — Low / UX & A11y]** Add progressive `fetch()` live preview (`WA-TPL-UX-005`), `aria-describedby` associations, and mobile-friendly template cards (`WA-TPL-A11Y-001`).
7. **[Governance / Pending OQs]** Confirm `OQ-011` (final variable list, fallback wording, and template copy), `OQ-009` (multi-product cart confirmation), `OQ-001` (official WhatsApp number), and `OQ-006` (production admin RBAC).

---

## 10. Explicit Limitations and Unverified Assumptions

- **Strict Read-Only Audit:** No code, views, tests, or Business Decision Register entries were modified.
- **SQLite Only:** All `52` automated tests ran on SQLite `:memory:`; MySQL `8.0+` `active_context_id` generated-column uniqueness and `lockForUpdate()` remain unverified on live MySQL.
- **Pending Decisions:** `OQ-001`, `OQ-006`, `OQ-009`, and `OQ-011` remain `PENDING BUSINESS CONFIRMATION`.

---

## Maturity Verdict

**Not yet production-ready**
