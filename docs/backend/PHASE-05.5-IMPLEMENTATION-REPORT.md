# Phase 05.5 — `WhatsAppLinkGenerator` Implementation Report
## Project: Dapoer Malika Banyuwangi

**Date:** 2026-12-07  
**Phase:** Phase 05.5 — `WhatsAppLinkGenerator`  
**Authoritative Baseline:** `SRS.md` (v1.1 `FR-005`, `FR-012`, `FR-018`, `BR-003`), `ADR-006`, `ADR-007`, `BUSINESS-DECISION-REGISTER.md` (v1.1), `MVP-DATABASE-SCOPE.md`, Phase 05.1–05.4 implementations & audits.

---

## 1. Files Created

1. `config/whatsapp.php` (reads `WHATSAPP_BUSINESS_NUMBER` with `null` default; never hardcoded)
2. `app/Services/WhatsApp/WhatsAppCustomerInput.php`
3. `app/Services/WhatsApp/WhatsAppProductSnapshot.php`
4. `app/Services/WhatsApp/WhatsAppProductProviderInterface.php`
5. `app/Services/WhatsApp/NullWhatsAppProductProvider.php`
6. `app/Services/WhatsApp/WhatsAppPhoneNormalizer.php`
7. `app/Services/WhatsApp/WhatsAppLinkResult.php`
8. `app/Services/WhatsApp/WhatsAppLinkGenerator.php`
9. `tests/Unit/WhatsAppLinkGeneratorTest.php`
10. `docs/backend/PHASE-05.5-IMPLEMENTATION-REPORT.md`

No `.env.example`, migrations, seeders, models, controllers, routes, or Phase 05.1–05.4 files were modified.

---

## 2. Service Contract & Result Object

- **`WhatsAppCustomerInput`** (`final readonly`): Accepts **only** browser-permitted inputs (`?int $productId`, `?int $quantity`, `?string $customerName`). Excludes price, total, phone number, and trusted-source flags at the type level.
- **`WhatsAppLinkResult`** (`final readonly`): `isSuccess`, `context`, `url`, `plainText`, `normalizedPhone`, `errors`, `metadata`.
- **`WhatsAppLinkGenerator::generate(string $context, WhatsAppCustomerInput $input = ..., bool $allowPending = false, bool $allowConditional = false): WhatsAppLinkResult`**:
  1. Validates `$context` via `WhatsAppVariableRegistry`.
  2. Reads and normalizes `config('whatsapp.business_number')` via `WhatsAppPhoneNormalizer` (E.164 digits `8..15` chars, no leading `0`, no `+`). Rejects missing/invalid numbers.
  3. Sanitizes `customerName` (strips control chars/newlines `[\x00-\x1F\x7F]+`, max 100 chars).
  4. For product-scoped contexts (`order`, `product_inquiry`, `availability_inquiry`), resolves authoritative product data via `WhatsAppProductProviderInterface` (`NullWhatsAppProductProvider` by default until `products` table is unblocked). Rejects missing, unpublished, or (for `order`) unavailable products without dummy data.
  5. Computes `order_total = priceIdr * quantity` strictly server-side (`BR-003`).
  6. Renders active template via `TemplateLifecycleService::renderActive(...)`.
  7. Encodes rendered plain text once via `rawurlencode()` into `https://wa.me/{phone}?text={encoded}`.

---

## 3. Provenance & Trust Boundary Enforced

- Browser input (`WhatsAppCustomerInput`) cannot supply `product_price`, `order_total`, `phone_number`, or `$trustedSources`.
- `WhatsAppLinkGenerator` is the server-side authority that queries `WhatsAppProductProviderInterface`, computes `order_total`, and only then supplies `'database_product'` / `'server_computed'` to `TemplateRenderer`.
- Because the `products` table is still blocked by `OQ-002`/`OQ-003`/`OQ-004`/`OQ-014`, `NullWhatsAppProductProvider` explicitly fails product-scoped requests with a structured error rather than inventing dummy prices.

---

## 4. Verification & Environment Limitations

| Check / Command | Exit Code | Result |
|---|---|---|
| `php -l` on all 9 new PHP files | `0` | No syntax errors detected. |
| `php artisan test --filter=WhatsAppLinkGeneratorTest` | `2` | **BLOCKED BY ENVIRONMENT** (`vendor/autoload.php` `is_readable() === false` in sandbox). |
| Isolated SQLite runtime verification (`task-460`) | `0` | `STANDALONE_LINK_GENERATOR_PASS` (verified missing phone, invalid `08...` phone, `+62 812-...` normalization, missing active template, Unicode/newline/`&`/`?`/`#` single-pass encoding, `NullWhatsAppProductProvider` rejection, server-side `order_total` calculation, and `customer_name` newline stripping). |

---

## 5. Risks & Pending Business Decisions

- **`OQ-001` / `OQ-005`:** Official WhatsApp number (and single vs. multi-number routing) remains pending; `WHATSAPP_BUSINESS_NUMBER` defaults to `null`.
- **`OQ-002`, `OQ-003`, `OQ-004`, `OQ-014`:** Block implementing the Eloquent `Product` provider replacing `NullWhatsAppProductProvider`.
- **`OQ-009` / `OQ-011`:** Block multi-item cart (`order_items`) and finalized variable wording.
- **`AUD-P43-001` / `AUD-P54-001`:** PHPUnit execution outside sandbox and `TemplateLifecycleService::delete()` TOCTOU fix remain pending.
