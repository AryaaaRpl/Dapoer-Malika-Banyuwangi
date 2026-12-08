# Phase C.4 — Security & Database Compatibility Discovery

**Project:** Dapoer Malika Banyuwangi  
**Phase:** C.4 — Read-Only Technical Discovery  
**Date:** 2026-12-08  
**Mode:** Strictly Read-Only  

---

## 1. Executive Summary

- **Security Posture (Verified):** Admin authorization (`EnsureAdminAuthorized`), authentication (`AuthController` + `LoginRequest` rate limiting + session regeneration), CSRF protection, `json` session serialization, `http_only` + `same_site=lax` cookies, mass-assignment protections, and server-side price/total derivation are cleanly implemented and fail-closed.
- **Database Compatibility (Unverified Risk):** Although PHP `8.5.13` includes `pdo_mysql`, **no local MySQL, MariaDB, or Docker binary is installed** in the workspace environment, and all `144` automated tests run on **SQLite**. Three migrations use MySQL-sensitive `virtualAs(...)` generated columns with `UNIQUE` indexes, and five services rely on `lockForUpdate()` / `insertOrIgnore()` whose InnoDB locking behavior has not yet been verified against a live MySQL 8+ server.

---

## 2. Findings (Verified Defects vs. Unverified Risks)

### `WA-C4-001` — Concurrent Duplicate Template Name in `store()` Lacks `QueryException` Guard *(Verified Defect)*
- **Severity:** **Low**
- **Location:** `app/Http/Controllers/Admin/WhatsAppTemplateController.php:105-136`, `app/Http/Requests/Admin/StoreWhatsAppTemplateRequest.php:31`
- **Detail:** `store()` relies on `Rule::unique('whatsapp_templates', 'name')` before entering `DB::transaction()`. Unlike `TemplateLifecycleService::activate()` and `delete()`, `store()` does not catch `QueryException` if two concurrent submissions race past validation and hit `uq_wa_templates_context_name`.

### `WA-C4-002` — MySQL 8+ InnoDB Compatibility Unverified in Runtime Execution *(Unverified Risk)*
- **Severity:** **Medium** (Production Blocker until verified on staging MySQL 8+)
- **Location:** `database/migrations/2026_12_07_000002_create_whatsapp_templates_table.php:22-29`, `2026_12_07_000004_create_products_table.php:21-35`, `2026_12_07_000005_create_product_images_table.php:24-32`, `config/database.php:47-65`
- **Detail:** All tests run on SQLite. Three generated virtual columns (`active_context_id`, `active_slug`, `primary_product_id`) with secondary `UNIQUE` indexes and `lockForUpdate()` transactions across 5 services (`TemplateLifecycleService`, `WhatsAppTemplateController`, `WhatsAppSettingsService`, `ProductImageService`, `ProductLifecycleService`) require live MySQL 8+ InnoDB verification.

### `WA-C4-003` — `insertOrIgnore()` Semantics in MySQL *(Unverified Risk / Low)*
- **Severity:** **Low**
- **Location:** `app/Services/WhatsApp/WhatsAppSettingsService.php:84-96`, `app/Services/Catalog/ProductImageService.php:302`
- **Detail:** MySQL `INSERT IGNORE` suppresses all constraint errors, not only the target unique key. In `WhatsAppSettingsService::saveBusinessNumber()`, if another constraint failed (e.g., duplicate `phone_number` on a non-`primary` row), `insertOrIgnore()` would return `0` and `where('setting_key', 'primary')->firstOrFail()` would throw `ModelNotFoundException`. Mitigated in normal operation by `uq_whatsapp_settings_singleton_key` and single-key enforcement.

### `WA-C4-004` — Production Cookie & Admin Auth Environment Gates *(Informational)*
- **Severity:** **Informational**
- **Location:** `app/Http/Middleware/EnsureAdminAuthorized.php:20-47`, `config/admin.php:13`, `config/session.php:172,185,202,231`, `.env.example:23-35`
- **Detail:**
  - `EnsureAdminAuthorized` is intentionally fail-closed (`403`) outside `APP_ENV=local` until `OQ-006` is resolved.
  - `config/session.php` enforces `http_only => true`, `same_site => 'lax'`, `serialization => 'json'`; `SESSION_SECURE_COOKIE` defaults to `null` (`env('SESSION_SECURE_COOKIE')`) and should be set to `true` under HTTPS in production.

---

## 3. SQLite vs. MySQL Compatibility Matrix

| Construct / Feature | SQLite (Tested) | MySQL 8+ InnoDB (Expected / Risk) |
| :--- | :--- | :--- |
| `virtualAs('CASE WHEN ...')->nullable()` + `unique()` (`whatsapp_templates.active_context_id`, `products.active_slug` `varchar(200)`, `product_images.primary_product_id`) | Supported & verified (`144` tests). | Supported in MySQL 5.7+/8.0+ InnoDB (`200 * 4 = 800` bytes `< 3072` `utf8mb4` key limit). **Unverified against live MySQL.** |
| `lockForUpdate()` inside `DB::transaction()` | Ignored by SQLite (uses DB-level write lock). | Acquires InnoDB row-level `X` locks; potential deadlock/lock-wait under high contention. **Unverified against live MySQL.** |
| `insertOrIgnore()` (`WhatsAppSettingsService`, `ProductImageService`) | Translates to `INSERT OR IGNORE`. | Translates to `INSERT IGNORE` (suppresses all errors). **Unverified against live MySQL.** |
| `upsert()` (`WhatsAppTemplateContextSeeder`) | Translates to `ON CONFLICT DO UPDATE`. | Translates to `ON DUPLICATE KEY UPDATE`. |
| `DB_CHARSET` / `DB_COLLATION` (`config/database.php:56-57`) | N/A | `utf8mb4` / `utf8mb4_unicode_ci`, `strict => true`. |

---

## 4. Environment Readiness Assessment

- **PHP Runtime:** `PHP 8.5.13` with `mbstring`, `openssl`, `pdo_mysql`, `pdo_sqlite` loaded.
- **Database Tooling:** `mysql`, `mysqld`, and `docker` are **not** available in local PATH.
- **Required Verification Environment:** Staging MySQL 8.0+ (InnoDB, `utf8mb4_unicode_ci`, `strict => true`) with `DB_CONNECTION=mysql` to run `migrate:fresh --seed`, full PHPUnit suite, and concurrent `activate()` / `saveBusinessNumber()` contention tests.

---

## 5. Prioritized Phase C.4 Implementation Plan

1. **Priority 1 (Code Hardening — Local):**
   - Catch `QueryException` in `WhatsAppTemplateController::store()` (`WA-C4-001`) and add concurrency/duplicate-race test coverage.
   - Verify `WhatsAppSettingsService::saveBusinessNumber()` error handling if `insertOrIgnore()` encounters unexpected constraint conflicts (`WA-C4-003`).
2. **Priority 2 (Staging MySQL 8+ Verification — Infra Required):**
   - Execute full migrations (`2026_12_06_*` through `2026_12_07_*`), seeder idempotency, and PHPUnit suite on a live MySQL 8+ InnoDB database (`WA-C4-002`).
3. **Priority 3 (Production Deployment & Business Gates):**
   - Set `SESSION_SECURE_COOKIE=true`, `APP_ENV=production`, `APP_DEBUG=false`, and resolve `OQ-006` (admin authorization policy) plus `OQ-001`, `OQ-009`, `OQ-011`.
