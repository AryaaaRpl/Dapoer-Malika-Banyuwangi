# WA-SET-AUD-001 Remediation Report — WhatsApp Settings Singleton Integrity

**Project:** Dapoer Malika Banyuwangi  
**Finding Remediated:** `WA-SET-AUD-001` (Medium — Empty-Table Singleton Race Condition)  
**Reference Audit:** [`WHATSAPP-SETTINGS-INDEPENDENT-AUDIT.md`](file:///c:/Users/Aryaaa/Downloads/Dapoer-Malika-Banyuwangi/docs/audits/WHATSAPP-SETTINGS-INDEPENDENT-AUDIT.md)  
**Date:** 2026-12-08  
**Final Status:** **REMEDIATED (SQLite Verified; MySQL 8.0+ Pending Staging Verification)**

---

## 1. Root Cause

Previously, `whatsapp_settings` had a unique constraint only on `phone_number` (`uq_whatsapp_settings_phone`), and `WhatsAppSettingsService::saveBusinessNumber()` relied solely on `WhatsAppSetting::query()->orderBy('id')->lockForUpdate()->first()` inside `DB::transaction()`. When `whatsapp_settings` was empty, `lockForUpdate()->first()` returned `0` rows (locking nothing in MySQL InnoDB), allowing two concurrent first-time saves with different phone numbers to both pass `$existing === null` and insert two separate rows.

---

## 2. Schema and Service Changes

### Additive Schema Change
- **New Migration:** `database/migrations/2026_12_06_000002_add_singleton_key_to_whatsapp_settings_table.php`
  - Fails explicitly (`RuntimeException`) if `whatsapp_settings` contains `> 1` existing row (never silently discarding data).
  - Adds `setting_key` (`VARCHAR(32) DEFAULT 'primary'`) after `id`.
  - Populates `setting_key = 'primary'` for any existing single row while preserving `phone_number` and `label`.
  - Adds `UNIQUE(setting_key)` (`uq_whatsapp_settings_singleton_key`), enforcing at most one `'primary'` settings record at the database level.

### Model & Service Changes
- **`app/Models/WhatsAppSetting.php`:** Added `public const SINGLETON_KEY = 'primary'` and included `'setting_key'` in `#[Fillable]`.
- **`app/Services/WhatsApp/WhatsAppSettingsService.php`:**
  - `currentRecord()` queries explicitly by `setting_key = WhatsAppSetting::SINGLETON_KEY`.
  - `saveBusinessNumber()` executes inside `DB::transaction()`:
    1. Attempts `where('setting_key', 'primary')->lockForUpdate()->first()`. If found, updates `phone_number` in place (preserving `id` and `label`).
    2. If not found (empty table), performs atomic `DB::table('whatsapp_settings')->insertOrIgnore([...])` with `setting_key = 'primary'`.
    3. If `insertOrIgnore()` returns `0` (meaning a concurrent transaction inserted `'primary'` first), it locks the winning `'primary'` row via `lockForUpdate()->firstOrFail()` and updates `phone_number`.

---

## 3. Migration Safety Assessment

- **Additive & Non-Destructive:** Existing migration `2026_12_06_000001_create_whatsapp_settings_table.php` was not modified or renamed.
- **Chronological Ordering:** `2026_12_06_000002` runs before `2026_12_07_*`, preserving `CatalogMigrationTest` (`migrate:rollback --step=4`).
- **Existing Data Protection:** Single-row upgrades preserve `phone_number`, `label`, and timestamps; multi-row tables abort explicitly with `RuntimeException`.

---

## 4. Tests and Exact Results

Added to `tests/Feature/AdminWhatsAppManagementTest.php`:
- `test_whatsapp_settings_enforces_database_singleton_key_and_preserves_label_on_repeated_saves`: Verifies `setting_key = 'primary'`, repeated updates preserve `id` and custom `label`, and direct duplicate `'primary'` insertion throws `QueryException`.
- `test_singleton_key_migration_preserves_single_existing_row_and_rejects_multiple_rows`: Verifies `2026_12_06_000002` upgrades a single existing row safely without data loss and throws `RuntimeException` if `> 1` rows exist.

### Verification Commands & Results (SQLite `:memory:`)
- **PHP Syntax Lint (`php -l`):** `0` errors across all 4 changed PHP files.
- **Focused WhatsApp Tests** (`WhatsAppPhoneNormalizerTest`, `WhatsAppLinkGeneratorTest`, `AdminWhatsAppManagementTest`):
  - Exit code `0` — `17` tests, `17` passed, `0` failed, `0` skipped, `136` assertions (`1,836 ms`).
- **Full PHPUnit Suite:**
  - Exit code `0` — `131` tests, `131` passed, `0` failed, `0` skipped, `791` assertions (`10,145 ms`).
- **Migration Status (`php artisan migrate:status`):** All `11/11` migrations `[Ran]`.

---

## 5. Remaining Limitations & MySQL Verification Status

- **MySQL 8.0+ Concurrency Unverified:** All automated tests ran on SQLite. While `uq_whatsapp_settings_singleton_key` + `insertOrIgnore()` + `lockForUpdate()` is designed for MySQL 8.0+ InnoDB concurrency, actual multi-connection InnoDB contention and `insertOrIgnore()` gap/unique-key behavior remain **unverified** until executed against a live MySQL `8.0+` staging database.
- **Pending Business Decisions:** `OQ-001`, `OQ-005`, `OQ-006`, and `OQ-011` remain unchanged (`PENDING BUSINESS CONFIRMATION`).
