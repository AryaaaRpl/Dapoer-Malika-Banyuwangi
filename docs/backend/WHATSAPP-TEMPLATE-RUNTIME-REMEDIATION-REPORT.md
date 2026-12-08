# Phase A — WhatsApp Template Runtime Correctness Remediation Report

**Project:** Dapoer Malika Banyuwangi  
**Reference Audit:** [`WHATSAPP-TEMPLATE-MANAGEMENT-COMPREHENSIVE-AUDIT.md`](file:///c:/Users/Aryaaa/Downloads/Dapoer-Malika-Banyuwangi/docs/audits/WHATSAPP-TEMPLATE-MANAGEMENT-COMPREHENSIVE-AUDIT.md)  
**Scope:** Backend runtime correctness for `WA-TPL-AUD-001`, `WA-TPL-AUD-002`, and `WA-TPL-AUD-003`  
**Date:** 2026-12-08  
**Final Status:** **PHASE A COMPLETE**

---

## 1. Root Cause of Each Finding

### `WA-TPL-AUD-001` — Optional Runtime Variables Caused Rendering Failure (`FR-010`)
- **Root Cause:** `TemplateRenderer::render()` rejected any placeholder whose key was absent from `$runtimeValues`, `null`, or whitespace-only, without checking `$definition->required`. Because `WhatsAppLinkGenerator` omits `customer_name` when blank and `CatalogController` omits `quantity` on product detail inquiries, any template containing `{{customer_name}}` or `{{quantity}}` failed at runtime.
- **Fix (`app/Services/WhatsApp/TemplateRenderer.php`):** Distinguished `$definition->required === true` (returns explicit error on missing/`null`/empty) from `$definition->required === false` (substitutes `''`, strips trailing horizontal spaces before `\n`, collapses 3+ consecutive newlines to `\n\n`, and trims output). Wrong value types (e.g., array for string) are still rejected for both required and optional variables.

### `WA-TPL-AUD-002` — Multi-Product Cart vs. Single-Product `order` Variables
- **Root Cause:** `WhatsAppVariableRegistry` defines both single-product (`product_name`, `product_price`, `quantity`) and cart-level (`order_items`, `order_total`) variables under `order`, while `WhatsAppLinkGenerator::generateForCart()` only populates `product_name`, `product_price`, and `quantity` when `$itemCount === 1`. On multi-item carts (`$itemCount > 1`), templates referencing single-product variables failed with an opaque `Missing runtime value` error.
- **Fix (`app/Services/WhatsApp/WhatsAppLinkGenerator.php`):** Added an explicit guard in `generateForCart()` when `$itemCount > 1`: if the active `order` template contains `product_name`, `product_price`, or `quantity`, checkout fails safely with a clear Indonesian error directing the admin to use `{{order_items}}` and `{{order_total}}`, without inventing arbitrary aggregation semantics.

### `WA-TPL-AUD-003` — `HomeController` `general_contact` `allowPending` Mismatch
- **Root Cause:** `HomeController::resolveGeneralContactUrl()` called `$whatsAppLinkGenerator->generate('general_contact')` with default `allowPending = false`, while every variable in `WhatsAppVariableRegistry` (including `business_name` and `customer_name`) has `STATUS_PENDING_OQ011`. Meanwhile, `WhatsAppLinkGenerator::generate()` also read raw `config('whatsapp.business_name')` which defaulted to `'Laravel'` when `WHATSAPP_BUSINESS_NAME` was unset.
- **Fix (`app/Http/Controllers/Public/HomeController.php`, `app/Services/WhatsApp/WhatsAppLinkGenerator.php`):** Updated `HomeController` to pass `allowPending: true` (matching `CatalogController` and `CartController`), added structured `Log::warning()` (`REL-004`) when URL generation fails (while returning `null` to display `"WhatsApp segera tersedia"` cleanly), and aligned `WhatsAppLinkGenerator::resolveBusinessName()` with `HomeController`'s safe fallback when `business_name` is empty or `'Laravel'`.

---

## 2. Files Changed

- `app/Services/WhatsApp/TemplateRenderer.php` — Required vs. optional variable handling + whitespace normalization.
- `app/Services/WhatsApp/WhatsAppLinkGenerator.php` — Multi-item cart single-product-variable guard + `resolveBusinessName()`.
- `app/Http/Controllers/Public/HomeController.php` — `allowPending: true` on `general_contact` + `Log::warning()` on failure.
- `tests/Unit/TemplateRendererTest.php` — Updated required-variable failure test & added optional missing/`null`/empty regression tests.
- `tests/Feature/PublicLandingPageTest.php` — Added `general_contact` with `{{business_name}}` + omitted `{{customer_name}}` and missing-template fallback tests.
- `tests/Feature/PublicCartAndCheckoutTest.php` — Added omitted `customer_name` checkout test & multi-item cart single-product-variable rejection test.

*(No Blade views, CSS/JS assets, migrations, or Business Decision Register statuses were modified.)*

---

## 3. Variable Contract Before and After

| Context & Variable | Before (Runtime) | After (Runtime) |
|---|---|---|
| `customer_name` (all 4 contexts, `required: false`) | Failed with `Missing runtime value` if blank/omitted | Substitutes `''` cleanly and normalizes whitespace (`FR-010`) |
| `quantity` (`product_inquiry`, `availability_inquiry`, `required: false`) | Failed with `Missing runtime value` on `/products/{slug}` | Substitutes `''` cleanly when omitted |
| `product_name`, `product_price`, `quantity` (`order`, `$itemCount === 1`) | Populated from single cart item | Unchanged (backward compatible) |
| `product_name`, `product_price`, `quantity` (`order`, `$itemCount > 1`) | Failed with internal `Missing runtime value` error | Explicitly rejected with clear Indonesian `cart_error` (`WA-TPL-AUD-002`) |
| `business_name` (`general_contact` on `/`) | Rejected by `allowPending = false` | Permitted (`allowPending: true`) while `OQ-011` remains pending |

---

## 4. Tests and Evidence

Executed on **SQLite (`:memory:`)**:

- **PHP Syntax Lint (`php -l`):** `0` errors across all `6` modified PHP files.
- **Focused WhatsApp, Cart, & Public CTA Tests** (`TemplateRendererTest`, `WhatsAppLinkGeneratorTest`, `PublicLandingPageTest`, `PublicCatalogTest`, `PublicCartAndCheckoutTest`, `AdminWhatsAppManagementTest`):
  - Exit code `0` — `43` tests, `43` passed, `0` failed, `0` skipped, `276` assertions (`4,010 ms`).
- **Full PHPUnit Suite:**
  - Exit code `0` — `135` tests, `135` passed, `0` failed, `0` skipped, `811` assertions (`10,295 ms`).

---

## 5. Backward Compatibility Assessment

- Existing single-product `order` templates, multi-product `{{order_items}}` templates, `WhatsAppVariableRegistryTest`, and `TemplateValidatorTest` remain 100% compatible.
- `TemplateRendererTest::test_rejects_missing_values...` was updated to test missing **required** (`product_name`) rather than optional (`quantity`) variables, reflecting `WhatsAppVariableRegistry`'s actual `required` metadata.

---

## 6. Unresolved Business Decisions & Remaining Risks

- **Pending OQs:** `OQ-001` (official WhatsApp number), `OQ-005` (single vs. multiple numbers), `OQ-006` (production admin RBAC), `OQ-009` (multi-product cart confirmation), and `OQ-011` (final variable list & optional fallback wording such as `""` vs. `"Pelanggan"`) remain `PENDING BUSINESS CONFIRMATION`.
- **Phase B Scope (Deferred):** Non-technical Admin UX improvements (`WA-TPL-UX-001`–`005`, `WA-TPL-A11Y-001`, `WA-TPL-AUD-004`, `WA-TPL-AUD-005`) were intentionally excluded from Phase A.
- **MySQL 8.0+:** Not tested against a live MySQL instance (SQLite only).
