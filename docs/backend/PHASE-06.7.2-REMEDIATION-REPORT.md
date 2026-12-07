# Phase 06.7.2 — Independent Audit Remediation Report

**Project:** Dapoer Malika Banyuwangi  
**Date:** 2026-12-07  
**Source Audit:** [PHASE-06.7-INDEPENDENT-CODE-AUDIT.md](file:///c:/Users/Aryaaa/Documents/Dapoer-Malika-Banyuwangi/docs/audits/PHASE-06.7-INDEPENDENT-CODE-AUDIT.md)  
**Scope:** Remediation of all 4 findings (`AUD-P67-001` through `AUD-P67-004`) prior to Public Catalog (Phase 06.8).

---

## 1. Summary of Remediations

| Finding ID | Severity | Area | Status | Summary of Fix |
| :--- | :--- | :--- | :--- | :--- |
| `AUD-P67-001` | High | Publish / Image Delete Concurrency | **Remediated** | Wrapped `ProductLifecycleService::publish()` in `DB::transaction()` acquiring `lockForUpdate()` on the parent `Product` row before checking `images()->exists()`, matching `ProductImageService::delete()` lock ordering (`Product` first, then `ProductImage`). |
| `AUD-P67-002` | Medium | Gallery Reorder UI | **Remediated** | Added keyboard-accessible `←` (`Geser gambar ke kiri`) and `→` (`Geser gambar ke kanan`) reorder controls in `resources/views/pages/admin/products/edit.blade.php` submitting `order[]` to `PATCH /admin/products/{product}/images/reorder` while preserving `is_primary`. |
| `AUD-P67-003` | Medium | Durable Orphan File Recovery | **Remediated** | Preserved `DB::afterCommit()` file deletion, persisted post-commit `Storage::delete()` failures in `failed_image_deletions`, and added idempotent `catalog:cleanup-orphan-images {--dry-run}` Artisan command with strict `ProductImage` reference checks and `products/` path-boundary validation. |
| `AUD-P67-004` | Low | Category Delete FK Race | **Remediated** | Updated `CategoryController::destroy()` to catch `QueryException` only when SQLSTATE is `'23000'` (returning a friendly validation error without raw SQL) and rethrow all unrelated database exceptions. |

---

## 2. Detailed Changes by Finding

### 2.1 `AUD-P67-001` — Publish / Delete Concurrency

- **File:** [ProductLifecycleService.php](file:///c:/Users/Aryaaa/Documents/Dapoer-Malika-Banyuwangi/app/Services/Catalog/ProductLifecycleService.php)
- **Implementation:**
  - `publish()` now executes inside `DB::transaction()`.
  - Acquires a pessimistic lock on the parent `Product` row first via `Product::withTrashed()->whereKey($product->id)->lockForUpdate()->firstOrFail()`.
  - Re-validates `$locked->trashed()`, `$locked->isArchived()`, and `$locked->images()->exists()` inside the transaction before setting `is_published = true` and saving.
  - Matches the lock ordering in [ProductImageService.php](file:///c:/Users/Aryaaa/Documents/Dapoer-Malika-Banyuwangi/app/Services/Catalog/ProductImageService.php) (`Product` locked first in `delete()` before querying/deleting `ProductImage`).
- **Database Limitation (SQLite vs. MySQL InnoDB):**
  - All automated tests in this environment execute against SQLite (`database/database.sqlite` / `:memory:`), which uses database-level write locking and ignores `SELECT ... FOR UPDATE` row-level locks.
  - Therefore, SQLite tests verify transaction boundaries, state re-checks, and rollback behavior, **not** true concurrent MySQL InnoDB row-level lock contention across parallel sessions.

### 2.2 `AUD-P67-002` — Gallery Reorder UI

- **File:** [edit.blade.php](file:///c:/Users/Aryaaa/Documents/Dapoer-Malika-Banyuwangi/resources/views/pages/admin/products/edit.blade.php)
- **Implementation:**
  - Each gallery card displays keyboard-accessible button controls (`←` with `aria-label="Geser gambar ke kiri"` when `$index > 0`, and `→` with `aria-label="Geser gambar ke kanan"` when `$index < $images->count() - 1`) without requiring drag-and-drop.
  - Each button submits a form (`PATCH /admin/products/{product}/images/reorder`) containing the swapped `order[]` array of image IDs.
  - Primary image status (`is_primary`) is preserved by `ProductImageService::reorder()` unless explicitly changed via the separate "Jadikan Utama" action.
  - Verified live in browser (`http://127.0.0.1:8093/admin/products/2/edit`): clicking `→` on the primary card (`QA Image One`, `Urutan #0`) swapped order cleanly (`QA Image Two` -> `Urutan #0`, `QA Image One` -> `Urutan #1` with `Utama` badge preserved), displayed `"Urutan galeri gambar berhasil diperbarui."`, and produced 0 console errors and 0 HTTP 4xx/5xx responses.

### 2.3 `AUD-P67-003` — Durable Orphan File Recovery

- **Migration:** [2026_12_07_000006_create_failed_image_deletions_table.php](file:///c:/Users/Aryaaa/Documents/Dapoer-Malika-Banyuwangi/database/migrations/2026_12_07_000006_create_failed_image_deletions_table.php)
  - Columns: `id`, `disk`, `path`, `attempts`, `last_error`, `last_attempted_at`, `created_at`, `updated_at`, with unique index `uq_failed_image_deletions_disk_path` on `(disk, path)`.
- **Model:** [FailedImageDeletion.php](file:///c:/Users/Aryaaa/Documents/Dapoer-Malika-Banyuwangi/app/Models/FailedImageDeletion.php)
- **Service:** [ProductImageService.php](file:///c:/Users/Aryaaa/Documents/Dapoer-Malika-Banyuwangi/app/Services/Catalog/ProductImageService.php)
  - Preserves `DB::afterCommit()` for physical file deletion.
  - On post-commit `Storage::disk($disk)->delete($path)` failure (returns `false` or throws `Throwable`), logs a warning and calls `recordFailedDeletion()` to upsert/increment `attempts`, `last_error`, and `last_attempted_at` in `failed_image_deletions`.
- **Console Command:** [CleanupOrphanProductImages.php](file:///c:/Users/Aryaaa/Documents/Dapoer-Malika-Banyuwangi/app/Console/Commands/CleanupOrphanProductImages.php)
  - Signature: `catalog:cleanup-orphan-images {--dry-run}`.
  - Safety checks per record:
    1. Verifies `disk` is in the allowed configured disks (`public`).
    2. Verifies `path` starts with `products/`, contains no `..`, `\`, or leading `/`.
    3. Verifies `! ProductImage::where('disk', $disk)->where('path', $path)->exists()` (skips and cleans stale queue row if still referenced).
    4. Supports `--dry-run` (reports intended actions without deleting files or rows).
    5. Idempotent: if the physical file is already absent on disk, removes the `failed_image_deletions` record cleanly.

### 2.4 `AUD-P67-004` — Category Delete FK Race

- **File:** [CategoryController.php](file:///c:/Users/Aryaaa/Documents/Dapoer-Malika-Banyuwangi/app/Http/Controllers/Admin/CategoryController.php)
- **Implementation:**
  - `destroy()` catches `Illuminate\Database\QueryException` and inspects `(string) ($exception->errorInfo[0] ?? $exception->getCode())`.
  - When SQLSTATE === `'23000'`, redirects back with user-friendly error `'Kategori tidak dapat dihapus karena masih direferensikan oleh produk.'` without exposing raw SQL or SQLSTATE details.
  - Any other `QueryException` (e.g., connection failure `08006`) is rethrown untouched.

---

## 3. Verification Results

- **Full PHPUnit Suite (`php artisan test`):** **Passed** — `96` tests, `469` assertions, `0` failures, `0` errors, `0` risky (`14702ms`).
  - Includes regression tests in [CatalogMigrationTest.php](file:///c:/Users/Aryaaa/Documents/Dapoer-Malika-Banyuwangi/tests/Feature/CatalogMigrationTest.php), [AdminCategoryCrudTest.php](file:///c:/Users/Aryaaa/Documents/Dapoer-Malika-Banyuwangi/tests/Feature/AdminCategoryCrudTest.php), and [AdminProductGalleryTest.php](file:///c:/Users/Aryaaa/Documents/Dapoer-Malika-Banyuwangi/tests/Feature/AdminProductGalleryTest.php).
- **Artisan Dry-Run (`php artisan catalog:cleanup-orphan-images --dry-run`):** Exit code `0` (`Tidak ada catatan penghapusan gambar yang gagal.`).
- **Vite Build (`npm.cmd run build`):** Exit code `0` (`app-Bphy9d1O.css`, `76.20 kB` in `530ms`).
- **Admin Routes (`php artisan route:list --path=admin`):** Exit code `0` (`26` admin routes registered).
- **Browser Gallery Reorder QA (`http://127.0.0.1:8093/admin/products/2/edit`):** Verified reorder swap, preserved `Utama` badge, flash confirmation banner, `0` console errors, `0` HTTP 4xx/5xx responses. Temporary QA product & test images were deleted cleanly afterward.

---

## 4. Remaining Limitations & Notes

1. **MySQL InnoDB Concurrency:** Row-level `FOR UPDATE` lock contention between concurrent `publish()` and image `delete()` requests has not been tested under MySQL InnoDB; only SQLite behavioral tests ran locally.
2. **Scheduled Execution:** `catalog:cleanup-orphan-images` is available as an Artisan command for manual or cron/scheduler invocation; scheduling it in `routes/console.php` can be configured when production hosting cron is provisioned.
