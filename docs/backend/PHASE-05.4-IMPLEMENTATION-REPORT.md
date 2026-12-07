# Phase 05.4 — `TemplateLifecycleService` Implementation Report
## Project: Dapoer Malika Banyuwangi

**Date:** 2026-12-07  
**Phase:** Phase 05.4 — `TemplateLifecycleService`  
**Authoritative Baseline:** Phase 04.3 migrations (`uq_wa_templates_active_context`), Phase 04.4 models, Phase 05.1–05.3 services & audits, `SRS.md` (v1.1 `FR-007`, `BR-002`, `REL-002`), `ADR-007`.

---

## 1. Files Created

1. `app/Services/WhatsApp/TemplateLifecycleResult.php`
2. `app/Services/WhatsApp/TemplateLifecycleService.php`
3. `tests/Unit/TemplateLifecycleServiceTest.php`
4. `docs/backend/PHASE-05.4-IMPLEMENTATION-REPORT.md`

No existing migrations, seeders, models, factories, or Phase 05.1–05.3 files were modified.

---

## 2. Service Responsibilities & API Contract

- **`TemplateLifecycleResult`** (`final readonly class`):
  - `isSuccess: bool`, `context: string`, `template: ?WhatsAppTemplate`, `previousActiveTemplate: ?WhatsAppTemplate`, `errors: list<string>`, `metadata: array<string, mixed>`.
- **`TemplateLifecycleService`:**
  - `getActive(string $contextKey): TemplateLifecycleResult` — resolves active template or returns explicit failure if context is unknown/unprovisioned or has no active template.
  - `listForContext(string $contextKey): Collection` — lists templates ordered by `is_active DESC, id ASC`.
  - `activate(string $contextKey, int $templateId, bool $allowPending = false, bool $allowConditional = false): TemplateLifecycleResult` — verifies context & ownership, validates body via `TemplateValidator` (strict by default; never auto-approves pending/conditional variables; never renders without runtime values), then performs atomic replacement inside `DB::transaction()`.
  - `deactivate(string $contextKey, int $templateId): TemplateLifecycleResult` — prohibits direct deactivation (`FR-007` / `BR-002`).
  - `delete(string $contextKey, int $templateId): TemplateLifecycleResult` — prohibits deleting active templates; deletes inactive templates inside `DB::transaction()`.
  - `renderActive(...)` — optional convenience bridge calling `getActive()` -> `TemplateValidator::validate()` -> `TemplateRenderer::render()`.

---

## 3. Transactional Integrity & MySQL vs. SQLite Concurrency

- **At-Most-One:** Enforced by DB `uq_wa_templates_active_context` (`active_context_id` virtual unique column). Inside `DB::transaction()`, `activate()` deactivates the previous active template **before** activating the target so the unique constraint is never transiently violated.
- **At-Least-One:** Enforced operationally by `deactivate()` and `delete()` prohibitions plus `DB::transaction()` rollback (if activating the target fails, the previous active template is restored by rollback).
- **Concurrency & Locking Limitation:** `activate()` calls `lockForUpdate()` on the permanent `whatsapp_template_contexts` row and target `whatsapp_templates` row. **SQLite ignores `FOR UPDATE`** and uses database-level write locking instead. True concurrent row-level locking and deadlock handling **must** be verified in **MySQL 8.0+ (InnoDB)** integration tests before production.

---

## 4. Verification & Limitations

| Check / Command | Exit Code | Result |
|---|---|---|
| `php -l` on all 3 Phase 05.4 PHP files | `0` | No syntax errors detected. |
| `php artisan test --filter=TemplateLifecycleServiceTest` | `2` | **BLOCKED BY ENVIRONMENT** (`vendor/autoload.php` `is_readable() === false` in sandbox). |
| Isolated SQLite runtime verification (`task-418`) | `0` | `STANDALONE_LIFECYCLE_PASS` (verified missing active, activation, atomic replacement, invalid/pending/conditional/wrong-context rejection, `deactivate`/`delete` active prohibition, inactive delete, and `renderActive`). |

- **Pending:** MySQL `8.0+` concurrent activation integration tests (`NOT EXECUTED`) and PHPUnit execution outside sandbox (`AUD-P43-001`..`AUD-P53-002`).

---

## 5. Readiness for Phase 05.5

**Ready for Phase 05.5 (`WhatsAppLinkGenerator` / URL Builder):** `TemplateLifecycleService` provides `getActive()` and `renderActive()` to supply validated, plain-text rendered messages ready for RFC 3986 URL encoding (`rawurlencode`).
