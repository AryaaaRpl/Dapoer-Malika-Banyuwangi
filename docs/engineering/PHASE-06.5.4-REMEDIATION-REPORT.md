# PHASE 06.5.4 — ARCHITECTURE & BACKEND CONTRACT CONSISTENCY REPORT

**Project:** Dapoer Malika Banyuwangi  
**Date:** 2026-12-07  
**Mode:** Documentation Only (Zero application code, migrations, models, controllers, routes, tests, or runtime changes)  
**Verdict:** **PASS WITH CONDITIONS**

---

## 1. Findings Addressed

This phase remediated the remaining Medium-severity findings from `docs/audits/PHASE-06.5.1-INDEPENDENT-DOCUMENTATION-AUDIT.md`:
1. **`AUD-P65-004` (Medium) — Cross-Document Architecture & Database Drift:** Synchronized `SYSTEM-ARCHITECTURE.md` (`§§5.3, 5.5, 9`), `DATABASE-DESIGN.md` (`§8`), and `BUSINESS-DECISION-REGISTER.md` (`§6`) with the Phase 06.5–06.5.3 Engineering Baseline (`DATA-DICTIONARY.md` `§5` was already synchronized in Phase 06.5.2).
2. **`AUD-P65-005` (Medium) — Multi-Product Cart Incompatibility with Existing WhatsApp Backend Contracts:** Inspected all existing WhatsApp backend classes and documented a non-breaking multi-product cart orchestration contract (`SYSTEM-ARCHITECTURE.md` `§6.1`) preserving single-product DTOs and the Phase 05.3 `trustedSources` financial provenance boundary.

---

## 2. Documents & Source Code Inspected & Modified

### Inspected (Documentation)
- `docs/audits/PHASE-06.5.1-INDEPENDENT-DOCUMENTATION-AUDIT.md`
- `docs/engineering/PHASE-06.5.2-REMEDIATION-REPORT.md`, `PHASE-06.5.3-REMEDIATION-REPORT.md`
- `docs/requirements/SRS.md` (`v1.2`), `SRS-CHANGELOG.md`, `BUSINESS-DECISION-REGISTER.md` (`v1.2`)
- `docs/architecture/SYSTEM-ARCHITECTURE.md` (`v1.1`), `ADR-008`–`ADR-011`
- `docs/database/MVP-DATABASE-SCOPE.md`, `DATABASE-DESIGN.md`, `ERD.md`, `DATA-DICTIONARY.md`, `DATABASE-DECISION-LOG.md`

### Inspected (PHP Source — Read-Only)
- `app/Services/WhatsApp/WhatsAppCustomerInput.php`
- `app/Services/WhatsApp/WhatsAppProductSnapshot.php`
- `app/Services/WhatsApp/WhatsAppProductProviderInterface.php`
- `app/Services/WhatsApp/NullWhatsAppProductProvider.php`
- `app/Services/WhatsApp/WhatsAppLinkGenerator.php`
- `app/Services/WhatsApp/WhatsAppLinkResult.php`
- `app/Services/WhatsApp/WhatsAppVariableRegistry.php`
- `app/Services/WhatsApp/TemplateRenderer.php`
- `app/Services/WhatsApp/TemplateLifecycleService.php`

### Modified (Documentation Only)
- `docs/architecture/SYSTEM-ARCHITECTURE.md` (`§§5.3, 5.5, 6.1 [Added], 9`)
- `docs/database/DATABASE-DESIGN.md` (`§8`)
- `docs/requirements/BUSINESS-DECISION-REGISTER.md` (`§6`)

### Created
- `docs/engineering/PHASE-06.5.4-REMEDIATION-REPORT.md` (this report)

---

## 3. Cross-Document Consistency Matrix

| Topic | Implementation / Governance Status | Synchronized Across |
|---|---|---|
| 1. Seven proposed MVP tables (`users`, `whatsapp_settings`, `whatsapp_template_contexts`, `whatsapp_templates`, `categories`, `products`, `product_images`) | `users` & WhatsApp tables implemented (Phase 04.3); `categories`, `products`, `product_images`, `whatsapp_settings` **Proposed / Not Implemented** | `MVP-DATABASE-SCOPE.md`, `DATABASE-DESIGN.md`, `ERD.md`, `DATA-DICTIONARY.md`, `BUSINESS-DECISION-REGISTER.md` |
| 2. Gallery semantics & primary-image invariants | **Proposed** (`ADR-008`, `FR-015`, `OQ-002` pending) | `SRS.md`, `ADR-008`, `SYSTEM-ARCHITECTURE.md`, `DATABASE-DESIGN.md` |
| 3. Product lifecycle & category activation semantics | **Proposed** (`ADR-010`, `FR-014`, `FR-019`, `OQ-004`/`OQ-014` pending) | `SRS.md`, `ADR-010`, `SYSTEM-ARCHITECTURE.md`, `DATABASE-DESIGN.md`, `DATA-DICTIONARY.md` |
| 4. Session-based multi-product cart (no DB cart/order tables) | **Proposed** (`ADR-009`, `FR-020`, `OQ-009` pending) | `SRS.md`, `ADR-009`, `SYSTEM-ARCHITECTURE.md`, `MVP-DATABASE-SCOPE.md`, `ERD.md` |
| 5. Canonical public visibility predicate | **Proposed** (`is_published=1`, `is_available=1`, `archived_at IS NULL`, `deleted_at IS NULL`, `categories.is_active=1`) | `SRS.md`, `ADR-010`, `SYSTEM-ARCHITECTURE.md`, `DATABASE-DESIGN.md` |
| 6. Server-derived prices & totals | **Confirmed Rule** (`BR-003`) & **Implemented** for single-product in `WhatsAppLinkGenerator` | `SRS.md`, `SYSTEM-ARCHITECTURE.md`, `WhatsAppLinkGenerator.php` |
| 7. WhatsApp Click-to-Chat & manual payment | **Confirmed** (`BR-001`, `EXT-001`, `ADR-006`) | `SRS.md`, `ADR-006`, `SYSTEM-ARCHITECTURE.md` |
| 8. Admin authorization boundary (`/admin` HTTP `403` until `OQ-006` resolved) | **Implemented with Conditions** (`Phase 06.4.1` remediation) | `SRS.md`, `SYSTEM-ARCHITECTURE.md`, `DATABASE-DESIGN.md`, `BUSINESS-DECISION-REGISTER.md` |
| 9. MySQL production candidate & SQLite testing limitations | **Proposed / Unverified on live MySQL** (`OQ-008` pending) | `ADR-003`, `SYSTEM-ARCHITECTURE.md`, `DATABASE-DESIGN.md`, `DATABASE-DECISION-LOG.md` |
| 10. Existing backend components vs. proposed future contracts | **Implemented** (single-product + templates) vs. **Proposed** (multi-product cart) | `SYSTEM-ARCHITECTURE.md` `§6.1`, `BUSINESS-DECISION-REGISTER.md` `§6` |

---

## 4. Existing Backend Contract Findings (Source-Verified)

- **`WhatsAppCustomerInput`:** Immutable DTO holding only `?int $productId`, `?int $quantity`, `?string $customerName`.
- **`WhatsAppProductSnapshot`:** Immutable DTO holding `int $id`, `string $name`, `int $priceIdr`, `bool $isAvailable`, `bool $isPublished`.
- **`WhatsAppProductProviderInterface` / `NullWhatsAppProductProvider`:** Single-item lookup `findPublishedById(int $productId): ?WhatsAppProductSnapshot` (currently returns `null`).
- **`WhatsAppLinkGenerator`:** Validates context & business phone, resolves single product via `resolveProductRuntimeData()`, computes `$product->priceIdr * $quantity` with `intdiv(PHP_INT_MAX, $product->priceIdr)` overflow guard, and passes `$trustedSources` (`database_product`, `server_computed`) to `TemplateLifecycleService::renderActive()`. Returns `WhatsAppLinkResult`.
- **`WhatsAppVariableRegistry` & `TemplateRenderer`:** Already register `order_items` (`formatted_list`, `server_computed`, `conditional_pending_oq009_oq011`) and `order_total` (`formatted_currency`, `server_computed`, `preliminary_pending_oq011`), rendering `{{variable_name}}` tokens via single-pass `strtr()` without `eval()` or Blade compilation.

---

## 5. Proposed Multi-Product Contract (`AUD-P65-005`)

- **Browser Input Contract:** Accepts only `product_id`, positive integer `quantity` (`>= 1`, bounded per `OQ-016`), and optional `customer_name` (plus HTTP session cart state). Never accepts unit prices, subtotals, grand totals, discounts, `trustedSources` flags, or the business WhatsApp number.
- **Server-Side Orchestration (`CartWhatsAppCheckoutService` — Proposed):**
  1. Reads cart lines (`product_id`, `quantity`) from the Laravel HTTP session.
  2. Validates product IDs and quantities.
  3. Batch-loads products + categories from DB (`findPubliclyVisibleByIds(array $ids)`).
  4. Filters against the canonical public visibility predicate (`is_published = true`, `is_available = true`, `archived_at IS NULL`, `deleted_at IS NULL`, `categories.is_active = true`).
  5. Derives current unit prices from DB snapshots.
  6. Calculates line subtotals and grand total server-side with `intdiv` integer overflow protection.
  7. Builds a trusted product snapshot collection and formatted `order_items` + `order_total`.
  8. Resolves the `order` template context.
  9. Renders via `TemplateLifecycleService` / `TemplateRenderer` (strict placeholder allowlist, no `eval()`/Blade).
  10. Generates `https://wa.me/{phone}?text={encoded}` using the configured business number.
  11. Rejects checkout if the cart is empty or any cart line is invalid/ineligible.

---

## 6. Compatibility & Migration Strategy

- **Non-Breaking Evolution:** Keep `WhatsAppCustomerInput` and `WhatsAppLinkGenerator::generate()` intact for `general_contact`, `product_inquiry`, `availability_inquiry`, and single-product compatibility.
- **Dedicated Cart Service:** Introduce `CartWhatsAppCheckoutService` alongside a batch provider contract (`findPubliclyVisibleByIds()`) rather than overloading `WhatsAppCustomerInput` with unrelated multi-item structures.
- **Reuse Safe Rendering:** Reuse `TemplateLifecycleService::renderActive()`, `TemplateRenderer`, `WhatsAppVariableRegistry` (`order_items`, `order_total`), and `WhatsAppPhoneNormalizer`.

---

## 7. Security & Financial Provenance Boundaries

- **`trustedSources` Provenance (Phase 05.3 Boundary):** `TemplateRenderer` treats `$trustedSources` as **caller attestation**, not cryptographic or automatic provenance. Only the server-side orchestration services (`WhatsAppLinkGenerator` and the proposed `CartWhatsAppCheckoutService`) may construct `$trustedSources` (`database_product`, `server_computed`), and only directly from DB-backed product snapshots—never from browser flags or request payloads.

---

## 8. Remaining Conditions

- Unresolved `OQ-*` items remain `PENDING BUSINESS CONFIRMATION` in `BUSINESS-DECISION-REGISTER.md`.
- `/admin` remains HTTP `403` (`EnsureAdminAuthorized`) until `OQ-006` is resolved.
- Live MySQL 8.0+ compatibility (`active_context_id`, `active_slug`, `primary_product_id`, `FOR UPDATE`) and PHPUnit CLI execution outside the Windows sandbox remain pending.

---

## 9. Verdict

**PASS WITH CONDITIONS**

`AUD-P65-004` and `AUD-P65-005` are fully resolved in documentation with zero implementation files modified. The specification is ready for Phase 06.6 database engineering once Business Owner confirmations (or explicit sponsor authorization) are provided.
