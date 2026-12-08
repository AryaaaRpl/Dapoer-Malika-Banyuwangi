# WhatsApp Settings — Independent Implementation Audit

**Project:** Dapoer Malika Banyuwangi  
**Reference:** [`WHATSAPP-SETTINGS-IMPLEMENTATION-REPORT.md`](file:///c:/Users/Aryaaa/Downloads/Dapoer-Malika-Banyuwangi/docs/backend/WHATSAPP-SETTINGS-IMPLEMENTATION-REPORT.md)  
**Mode:** STRICT READ-ONLY  
**Date:** 2026-12-08  
**Final Verdict:** **PASS WITH CONDITIONS**

---

## 1. Files Inspected

- `database/migrations/2026_12_06_000001_create_whatsapp_settings_table.php`
- `app/Models/WhatsAppSetting.php`
- `app/Services/WhatsApp/WhatsAppSettingsService.php`
- `app/Services/WhatsApp/WhatsAppPhoneNormalizer.php`
- `app/Services/WhatsApp/WhatsAppLinkGenerator.php`
- `app/Http/Requests/Admin/UpdateWhatsAppSettingsRequest.php`
- `app/Http/Controllers/Admin/WhatsAppSettingsController.php`
- `app/Http/Controllers/Public/HomeController.php`
- `app/Http/Controllers/Public/CatalogController.php`
- `app/Http/Controllers/Public/CartController.php`
- `routes/web.php`
- `resources/views/pages/admin/whatsapp-settings/index.blade.php`
- `config/whatsapp.php`
- `tests/Unit/WhatsAppPhoneNormalizerTest.php`, `tests/Unit/WhatsAppLinkGeneratorTest.php`, `tests/Feature/AdminWhatsAppManagementTest.php`, `tests/Feature/CatalogMigrationTest.php`

---

## 2. Singleton Integrity Assessment

- **Schema (`2026_12_06_000001_create_whatsapp_settings_table.php:14-19`):** Defines `id` (auto-increment PK), `label` (`VARCHAR(100)` default `'Utama'`), `phone_number` (`VARCHAR(20)`, `UNIQUE uq_whatsapp_settings_phone`), and `timestamps()`.
- **Update Path (`WhatsAppSettingsService::saveBusinessNumber()` lines `68–82`):**
  - When at least 1 row already exists: `WhatsAppSetting::query()->orderBy('id')->lockForUpdate()->first()` locks that row inside `DB::transaction()`, updates `phone_number` in place, and preserves `label` and `id`.
  - **Empty-Table Concurrency Gap (`WA-SET-AUD-001` — Medium):** When `whatsapp_settings` is **empty**, `SELECT ... ORDER BY id LIMIT 1 FOR UPDATE` returns `0` rows. Because no row exists to lock and `uq_whatsapp_settings_phone` only constrains `phone_number` uniqueness (not single-row cardinality), two concurrent first-time initialization requests with **different** phone numbers can both observe `$existing === null` and both `INSERT` a row, creating 2 rows in `whatsapp_settings`. Subsequent calls to `orderBy('id')->first()` would only read/update the first row, leaving the second row orphaned.
  - **MySQL 8+ vs. SQLite:** SQLite serializes write transactions at the database file level and ignores `FOR UPDATE` syntax, whereas MySQL 8+ InnoDB uses row-level locking (`FOR UPDATE` on an empty scan does not prevent two distinct-key `INSERT`s). Therefore, SQLite tests cannot validate MySQL empty-table concurrency.

---

## 3. Migration Compatibility Assessment

- **Current Migration Order (`php artisan migrate:status`):**
  - `2026_12_06_000001_create_whatsapp_settings_table` runs chronologically before `2026_12_07_000001..000006`, keeping `CatalogMigrationTest` (`migrate:rollback --step=4`) intact on fresh databases.
  - `whatsapp_settings` has no foreign-key dependencies on any other table, so existing databases that already applied `2026_12_07_*` (`Batch [1]`) can safely apply `2026_12_06_000001` (`Batch [2]`) via `php artisan migrate`.
- **Audit Note (`WA-SET-AUD-002` — Informational):** Prior to completion, `2026_12_08_000001` was briefly migrated on the local SQLite database, rolled back (`--step=1`), and renamed to `2026_12_06_000001`. In the current repository state, no environment retains `2026_12_08_000001` and all `10/10` migrations show `[Ran]`.

---

## 4. Normalization Assessment

- **`WhatsAppPhoneNormalizer::normalizeIndonesian()` (`lines 53–95`):**
  - Accepts `81234567890`, `081234567890`, `6281234567890`, `+6281234567890`, and separator formatting (`+62 812-3456-7890`), normalizing all to canonical `6281234567890`.
  - Rejects `null`, empty/whitespace, alphabetic characters, non-`+62` country codes (`+60...`, `60...`, `+1...`), `620...`, `7...`, `< 11` canonical digits, and `> 15` canonical digits.
  - Server-side `UpdateWhatsAppSettingsRequest` validates independently of HTML attributes (`inputmode="numeric"`, `maxlength="32"`, `required`).
- **Policy Scope (`WA-SET-AUD-003` — Informational):** `^628[1-9][0-9]{7,11}$` restricts input to Indonesian mobile prefixes (`081`–`089` / `6281`–`6289`), intentionally rejecting Indonesian landlines (`021...`) or toll-free numbers (`080...`).

---

## 5. Public Integration Traceability

Full-codebase search across `app/`, `resources/`, and `config/` confirms:

- **Hardcoded Numbers / `api.whatsapp.com`:** `0` occurrences.
- **`wa.me` Construction:** Exclusively in `WhatsAppLinkGenerator.php:272` (`https://wa.me/{$normalizedPhone}?text={$encodedMessage}`).
- **Direct `config('whatsapp.business_number')` Access:** Exclusively in `WhatsAppSettingsService.php:38` (fallback only when `whatsapp_settings` has no row).
- **Entry Points Using `WhatsAppSettingsService`:**
  - `HomeController` (general contact CTA)
  - `CatalogController` (product detail & availability inquiry)
  - `CartController` (cart checkout gating)
  - `WhatsAppLinkGenerator` (`generate()` & `generateForCart()`)
- **Unconfigured Behavior:** Returns `null` / `false`, hides or disables WhatsApp CTAs, and never generates a fallback `wa.me` link.

---

## 6. Authorization Assessment

- `routes/web.php:103-108` places `admin.whatsapp-settings.index`, `admin.whatsapp-settings.update`, and `admin.whatsapp-settings.validate` inside `Route::middleware('auth')->middleware(EnsureAdminAuthorized::class)` with CSRF protection.
- Production (`APP_ENV=production`) remains fail-closed (`HTTP 403`) until `OQ-006` is resolved.

---

## 7. Test Results

Executed on **SQLite (`:memory:`)**:

- **Focused WhatsApp Tests** (`WhatsAppPhoneNormalizerTest`, `WhatsAppLinkGeneratorTest`, `AdminWhatsAppManagementTest`):
  - Exit code `0` — `15` tests, `15` passed, `0` failed, `0` skipped, `124` assertions (`2,430 ms`).
- **Full PHPUnit Suite:**
  - Exit code `0` — `129` tests, `129` passed, `0` failed, `0` skipped, `779` assertions (`10,044 ms`).

---

## 8. Findings and Severity

| Finding ID | Severity | Description & Affected Location | Recommendation |
|---|---|---|---|
| `WA-SET-AUD-001` | **Medium** | **Empty-Table Singleton Race Condition (`WhatsAppSettingsService.php:68-82`, `2026_12_06_000001_create_whatsapp_settings_table.php:14-19`):** `lockForUpdate()->first()` locks 0 rows on an empty table, and `uq_whatsapp_settings_phone` only constrains `phone_number`, allowing two concurrent first-time saves with different numbers to insert 2 rows. | Enforce singleton cardinality at the DB level (e.g., fixed `id = 1` via `upsert`/`firstOrCreate` or a `singleton_key TINYINT DEFAULT 1 UNIQUE` column) before production concurrency. |
| `WA-SET-AUD-002` | **Informational** | **Migration History Note (`2026_12_06_000001`):** Migration was cleanly reordered before `2026_12_07_*` locally via rollback + rename; fresh and existing DBs both migrate cleanly. | Keep timestamp `2026_12_06_000001` unchanged going forward. |
| `WA-SET-AUD-003` | **Informational** | **Indonesian Mobile-Only Policy (`WhatsAppPhoneNormalizer.php:90`):** `^628[1-9][0-9]{7,11}$` rejects Indonesian landline (`021...`) numbers. | Confirm with Business Owner if landline WhatsApp Business numbers ever need support. |

---

## 9. Final Verdict

**PASS WITH CONDITIONS**

The `FR-018` WhatsApp Business Number implementation is secure, cleanly integrated across all public entry points, and passes all `129` PHPUnit tests on SQLite. Production readiness is conditioned on resolving `WA-SET-AUD-001` (DB-enforced singleton constraint for empty-table concurrency), resolving `OQ-001`/`OQ-005`/`OQ-006`/`OQ-011`, and verifying MySQL `8.0+` behavior.
