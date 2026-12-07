# PHASE 06.7.1 — FOCUSED INDEPENDENT ADMIN CRUD CODE AUDIT

**Project:** Dapoer Malika Banyuwangi  
**Date:** 2026-12-07  
**Audit Mode:** Strictly READ-ONLY (Zero code, migration, test, or configuration changes)  
**Verdict:** **PASS WITH CONDITIONS**

---

## 1. Executive Summary

An independent, read-only code audit was performed across the Phase 06.7 Admin Catalog CRUD implementation (`CategoryService`, `ProductLifecycleService`, `ProductImageService`, `CategoryController`, `ProductController`, `ProductImageController`, all 6 Form Requests, `routes/web.php`, `EnsureAdminAuthorized`, Blade views, and `AdminCategoryCrudTest`, `AdminProductCrudTest`, `AdminProductGalleryTest`).

Overall architecture, authorization boundaries, mass-assignment protection, and test depth are solid: business rules reside cleanly in services, every mutation route sits behind `auth` + `EnsureAdminAuthorized` + CSRF, and tests exercise real DB mutations, `QueryException` / `DomainException` paths, and `Storage::fake('public')` operations rather than mere HTTP 200 checks.

**No Critical or High findings** were found. The audit identified **2 Medium**, **2 Low**, and **1 Informational** findings, detailed below.

---

## 2. Audit Findings

### Critical / High Findings
- **None.**

### Medium Findings

#### `AUD-P67-001` — Race Condition Between `ProductLifecycleService::publish()` and `ProductImageService::delete()`
- **Severity:** **Medium**
- **File & Line:** `app/Services/Catalog/ProductLifecycleService.php` lines 55–69; `app/Services/Catalog/ProductImageService.php` lines 129–146
- **Evidence:** `ProductImageService::delete()` acquires `lockForUpdate()` on `Product` inside `DB::transaction()` before checking `$remainingCount === 0 && $lockedProduct->is_published`. However, `ProductLifecycleService::publish()` checks `$product->images()->exists()` and updates `is_published = true` **outside** a transaction and **without** `lockForUpdate()` on `Product`.
- **Reproduction Conditions:** Under concurrent MySQL `InnoDB` requests on a `Draft` product with 1 image, Request A (`publish`) can observe `images()->exists() === true` right before Request B (`delete` image) commits, leaving a `Published` product with `0` images.
- **Recommended Remediation:** Wrap `ProductLifecycleService::publish()` in `DB::transaction()` and acquire `Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail()` before checking `$locked->images()->exists()`.

#### `AUD-P67-002` — Missing Gallery Reorder UI Controls in `edit.blade.php`
- **Severity:** **Medium**
- **File & Line:** `resources/views/pages/admin/products/edit.blade.php` lines 199–245; `routes/web.php` line 62 (`admin.products.images.reorder`)
- **Evidence:** The backend endpoint `PATCH /admin/products/{product}/images/reorder` (`ProductImageController::reorder`) is implemented and tested via `AdminProductGalleryTest`, but `edit.blade.php` renders only `Jadikan Utama` and `Hapus` buttons—there is no HTML form or move-up/move-down control for an admin to invoke reordering from the browser UI.
- **Reproduction Conditions:** An admin visiting `/admin/products/{product}/edit` in a browser cannot reorder gallery images without manually crafting a `PATCH` request.
- **Recommended Remediation:** Add a simple SSR reorder form (e.g., numeric `sort_order` inputs or move-up/move-down buttons submitting `order[]` to `route('admin.products.images.reorder', $product)`).

### Low Findings

#### `AUD-P67-003` — `DB::afterCommit()` Physical File Deletion Failure Leaves Unrecovered Orphan Files
- **Severity:** **Low**
- **File & Line:** `app/Services/Catalog/ProductImageService.php` lines 167–169 (`DB::afterCommit`), lines 265–279 (`safeDeletePhysicalFile`)
- **Evidence:** When `ProductImageService::delete()` commits, physical file deletion runs inside `DB::afterCommit()` via `safeDeletePhysicalFile()`, which catches `Throwable` and logs `Log::error(...)`. This safely prevents DB rollback or lost metadata, **but** there is no retry queue or scheduled orphan-file cleanup command—a transient storage/network failure leaves an orphaned file on disk until manually removed.
- **Reproduction Conditions:** Storage permissions error, transient S3 outage, or Windows file lock during `Storage::disk($disk)->delete($path)` after DB commit.
- **Recommended Remediation:** Accept for local MVP (since failures are logged with `disk` and `path`), and add an Artisan orphan-prune/reconciliation command in a later operational phase.

#### `AUD-P67-004` — `CategoryService::delete()` Concurrent `QueryException` Not Caught by `CategoryController`
- **Severity:** **Low**
- **File & Line:** `app/Services/Catalog/CategoryService.php` lines 53–60; `app/Http/Controllers/Admin/CategoryController.php` lines 82–94
- **Evidence:** `CategoryService::delete()` checks `$category->products()->withTrashed()->exists()` before calling `$category->delete()`. If another request inserts a product referencing `$category` between those two queries, `ON DELETE RESTRICT` throws `Illuminate\Database\QueryException`, which `CategoryController::destroy()` does not catch (only `DomainException` is caught).
- **Reproduction Conditions:** Concurrent product creation in the same category during category deletion.
- **Recommended Remediation:** Catch `QueryException` in `CategoryController::destroy()` (or wrap in a locking check) and return a friendly validation error.

### Informational Findings

#### `AUD-P67-005` — SQLite vs. MySQL `8.0+` Locking & `TIMESTAMP` Behavior Unverified Live
- **Severity:** **Informational**
- **Evidence:** All 92 PHPUnit tests run on SQLite. `lockForUpdate()` is a no-op under SQLite's database-level locking, and `active_slug` / `primary_product_id` virtual columns + `InnoDB` row-level locking remain unverified on a live MySQL `8.0+` server.

---

## 3. Verification Matrix (Scope Items 1–10)

| Audit Area | Assessment |
|---|---|
| 1. Category CRUD, slug uniqueness, referenced deletion | **Verified** — `StoreCategoryRequest`/`UpdateCategoryRequest` enforce unique slug; `CategoryService::delete()` checks `withTrashed()->exists()`, backed by `ON DELETE RESTRICT`. |
| 2. Product lifecycle & restore collision | **Verified** — 4 states (`Draft`, `Published`, `Archived`, `Soft Deleted`); `unarchive()` & `restore()` force `is_published = false`; `restore()` checks `active_slug` collision inside `DB::transaction()`. |
| 3. Published-product image requirement | **Verified (with `AUD-P67-001` concurrency note)** — `publish()` requires `>= 1` image; `delete()` rejects deleting last image of `Published` product. |
| 4. Gallery primary uniqueness, promotion, reorder | **Verified (with `AUD-P67-002` UI note)** — `setPrimary()` unsets old primary before setting new inside `DB::transaction()` + `lockForUpdate()`; `delete()` promotes `(sort_order ASC, id ASC)`; `reorder()` preserves `is_primary`. |
| 5. DB transaction & file-storage consistency | **Verified (with `AUD-P67-003` orphan-recovery note)** — Upload compensates by deleting stored files on DB failure; delete removes physical files inside `DB::afterCommit()`. |
| 6. File validation, WebP conversion, cleanup | **Verified** — FormRequest `mimes:jpg,jpeg,png,webp`, `max:5120`, `dimensions:max_width=4096,max_height=4096`, plus `getimagesize()` binary check and GD WebP conversion. |
| 7. Authorization coverage | **Verified** — All 22 CRUD/gallery routes sit under `auth` + `EnsureAdminAuthorized` (`local` + `DEV_ADMIN_EMAIL` only; `403` in non-local/other users; `419` without CSRF in `local`). |
| 8. Mass assignment & validation | **Verified** — `#[Fillable]` excludes `active_slug`, `primary_product_id`, `deleted_at`; FormRequests never accept `active_slug`/`deleted_at`/`archived_at`/`is_published`. |
| 9. Test depth | **Verified** — `AdminCategoryCrudTest`, `AdminProductCrudTest`, and `AdminProductGalleryTest` execute real HTTP requests, DB assertions, negative/validation/collision paths, rollback simulation, and `Storage::fake('public')` assertions. |
| 10. Race conditions & SQLite vs. MySQL | **Documented** — `AUD-P67-001`, `AUD-P67-004`, `AUD-P67-005`. |

---

## 4. Verdict

**PASS WITH CONDITIONS**

Phase 06.7 is functionally sound, well-tested, and enforces security and integrity boundaries. Remediate `AUD-P67-001` (`lockForUpdate()` in `publish()`) and `AUD-P67-002` (gallery reorder UI controls in `edit.blade.php`) before production sign-off, alongside live MySQL `8.0+` verification.
