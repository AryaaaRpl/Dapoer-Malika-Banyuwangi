# WhatsApp Settings — Business Number Configuration Report

**Project:** Dapoer Malika Banyuwangi  
**Phase:** `FR-018` Implementation  
**Date:** 2026-12-08  
**Final Assessment:** **PASS WITH CONDITIONS** *(Configuration mechanism, normalization, persistence, and public integration are complete and verified; production use remains gated on `OQ-001`, `OQ-005`, `OQ-006`, `OQ-011`, and MySQL `8.0+` verification)*

---

## 1. Requirement Traceability

| Requirement | Implementation | Verification |
|---|---|---|
| **`FR-018` Admin Settings UI** (`Pengaturan WhatsApp`, `Nomor WhatsApp Bisnis`, fixed `+62` prefix, placeholder `81234567890`, status `Terkonfigurasi`/`Belum dikonfigurasi`) | `resources/views/pages/admin/whatsapp-settings/index.blade.php`, `WhatsAppSettingsController@index`, `WhatsAppSettingsController@update` | `AdminWhatsAppManagementTest`, Live Browser QA (`1280x800`) |
| **Backend Normalization & Validation** (`81234567890`, `081234567890`, `6281234567890`, `+6281234567890` -> `6281234567890`; reject invalid/empty/non-ID) | `WhatsAppPhoneNormalizer::normalizeIndonesian()`, `UpdateWhatsAppSettingsRequest` | `WhatsAppPhoneNormalizerTest`, `AdminWhatsAppManagementTest` |
| **Persistence (`whatsapp_settings`)** | `2026_12_06_000001_create_whatsapp_settings_table.php`, `WhatsAppSetting` model, `WhatsAppSettingsService::saveBusinessNumber()` | `AdminWhatsAppManagementTest` (singleton update, no duplicates) |
| **Public Integration (Single Source of Truth)** | `WhatsAppSettingsService`, `WhatsAppLinkGenerator`, `HomeController`, `CatalogController`, `CartController` | `AdminWhatsAppManagementTest::test_configured_db_whatsapp_number_drives_all_public_whatsapp_entrypoints`, `PublicLandingPageTest`, `PublicCatalogTest`, `PublicCartAndCheckoutTest`, Live Browser QA |
| **Security & Authz** (`auth` + `EnsureAdminAuthorized`, CSRF, fail-closed production) | `routes/web.php` (`admin.whatsapp-settings.*`), `EnsureAdminAuthorized`, `UpdateWhatsAppSettingsRequest` | `AdminWhatsAppManagementTest`, `AdminAuthenticationTest` |

---

## 2. Files Changed

### Created
- `database/migrations/2026_12_06_000001_create_whatsapp_settings_table.php` — `whatsapp_settings` table (`id`, `label`, `phone_number` `UNIQUE uq_whatsapp_settings_phone`, `timestamps`) aligned with `DATABASE-DESIGN.md` Section 2.2.
- `app/Models/WhatsAppSetting.php` — Eloquent model (`#[Fillable(['label', 'phone_number'])]`).
- `app/Services/WhatsApp/WhatsAppSettingsService.php` — Singleton DB reader/writer with fallback to `config('whatsapp.business_number')` only when `whatsapp_settings` is empty.
- `app/Http/Requests/Admin/UpdateWhatsAppSettingsRequest.php` — Server-side Form Request validation using `WhatsAppPhoneNormalizer::normalizeIndonesian()`.
- `tests/Unit/WhatsAppPhoneNormalizerTest.php` — Unit tests for Indonesian normalization and invalid input rejection.

### Modified
- `app/Services/WhatsApp/WhatsAppPhoneNormalizer.php` — Added `normalizeIndonesian()` and `toNationalInput()`, preserving strict E.164 `normalize()`.
- `app/Http/Controllers/Admin/WhatsAppSettingsController.php` — Added `update()` and wired `index()` to `WhatsAppSettingsService`.
- `routes/web.php` — Registered `PUT /admin/whatsapp-settings` (`admin.whatsapp-settings.update`).
- `resources/views/pages/admin/whatsapp-settings/index.blade.php` — Implemented `Pengaturan WhatsApp` form with `+62` prefix, `81234567890` placeholder, validation feedback, and `Terkonfigurasi` / `Belum dikonfigurasi` status.
- `app/Services/WhatsApp/WhatsAppLinkGenerator.php` — Switched from `config('whatsapp.business_number')` to `WhatsAppSettingsService::getConfiguredRawNumber()`.
- `app/Http/Controllers/Public/HomeController.php` — Switched to `WhatsAppSettingsService::isConfigured()`.
- `app/Http/Controllers/Public/CatalogController.php` — Switched to `WhatsAppSettingsService::isConfigured()`.
- `app/Http/Controllers/Public/CartController.php` — Switched to `WhatsAppSettingsService::isConfigured()`.
- `tests/Feature/AdminWhatsAppManagementTest.php` — Added settings persistence, authorization, validation, and public integration tests.

---

## 3. Number Normalization Policy

- **Canonical Storage Format:** Digits-only Indonesian E.164 without `+`, spaces, hyphens, or parentheses (e.g., `6281234567890`).
- **Accepted Input Formats (`WhatsAppPhoneNormalizer::normalizeIndonesian()`):**
  - `81234567890` -> `6281234567890`
  - `081234567890` -> `6281234567890`
  - `6281234567890` -> `6281234567890`
  - `+6281234567890` (and separators such as `+62 812-3456-7890`) -> `6281234567890`
- **Validation Policy (`^628[1-9][0-9]{7,11}$`):**
  - Requires Indonesian mobile numbering (`628` followed by `1–9` and `7–11` digits, totaling `11–15` canonical digits / `9–13` national digits after `+62`), consistent with E.164 max length (`15` digits, `FR-018`) and Indonesian mobile prefix rules.
  - Rejects empty input, alphabetic characters, unsupported country codes (`+60`, `+1`, etc.), `620...`, `7...`, and implausibly short/long numbers.

---

## 4. Database Persistence Behavior

- Uses the `whatsapp_settings` schema documented in `docs/database/DATABASE-DESIGN.md` Section 2.2 (`id`, `label`, `phone_number` `UNIQUE`, `created_at`, `updated_at`), as no `whatsapp_settings` migration existed previously.
- `WhatsAppSettingsService::saveBusinessNumber()` executes inside `DB::transaction()` with `lockForUpdate()` on the first record (`orderBy('id')`), updating the existing singleton row in place (preserving `label`) or creating it if none exists — preventing duplicate records.

---

## 5. Admin Authorization Verification

- All `admin.whatsapp-settings.*` routes sit inside `Route::middleware('auth')->middleware(EnsureAdminAuthorized::class)` with CSRF protection.
- Guests are redirected (`302`) to `/admin/login`; unauthorized authenticated users receive `HTTP 403`; non-`local` environments remain fail-closed (`403`) pending `OQ-006`.

---

## 6. Public Integration Coverage

- `WhatsAppSettingsService` is the single source of truth across:
  - General contact CTA (`HomeController`)
  - Product detail inquiry & availability inquiry (`CatalogController`, `WhatsAppLinkGenerator::generate()`)
  - Cart page CTA gating (`CartController`) and multi-product checkout handoff (`WhatsAppLinkGenerator::generateForCart()`)
- Zero hardcoded WhatsApp numbers exist in Blade, JavaScript, controllers, or config defaults. When unconfigured, no `wa.me` URLs are generated and public CTAs display unavailable states.

---

## 7. Test Execution Results

- **PHP Syntax Lint (`php -l`):** `0` errors across all `11` new/modified PHP files.
- **Full PHPUnit Suite (SQLite `:memory:`):** `129` tests, `129` passed, `0` failed, `0` skipped, `779` assertions (`11,689 ms`), exit code `0`.
  - Includes `WhatsAppPhoneNormalizerTest`, `AdminWhatsAppManagementTest`, `WhatsAppLinkGeneratorTest`, `PublicCartAndCheckoutTest`, `PublicCatalogTest`, `PublicLandingPageTest`, `AdminAuthenticationTest`, and `CatalogMigrationTest`.
- **Vite Production Build (`npm run build`):** Passed (`693 ms`).
- **Routes (`php artisan route:list --path=admin/whatsapp-settings`):** `3` routes registered (`index`, `update`, `validate`).

---

## 8. Browser Verification

Executed via headless Chromium on `http://127.0.0.1:8099` (`0` console errors, `0` failed network requests):

1. **Before Configuration:** `/` rendered `"WhatsApp segera tersedia"` with `0` `wa.me` links.
2. **Admin Settings UI:** Verified `"Pengaturan WhatsApp"`, `"Nomor WhatsApp Bisnis"`, fixed `+62` prefix, `81234567890` placeholder, and `"Belum dikonfigurasi"`.
3. **Validation & Persistence:** Submitting `"abc"` rendered the server validation error; submitting `"81234567890"` saved canonically (`6281234567890`), updated status to `"Terkonfigurasi"`, and persisted across page reload.
4. **Public Integration:** `/cart` (with item and empty) and `/products/qa-klepon` recognized the configured state (removing the unconfigured warning). *(Note: `/` continued showing `"WhatsApp segera tersedia"` in the local SQLite instance because `whatsapp_template_contexts` / `whatsapp_templates` were empty in that DB; full `wa.me` link generation with seeded templates is verified in `AdminWhatsAppManagementTest`.)*
5. **Cleanup:** The temporary `6281234567890` test row was removed from `database/database.sqlite` afterward so `OQ-001` remains unconfigured.

---

## 9. Remaining Business Blockers

- **`OQ-001` (P0):** Official business WhatsApp number remains `PENDING BUSINESS CONFIRMATION`.
- **`OQ-005` (P1):** Single vs. multiple WhatsApp numbers remains `PENDING BUSINESS CONFIRMATION` (current schema implements the documented single-number baseline).
- **`OQ-006` (P1):** Production admin authorization/RBAC remains `PENDING BUSINESS CONFIRMATION`.
- **`OQ-011` (P2):** Final WhatsApp template wording/variables remain `PENDING BUSINESS CONFIRMATION`.

---

## 10. MySQL Limitations

All automated tests (`129/129`) and browser checks ran against **SQLite**. MySQL `8.0+` InnoDB `FOR UPDATE` locking on `whatsapp_settings` and generated virtual columns on related tables were **not** tested against a live MySQL instance.

---

## 11. Final Assessment

**PASS WITH CONDITIONS** — `FR-018` WhatsApp Business Number configuration, Indonesian normalization, `whatsapp_settings` persistence, and public integration are complete and verified (`129/129` PHPUnit tests passing), with production launch conditioned on `OQ-001`, `OQ-005`, `OQ-006`, `OQ-011`, and MySQL `8.0+` verification.
