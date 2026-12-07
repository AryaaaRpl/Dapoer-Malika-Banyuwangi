# Phase 04.3 — Targeted Remediation Report (`AUD-P43-002`)
## Project: Dapoer Malika Banyuwangi

**Date:** 2026-12-07  
**Audit Baseline:** `docs/audits/PHASE-04.3-IMPLEMENTATION-AUDIT.md`  
**Phase:** Phase 04.3 — Targeted Remediation  

---

## 1. Original Finding

- **Finding ID:** `AUD-P43-002` (Severity: `Low`)
- **Summary:** `WhatsAppTemplateContextSeeder` used `updateOrInsert()` with `'created_at' => $now` included in the update values array, overwriting the original `created_at` timestamp on repeated executions.

---

## 2. Root Cause

In `database/seeders/WhatsAppTemplateContextSeeder.php` (lines 25–32 prior to fix), `DB::table('whatsapp_template_contexts')->updateOrInsert(['context_key' => ...], ['name' => ..., 'updated_at' => $now, 'created_at' => $now])` passed `created_at` in the second argument (`$values`), which Laravel applies to **both** `INSERT` and `UPDATE` operations.

---

## 3. Selected Remediation & File Changed

- **Exact File Changed:** `database/seeders/WhatsAppTemplateContextSeeder.php`
- **Selected Pattern:** Replaced the `foreach` + `updateOrInsert()` loop with a single `DB::table('whatsapp_template_contexts')->upsert($rows, ['context_key'], ['name', 'updated_at'])` call.
- **Before vs. After Behavior:**
  - *Before:* Repeated seeder runs preserved `id` and `context_key`, but overwrote `created_at` on existing rows.
  - *After:* New/missing contexts receive both `created_at` and `updated_at`; existing contexts matched on `context_key` (`uq_wa_contexts_key`) update only `name` and `updated_at`, preserving original `id` and `created_at`.

---

## 4. Verification Commands & Exit Codes (Isolated SQLite Database)

| Step / Command | Exit Code | Observed Result |
|---|---|---|
| `php artisan migrate --no-interaction` | `0` | Migrated isolated temporary SQLite DB cleanly. |
| `php artisan db:seed --class=WhatsAppTemplateContextSeeder --no-interaction` (Run 1) | `0` | Seeded 4 contexts (`id=1..4`), `created_at = 2026-12-07 10:43:29`, `updated_at = 2026-12-07 10:43:29`. |
| `php artisan db:seed --class=WhatsAppTemplateContextSeeder --no-interaction` (Run 2, +2s) | `0` | Row count remained `4`; all `id=1..4` and `created_at = 2026-12-07 10:43:29` **unchanged**; `updated_at = 2026-12-07 10:43:33`. |
| `php artisan db:seed --class=WhatsAppTemplateContextSeeder --no-interaction` (Run 3, after deleting `general_contact`) | `0` | Row count restored to `4`; existing 3 rows kept `created_at = 2026-12-07 10:43:29`; re-created `general_contact` received fresh `created_at = 2026-12-07 10:43:37` and `updated_at = 2026-12-07 10:43:37`. |
| `php artisan test` | `2` | Blocked by existing environmental issue (`AUD-P43-001`: `Cannot open bootstrap script "...\vendor/autoload.php"`). |

---

## 5. Test Limitations & Remaining Findings

- **Test Limitations:**
  - `php artisan test` remains **BLOCKED BY ENVIRONMENT** (`AUD-P43-001`: `is_readable('vendor/autoload.php') === false` inside sandbox).
  - MySQL `8.0+` execution (`upsert` -> `ON DUPLICATE KEY UPDATE`) was **NOT EXECUTED** locally (`AUD-P43-003`).
- **Remaining Findings:**
  - `AUD-P43-002`: **RESOLVED**.
  - `AUD-P43-001` (Medium — Environmental PHPUnit readability) and `AUD-P43-003` (Informational — MySQL integration & Git init) remain open as environmental/operational items.
