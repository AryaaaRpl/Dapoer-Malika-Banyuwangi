# Phase C.0 — WhatsApp Template Integration Discovery & Baseline

**Project:** Dapoer Malika Banyuwangi  
**Phase:** C.0 — Independent Discovery & Baseline (Read-Only)  
**Date:** 2026-12-08  
**Mode:** Strictly Read-Only Verification of Current Repository  

---

## 1. Executive Summary

This baseline establishes the verified architecture, lifecycle execution paths, runtime integration, failure handling, security boundaries, database assumptions, test coverage, and business-decision dependencies of the WhatsApp Template Management subsystem prior to Phase C.1.

- **Verified Codebase State:** The subsystem combines a pure-domain variable/validation/rendering core (`WhatsAppVariableRegistry`, `TemplateValidator`, `TemplateRenderer`, `TemplateLifecycleService`), a server-side Click-to-Chat URL builder (`WhatsAppLinkGenerator`), an Admin UX translation/compatibility helper (`TemplateAdminHelper`), and Admin CRUD + live-preview endpoints (`WhatsAppTemplateController`).
- **Test Baseline:** `139` PHPUnit tests (`850` assertions) pass on local **SQLite** (`0` failures, `0` skipped).
- **Production-Readiness Status:** **CONDITIONAL / NOT YET PRODUCTION-READY FOR LIVE LAUNCH** due to:
  1. Unresolved P0/P2 Business Decisions (`OQ-001` official WhatsApp number, `OQ-009` multi-product cart confirmation, `OQ-011` final template wording).
  2. **Medium** technical gap `WA-C0-001`: Admin `order` template activation does not require `{{order_items}}`, allowing an active `order` template that fails multi-item cart checkout at runtime.
  3. **Medium** infrastructure gap `WA-C0-002`: MySQL 8+ InnoDB behavior (virtual column `active_context_id` unique index and `lockForUpdate()` serialization) is verified only on SQLite, not against a live MySQL server.

---

## 2. Verified Architecture and Integration Diagram

### Authoritative Sources
- **Variable Definitions:** `App\Services\WhatsApp\WhatsAppVariableRegistry` (`app/Services/WhatsApp/WhatsAppVariableRegistry.php:14-269`) and `App\Services\WhatsApp\WhatsAppVariableDefinition` (`app/Services/WhatsApp/WhatsAppVariableDefinition.php:8-55`) are the single authoritative source. Admin Blade views and `resources/js/app.js` hydrate directly from `WhatsAppVariableRegistry` via JSON `data-*` attributes (`_editor.blade.php:16-17`). No competing frontend variable list exists.
- **Phone Number Source of Truth:** `App\Services\WhatsApp\WhatsAppSettingsService` (`app/Services/WhatsApp/WhatsAppSettingsService.php:16-109`) resolves the `whatsapp_settings` singleton row (`setting_key = 'primary'`) and falls back to `config('whatsapp.business_number')` (`config/whatsapp.php:12`) only when unpersisted.

### Dependency & Execution-Flow Diagram

```text
[Admin Browser / _editor.blade.php + app.js]
   │  (GET create/edit/index, POST/PUT/PATCH/DELETE, fetch JSON preview)
   ▼
[routes/web.php] ──(auth + EnsureAdminAuthorized + CSRF)──▶ [WhatsAppTemplateController]
                                                               │
          ┌────────────────────┬───────────────────────────────┼────────────────────┐
          ▼                    ▼                               ▼                    ▼
[Store/Update/Preview   [TemplateAdminHelper]        [TemplateLifecycleService]  [WhatsAppTemplateContextSeeder]
 FormRequests]          (ID error/warning map,       (DB tx + lockForUpdate +     (called if contexts count == 0
          │              single-product guard,        active_context_id swap)     on index/create GET)
          │              URL length estimate)                  │
          └──────────┬─────────┘                               ▼
                     ▼                             [WhatsAppTemplate / Context Models]
             [TemplateValidator] ◀─────────────────────────────┘
                     │
                     ▼
             [TemplateRenderer] ◀─────── [WhatsAppVariableRegistry]
                     ▲
                     │
[Public Controllers: HomeController / CatalogController / CartController]
   │  (resolveGeneralContactUrl / resolveInquiryUrl / checkout)
   ▼
[WhatsAppLinkGenerator] ──▶ [WhatsAppSettingsService] ──▶ https://wa.me/{phone}?text={rawurlencode}
```

---

## 3. Lifecycle Execution-Flow Analysis

| Operation | Route & Middleware | Execution Path | Invariants & Concurrency |
| :--- | :--- | :--- | :--- |
| **Create** | `POST /admin/whatsapp-templates` (`auth`, `EnsureAdminAuthorized`, `StoreWhatsAppTemplateRequest`) | Validates `context_id`, unique `(context_id, name)`, `body` via `TemplateValidator(..., allowPending: true, allowConditional: true)`. Inside `DB::transaction()`, locks `WhatsAppTemplateContext` (`lockForUpdate()`), checks `exists()`, creates `WhatsAppTemplate`. | First template auto-activates **unless** `context_key === 'order'` and `hasSingleProductOnlyOrderVariables()` is true (`WhatsAppTemplateController.php:108-119`). `activate_now` is blocked by `StoreWhatsAppTemplateRequest` (`lines 69-81`) if single-product-only tokens exist. |
| **Update** | `PUT /admin/whatsapp-templates/{template}` (`UpdateWhatsAppTemplateRequest`) | Validates unique `(context_id, name)` ignoring self, validates `body`. If `$template->is_active` and `order` uses single-product-only tokens, blocked (`UpdateWhatsAppTemplateRequest.php:71-80`). | Updates only `['name', 'body']` (`WhatsAppTemplateController.php:191-194`). `is_active` cannot be mutated via `update()`. |
| **Activate** | `PATCH /admin/whatsapp-templates/{template}/activate` | `WhatsAppTemplateController::activate()` checks `hasSingleProductOnlyOrderVariables()` (`lines 205-211`), then calls `TemplateLifecycleService::activate()`. | `TemplateLifecycleService::activate()` (`lines 151-194`) locks parent `WhatsAppTemplateContext` (`lockForUpdate()`), locks target template, deactivates existing active row, then sets `is_active = true` so `uq_wa_templates_active_context` is never transiently violated. |
| **Deactivate** | *No HTTP route* | `TemplateLifecycleService::deactivate()` (`lines 224-240`) explicitly returns `isSuccess: false` ("Direct deactivation of an active template is prohibited"). | One active template per context is preserved once created. |
| **Delete** | `DELETE /admin/whatsapp-templates/{template}` | `WhatsAppTemplateController::destroy()` -> `TemplateLifecycleService::delete()` (`lines 246-305`). | Locks context and target inside `DB::transaction()`; rejects deletion if `is_active === true`. |
| **Active Resolution** | Runtime only | `TemplateLifecycleService::getActive()` (`lines 25-64`) -> `renderActive()` (`lines 313-344`). | Read-only query (`where('is_active', true)->first()`). |

---

## 4. Runtime Execution-Flow Analysis

1. **General Contact (`HomeController::resolveGeneralContactUrl()`, `HomeController.php:103-136`):**
   - Checks `WhatsAppSettingsService::isConfigured()` and `Schema::hasTable()`.
   - Calls `WhatsAppLinkGenerator::generate('general_contact', allowPending: true)`.
   - Uses `config('whatsapp.business_name')` (fallback `'Dapoer Malika Banyuwangi'`).
2. **Product / Availability Inquiry (`CatalogController::resolveInquiryUrl()`, `CatalogController.php:122-153`):**
   - Iterates `['availability_inquiry', 'product_inquiry']` with `WhatsAppCustomerInput(productId)` and `allowPending: true, allowConditional: true`.
   - Resolves authoritative `product_name`, `product_price` (`database_product`) from `WhatsAppProductProviderInterface`.
3. **Cart Checkout (`CartController::checkout()`, `CartController.php:71-109`):**
   - Revalidates cart via `CartService::summary()`; rejects empty or stale items.
   - Calls `WhatsAppLinkGenerator::generateForCart($summary, $customerName)` (`WhatsAppLinkGenerator.php:111-273`).
   - Formats `order_items` as `- {qty}x {name} ({unitPrice}) = {lineTotal}` and `order_total` as server-computed subtotal.
   - If `$itemCount > 1`, enforces that active `order` template contains `{{order_items}}` and zero single-product-only tokens (`product_name`, `product_price`, `quantity`).
   - Encodes via `rawurlencode($renderedText)` and validates `strlen($url) <= config('whatsapp.max_url_length', 2048)`.
4. **Preview vs. Runtime Comparison:**
   - **Shared:** Both use `TemplateValidator` + `TemplateRenderer` (`strtr()` single-pass) + `rawurlencode()` URL length calculation against `2048`.
   - **Divergence:** `WhatsAppTemplateController::sampleRuntimeData()` (`line 365`) formats `order_items` as `- Nasi Tempong Banyuwangi x 2 = Rp 50.000` (without unit price), whereas runtime (`WhatsAppLinkGenerator.php:170`) formats `- 2x Nasi Tempong Banyuwangi (Rp 25.000) = Rp 50.000`.

---

## 5. Failure-Handling Matrix

| Failure Scenario | Runtime Behavior | Admin / Public UX Outcome | Silent Corruption Risk? |
| :--- | :--- | :--- | :--- |
| **Missing active template** | `TemplateLifecycleService::getActive()` returns `isSuccess: false`. | Home/Catalog hide WA CTA (`null`, logged in `HomeController`); Cart checkout redirects to `cart.index` with `cart_error`. | No |
| **Missing context** | `TemplateLifecycleService` returns `isSuccess: false`. | Same as above; Admin `index`/`create` auto-seeds via `WhatsAppTemplateContextSeeder`. | No |
| **Invalid template / unknown placeholder** | `TemplateValidator` fails validation; `TemplateRenderer` aborts. | Admin FormRequest/Preview returns Indonesian error (`422` / session errors); public runtime fails closed. | No |
| **Incompatible multi-item `order` template** | `generateForCart()` rejects `> 1` item carts if `order_items` missing or single-product tokens present. | Cart redirects to `cart.index` with Indonesian error. *(See `WA-C0-001` for Admin activation gap when `order_items` is omitted.)* | No |
| **Missing required runtime value** | `TemplateRenderer` (`lines 101-127`) returns error; missing optional value substitutes `''`. | Fails closed without exposing raw `{{placeholder}}`. | No |
| **Unconfigured / invalid WhatsApp number** | `WhatsAppSettingsService::isConfigured()` false / `phoneNormalizer->normalize()` returns `null`. | Public CTAs hidden; `generateForCart()` returns Indonesian config error. | No |
| **Excessive URL length (`> 2048`)** | `WhatsAppLinkGenerator::buildValidatedUrlResult()` (`lines 290-301`) rejects URL. | Preview shows amber warning; Cart checkout redirects with length error. | No |

---

## 6. Security Assessment

- **Authentication & Authorization:** All Admin WhatsApp routes sit inside `auth` + `EnsureAdminAuthorized` (`routes/web.php:41-100`), returning `403` for non-admin users (`OQ-006` fail-closed boundary).
- **CSRF Protection:** Standard Laravel CSRF middleware active on `POST`/`PUT`/`PATCH`/`DELETE`; JS `fetch()` sends `X-CSRF-TOKEN` (`_editor.blade.php:15`, `app.js:295`).
- **Mass Assignment:** `WhatsAppTemplate` restricts `#[Fillable(['context_id', 'name', 'body', 'is_active'])]` (`WhatsAppTemplate.php:15`), excluding `active_context_id`. `WhatsAppTemplateController::update()` updates only `name` and `body`.
- **XSS & Template Injection:** `TemplateValidator` blocks `<?php`, `<?=`, `@php`, `@if`, `{!!` (`TemplateValidator.php:68-70`). `TemplateRenderer` uses literal `strtr()`. Blade uses `{{ }}` escaping, and `resources/js/app.js` uses `textContent` / `createElement` (no `innerHTML`).
- **Trust Boundaries:** Financial totals (`order_total`, `product_price`) and `business_name` are strictly server-derived (`trustedSources`). Customer name is length-bounded (`100` chars) and control-character-stripped (`WhatsAppLinkGenerator.php:410-420`).
- **Logs:** `HomeController` logs only `errors` / `exception->getMessage()` at `warning` level (`lines 122-133`), no secrets or PII.

---

## 7. Database Compatibility Assessment

- **SQLite (Verified):**
  - Migrations `2026_12_06_000001`, `2026_12_06_000002`, `2026_12_07_000001`, and `2026_12_07_000002` create `whatsapp_settings`, `whatsapp_template_contexts`, and `whatsapp_templates` cleanly under SQLite (`139` passing tests).
  - Virtual generated column `active_context_id` (`CASE WHEN is_active = 1 THEN context_id ELSE NULL END`) with `UNIQUE` index `uq_wa_templates_active_context` enforces at most one active template per context in SQLite.
- **MySQL 8+ / InnoDB (Unverified in Runtime Execution):**
  - `lockForUpdate()` inside `DB::transaction()` in `TemplateLifecycleService::activate()` (`lines 151-194`) and `delete()` (`lines 257-285`) is designed for MySQL InnoDB row-level locking on the parent `whatsapp_template_contexts` row.
  - **Unverified:** Live MySQL 8+ execution of `virtualAs(...)->nullable()` + secondary unique index (`uq_wa_templates_active_context`) and concurrent InnoDB `lockForUpdate()` contention have **not** been executed against a real MySQL server in this environment (`WA-C0-002`).

---

## 8. Test Coverage Baseline

Executed on local SQLite via `php -d auto_prepend_file=vendor/autoload.php vendor/bin/phpunit -c C:/Users/Aryaaa/.gemini/antigravity/brain/1acc1a67-84e1-44a6-b6c3-0abfe8a05c63/scratch/phpunit.xml`:

- **Total Result:** `139` tests, `139` passed, `850` assertions, `0` failures, `0` skipped (`11,685 ms`).
- **WhatsApp-Specific Test Suites:**
  - `tests/Unit/WhatsAppVariableRegistryTest.php`: context/variable registration, immutability, Indonesian UX metadata, `singleProductOnly` flags.
  - `tests/Unit/TemplateValidatorTest.php`: malformed braces, PHP/Blade injection rejection, unknown variables, pending/conditional flags.
  - `tests/Unit/TemplateRendererTest.php`: literal `strtr()` rendering, missing/null/empty optional vs. required runtime values, trusted sources.
  - `tests/Unit/TemplateLifecycleServiceTest.php`: atomic activation swap, delete protection on active template, prohibited direct deactivation.
  - `tests/Unit/WhatsAppLinkGeneratorTest.php`: single-product, multi-product `generateForCart()`, URL max length `2048`, business name fallback, `customer_name` sanitization.
  - `tests/Unit/WhatsAppPhoneNormalizerTest.php`: `+62`/`08`/`62` normalization and validation.
  - `tests/Feature/WhatsAppTemplateModelsTest.php`: DB constraints (`uq_wa_templates_active_context`, `uq_wa_templates_context_name`).
  - `tests/Feature/AdminWhatsAppManagementTest.php`: admin auth `403`, auto-seeding contexts, Indonesian validation errors, JSON preview metrics, single-product activation block, singleton settings integrity.
  - `tests/Feature/PublicCartAndCheckoutTest.php`, `PublicCatalogTest.php`, `PublicLandingPageTest.php`: end-to-end public CTA and checkout handoff URL generation.
- **Coverage Gap:** No live MySQL 8+ multi-connection concurrency test exists.

---

## 9. Business Decision Dependencies (`docs/requirements/BUSINESS-DECISION-REGISTER.md`)

All `OQ-001` through `OQ-016` remain unmodified. Key WhatsApp Template dependencies:

| OQ ID | Recorded Status | Technical Dependency |
| :--- | :--- | :--- |
| **OQ-001** | `PENDING BUSINESS CONFIRMATION` | Official business WhatsApp number (`whatsapp_settings` / `WHATSAPP_BUSINESS_NUMBER`). Public CTAs remain hidden until configured. |
| **OQ-009** | `PENDING BUSINESS CONFIRMATION` | Cart & multi-product confirmation policy. Engineering baseline uses session cart + `{{order_items}}`; `generateForCart()` passes `allowConditional: true`. |
| **OQ-011** | `PENDING BUSINESS CONFIRMATION` | Final WhatsApp template wording & variable registry. Variable keys carry `STATUS_PENDING_OQ011` / `STATUS_CONDITIONAL_OQ009_OQ011`; runtime callers pass `allowPending: true`. |
| **OQ-005** | `PENDING BUSINESS CONFIRMATION` | Single global WhatsApp number vs. multiple numbers (`whatsapp_settings` singleton implemented for single number). |
| **OQ-006** | `PENDING BUSINESS CONFIRMATION` | Admin access / RBAC scope (fail-closed `EnsureAdminAuthorized` boundary preserved). |
| **OQ-008** | `PENDING BUSINESS CONFIRMATION` | Hosting constraints / production DB stack (MySQL 8+ vs. SQLite). |

---

## 10. Findings & Exact Evidence

### `WA-C0-001` — Multi-Product `order` Activation Guard Does Not Require `{{order_items}}`
- **Severity:** **Medium**
- **Affected Component:** `app/Services/WhatsApp/TemplateAdminHelper.php` (`lines 86-107`), `app/Http/Controllers/Admin/WhatsAppTemplateController.php` (`lines 205-211`), `app/Http/Requests/Admin/StoreWhatsAppTemplateRequest.php` (`lines 69-81`), `app/Http/Requests/Admin/UpdateWhatsAppTemplateRequest.php` (`lines 71-80`).
- **Evidence:** Admin guards only check `singleProductOnlyKeysForOrder()` (`product_name`, `product_price`, `quantity`). Meanwhile, `WhatsAppLinkGenerator::generateForCart()` (`app/Services/WhatsApp/WhatsAppLinkGenerator.php:208-215`) explicitly rejects multi-item carts (`$itemCount > 1`) if `order_items` is not in `$validation->placeholders`.
- **Technical Impact:** An admin can create and activate an `order` template such as `Halo {{business_name}}, total {{order_total}}` without warning, causing runtime checkout failure whenever a customer orders 2 or more distinct items.
- **Verification Method:** Inspect `TemplateAdminHelper::orderCompatibilityWarning()` vs. `WhatsAppLinkGenerator::generateForCart()` lines 208-215, or activate `Halo {{business_name}}, total {{order_total}}` and submit a 2-item cart checkout.
- **Recommended Remediation:** Require `{{order_items}}` on `order` templates before activation (and warn in `preview()` and `index.blade.php` when `order_items` is missing).
- **Business Approval Required:** **No** (aligns Admin guard with existing Phase A runtime requirement).

### `WA-C0-002` — MySQL 8+ Virtual Column & Concurrent Locking Unverified Against Live MySQL
- **Severity:** **Medium**
- **Affected Component:** `database/migrations/2026_12_07_000002_create_whatsapp_templates_table.php` (`lines 22-29`), `app/Services/WhatsApp/TemplateLifecycleService.php` (`lines 151-194, 257-285`).
- **Evidence:** All `139` automated tests execute on SQLite; no MySQL 8+ test run or concurrency stress test exists in the repository.
- **Technical Impact:** Production MySQL InnoDB behavior for `virtualAs('CASE WHEN is_active = 1 THEN context_id ELSE NULL END')` with `UNIQUE` index and `lockForUpdate()` under simultaneous activations is inferred, not empirically verified.
- **Verification Method:** Run migrations and concurrent activation tests against a MySQL 8+ staging instance.
- **Recommended Remediation:** Execute migration + concurrency smoke tests on MySQL 8+ during Phase C staging verification.
- **Business Approval Required:** **No** (infrastructure/hosting alignment with `OQ-008`).

### `WA-C0-003` — Silent Auto-Activation Skip on First Incompatible `order` Draft
- **Severity:** **Low**
- **Affected Component:** `app/Http/Controllers/Admin/WhatsAppTemplateController.php` (`lines 108-145`).
- **Evidence:** When creating the first `order` template with single-product-only variables and `activate_now` unchecked, `$autoActivate` evaluates to `false` (`line 113`), saving it as an inactive draft while flashing `"Template \"{$template->name}\" berhasil disimpan."` (`line 144`).
- **Technical Impact:** Admin may assume the first template is active when `order` actually has zero active templates.
- **Verification Method:** Create the first `order` template containing `{{product_name}}` without `activate_now`.
- **Recommended Remediation:** Flash an explicit Indonesian notice explaining why auto-activation was skipped and prompting the admin to replace single-menu fields with `order_items`.
- **Business Approval Required:** **No**.

### `WA-C0-004` — Database Write Side Effect Inside `HTTP GET` Controller Actions
- **Severity:** **Low**
- **Affected Component:** `app/Http/Controllers/Admin/WhatsAppTemplateController.php` (`lines 37, 77, 333-338`), `database/seeders/WhatsAppTemplateContextSeeder.php` (`lines 13-36`).
- **Evidence:** `index()` and `create()` call `ensureContextsSeeded()`, triggering `DB::table('whatsapp_template_contexts')->upsert(...)` on `GET` when `count() === 0`.
- **Technical Impact:** Mixes read/write HTTP semantics and could cause minor contention on concurrent first-time `GET` requests on an unseeded DB.
- **Verification Method:** Inspect `WhatsAppTemplateController.php:37,77,333-338`.
- **Recommended Remediation:** Provision the 4 immutable context rows in a database migration or `DatabaseSeeder` deployment step instead of `GET` handlers.
- **Business Approval Required:** **No**.

### `WA-C0-005` — Preview Sample `order_items` Format Diverges from Runtime Cart Format
- **Severity:** **Low**
- **Affected Component:** `app/Http/Controllers/Admin/WhatsAppTemplateController.php` (`line 365`) vs. `app/Services/WhatsApp/WhatsAppLinkGenerator.php` (`lines 169-175`).
- **Evidence:** Preview uses `- Nasi Tempong Banyuwangi x 2 = Rp 50.000`, while runtime uses `- 2x Nasi Tempong Banyuwangi (Rp 25.000) = Rp 50.000`.
- **Technical Impact:** Minor visual discrepancy between admin preview and actual customer WhatsApp message.
- **Verification Method:** Compare `sampleRuntimeData('order')` with `generateForCart()`.
- **Recommended Remediation:** Update `sampleRuntimeData('order')` to match `generateForCart()` format (`- 2x Nasi Tempong Banyuwangi (Rp 25.000) = Rp 50.000`).
- **Business Approval Required:** **No**.

### `WA-C0-006` — Missing No-JS Preview Fallback on `edit` & English Delete Error
- **Severity:** **Low**
- **Affected Component:** `resources/views/pages/admin/whatsapp-templates/partials/_editor.blade.php` (`lines 206-215`), `app/Http/Controllers/Admin/WhatsAppTemplateController.php` (`line 244`).
- **Evidence:** `data-wa-preview-fallback` (`formaction`/`formmethod="POST"`) is wrapped in `@if ($mode === 'create')`. `destroy()` passes English `TemplateLifecycleService::delete()` errors directly to `withErrors()`.
- **Technical Impact:** Minor UX inconsistency when JS is disabled on `edit` or if a direct delete error occurs.
- **Verification Method:** Inspect `_editor.blade.php:206-215` and `WhatsAppTemplateController.php:244`.
- **Recommended Remediation:** Provide an isolated non-JS preview form or graceful notice on `edit`, and map `delete()` errors via `TemplateAdminHelper`.
- **Business Approval Required:** **No**.

### `WA-C0-007` — Unresolved Business Decisions Gate Production Launch
- **Severity:** **Informational**
- **Affected Component:** `docs/requirements/BUSINESS-DECISION-REGISTER.md`, `WhatsAppVariableRegistry.php`, `WhatsAppLinkGenerator.php`.
- **Evidence:** `OQ-001`, `OQ-009`, and `OQ-011` remain `PENDING BUSINESS CONFIRMATION`.
- **Technical Impact:** Production launch cannot finalize official phone number, cart policy, or remove provisional `allowPending: true` flags without Business Owner sign-off.
- **Verification Method:** Inspect `docs/requirements/BUSINESS-DECISION-REGISTER.md:74-88`.
- **Recommended Remediation:** Obtain Business Owner sign-off prior to UAT/production launch; do not alter OQ statuses in code/docs without evidence.
- **Business Approval Required:** **Yes** (Business Owner).

---

## 11. Proposed Phase C.1–C.6 Implementation Sequence

1. **Phase C.1 — Multi-Product Guard & UX Alignment (`WA-C0-001`, `WA-C0-003`, `WA-C0-005`):**
   - Enforce `{{order_items}}` presence on active `order` templates in `TemplateAdminHelper`, FormRequests, and `activate()`.
   - Flash explicit notice if first `order` draft skips auto-activation; align `sampleRuntimeData()` `order_items` format with `generateForCart()`.
2. **Phase C.2 — Seeder & Lifecycle Cleanup (`WA-C0-004`, `WA-C0-006`):**
   - Move `WhatsAppTemplateContext` provisioning out of `GET` controller actions into idempotent migration/seed deployment step.
   - Map `destroy()` lifecycle errors to Indonesian; evaluate non-JS preview parity on `edit`.
3. **Phase C.3 — Integration & Regression Test Expansion:**
   - Add feature tests covering missing-`order_items` activation rejection, auto-activation skip notice, and `generateForCart()` end-to-end parity with active admin-edited templates.
4. **Phase C.4 — MySQL 8+ Staging Compatibility Verification (`WA-C0-002`):**
   - Run full migrations, `uq_wa_templates_active_context` virtual column checks, and concurrent `activate()` locking tests against MySQL 8+ InnoDB.
5. **Phase C.5 — Business Owner Sign-Off Gate (`WA-C0-007`):**
   - Present `OQ-001`, `OQ-009`, and `OQ-011` for formal Business Owner confirmation; configure official number and default production templates.
6. **Phase C.6 — Final Release Audit & Production Readiness Sign-Off:**
   - Independent read-only verification after Phase C.1–C.5 completion.

---

## 12. Explicit Production-Readiness Status

**Status: NOT READY FOR PRODUCTION LAUNCH (Conditioned on C.1, C.4, and Business Sign-Off)**  
- Safe for **local/staging development and UAT preparation** (`139/139` SQLite tests passing, zero security/XSS/CSRF regressions).
- **Blocked from production launch** until `WA-C0-001` (`{{order_items}}` activation guard) is closed, MySQL 8+ InnoDB behavior (`WA-C0-002`) is verified, and Business Owner confirms `OQ-001`, `OQ-009`, and `OQ-011`.
