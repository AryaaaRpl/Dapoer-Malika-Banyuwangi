# Phase C.4.1 — WhatsApp Template Duplicate-Name Race Condition Implementation Report

**Project:** Dapoer Malika Banyuwangi  
**Finding:** `WA-C4-001` (from `docs/audits/WHATSAPP-TEMPLATE-PHASE-C4-DISCOVERY.md`)  
**Target:** `WhatsAppTemplateController::store()`  
**Status:** Completed (with SQLite driver verification; MySQL 8+ InnoDB runtime concurrency unverified)

---

## 1. Original Root Cause

`StoreWhatsAppTemplateRequest::rules()` validates uniqueness via `Rule::unique('whatsapp_templates', 'name')->where('context_id', $contextId)` prior to entering `WhatsAppTemplateController::store()`. Under concurrent requests submitting the same `(context_id, name)` pair, both requests can pass validation simultaneously before either transaction commits. The second insert then violates the database unique constraint `uq_wa_templates_context_name` inside `DB::transaction()`. Without a `QueryException` guard, Laravel bubbled up an unhandled HTTP 500 error instead of returning a user-friendly Indonesian validation error.

---

## 2. Files Modified & Verified

- `app/Http/Controllers/Admin/WhatsAppTemplateController.php` *(already remediated in controller; verified intact in C.4.1)*
  - `store()` (`lines 105–149`) wraps `DB::transaction(...)` in `try { ... } catch (QueryException $exception)`.
  - `isDuplicateTemplateNameException(QueryException $exception)` (`lines 395–406`) discriminates duplicate `(context_id, name)` constraint failures.
- `tests/Feature/AdminWhatsAppManagementTest.php` *(updated in this phase)*
  - Strengthened `test_store_creates_template_normally_and_handles_duplicate_name_race_condition_safely()` to verify:
    - Normal creation succeeds.
    - Ordinary duplicate submission is rejected by FormRequest validation on `name` with input preserved.
    - Concurrent race condition after validation is converted to a safe Indonesian validation error on `name`, preserves `name` and `body` input, and never leaks `SQLSTATE`, `uq_wa_templates_context_name`, or `UNIQUE constraint`.
  - Added `test_store_converts_mysql_duplicate_name_query_exception_into_safe_validation_error()` to deterministically verify MySQL `SQLSTATE[23000]` / driver code `1062` / `uq_wa_templates_context_name`.
  - Kept `test_store_does_not_swallow_unrelated_database_exceptions()` (`SQLSTATE[HY000]`).
  - Added `test_store_rethrows_unrelated_sqlstate_23000_integrity_exceptions()` (`uq_wa_templates_active_context` with `SQLSTATE[23000]`) to prove unrelated integrity constraint violations are re-thrown.

No migrations, schema definitions, models, business decisions (`OQ-001`, `OQ-009`, `OQ-011`, `OQ-006`), or frontend assets were modified.

---

## 3. Duplicate-Exception Detection Strategy

In `WhatsAppTemplateController::isDuplicateTemplateNameException(QueryException $exception)`:

1. Extracts SQLSTATE via `(string) ($exception->errorInfo[0] ?? $exception->getCode())` and requires it to equal `'23000'` (integrity constraint violation). Any non-`23000` SQLSTATE immediately returns `false`.
2. Checks `$exception->getMessage()` specifically for:
   - `'uq_wa_templates_context_name'` (MySQL/InnoDB key name signature)
   - `'whatsapp_templates.context_id, whatsapp_templates.name'` (SQLite composite `UNIQUE` constraint message)
3. When matched, `store()` returns:
   - `back()->withInput()->withErrors(['name' => 'Nama template ini sudah digunakan untuk jenis pesan yang sama. Gunakan nama lain.'])`
   - Preserves submitted input (`name`, `body`, etc.) and exposes zero SQL statements, SQLSTATE codes, constraint identifiers, or stack traces.

---

## 4. Handling of Unrelated Exceptions

- Any `QueryException` whose SQLSTATE is not `'23000'` (e.g., `HY000`, table/column errors, connection failures) or whose `23000` message does not match `uq_wa_templates_context_name` / `whatsapp_templates.context_id, whatsapp_templates.name` (e.g., `uq_wa_templates_active_context` or foreign-key violations) returns `false` from `isDuplicateTemplateNameException()`.
- `store()` immediately re-throws (`throw $exception;`), preventing silent conversion of unrelated database failures into duplicate-name validation errors.

---

## 5. Verification & Test Results

### PHP Syntax Checks (`php -l`)
- `app/Http/Controllers/Admin/WhatsAppTemplateController.php`: **No syntax errors detected.**
- `tests/Feature/AdminWhatsAppManagementTest.php`: **No syntax errors detected.**

### Stale Assertion Correction (`tests/Feature/AdminWhatsAppManagementTest.php:63-66`)
- **Why the stale assertion appeared:** Commit `65c3f0f` originally committed `->assertSee('order')` in `test_admin_can_create_preview_activate_and_protect_active_whatsapp_templates()`. Later commit `44d95ae` refactored `whatsapp-templates/index.blade.php` from `.adm-section` (`border-garis`, which matched substring `order`) to `.dash-card` without committing the updated test assertion in `44d95ae` or `f574499`. As a result, `HEAD` still held `->assertSee('order')`.
- **Resolution:** Restored the semantically accurate assertions in `tests/Feature/AdminWhatsAppManagementTest.php:63-66` (`->assertSee('Pesanan Pelanggan')` and `->assertSee('Belum ada template untuk jenis pesan ini.')`) without modifying any production code and while preserving all C.4.1 duplicate-name regression tests. Verified `app/Http/Controllers/Admin/WhatsAppTemplateController.php` remains intact (`git diff` confirms zero C.4.1 logic was reverted).

### Focused WhatsApp Management Tests (`php artisan test tests/Feature/AdminWhatsAppManagementTest.php`)
- Command: `php artisan test tests/Feature/AdminWhatsAppManagementTest.php`
- Result: **15 passed, 0 failed** (`153` assertions, `13.98s`).
- Includes all C.4.1 duplicate-name validation, simulated SQLite race, simulated MySQL `1062` (`uq_wa_templates_context_name`), unrelated `HY000`, and unrelated `SQLSTATE[23000]` (`uq_wa_templates_active_context`) regression tests.

### Full PHPUnit Suite (`php artisan test`)
- Command: `php artisan test`
- Result: **148 passed, 0 failed** (`915` assertions, `17.45s`).

---

## 6. Database-Driver Limitations

- Automated PHPUnit execution runs against **SQLite (`:memory:`)** as configured in `phpunit.xml`.
- Because SQLite serializes writes at the database level and `WhatsAppTemplate::creating()` was used to deterministically simulate a concurrent post-validation insert and simulated MySQL `QueryException`, SQLite tests validate the PHP exception-handling boundary and constraint rejection rather than true parallel multi-connection lock contention.
- **Explicit Limitation:** **MySQL 8+ InnoDB concurrency remains unverified** in this environment because no live MySQL/MariaDB server is running locally. Staging verification against MySQL 8+ (`DB_CONNECTION=mysql`, `strict => true`) is still required to confirm live `1062` key error formatting and InnoDB transaction behavior under concurrent requests.
