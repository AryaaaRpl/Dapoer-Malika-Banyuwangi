# Admin Dashboard — Functional QA Execution Report

**Project:** Dapoer Malika Banyuwangi  
**Scope:** Entire Admin Dashboard (`/admin/*`)  
**Mode:** QA and Verification Only (No Application Code or Schema Modifications)  
**Date:** 2026-12-08  
**Final Verdict:** **PASS WITH CONDITIONS**

---

## 1. Executive Summary

A comprehensive functional QA and security verification of the **Dapoer Malika Banyuwangi Admin Dashboard** was executed across static code inspection, automated PHPUnit test suites, and live headless Chromium browser interaction.

- **Implemented & Verified Modules:** Admin Authentication & Session Lifecycle (`FR-013`), Admin Dashboard (`FR-016`), Category Management (`FR-019`), Product Management & Lifecycle (`FR-014`, `FR-017`), and Product Image Gallery & Orphan Cleanup (`FR-015`).
- **Automated Test Coverage:** All **113** PHPUnit tests (**576** assertions) passed with `0` failures on SQLite (`:memory:`), including **33** focused admin Feature tests (**209** assertions) and **45** WhatsApp service/model tests (**176** assertions).
- **Live Browser Verification:** End-to-end browser QA on `http://127.0.0.1:8095/admin` verified login/logout, empty states, category CRUD, product CRUD/lifecycle transitions, gallery upload/delete, and responsive layouts (`1280x800` desktop and `390x844` mobile) with `0` JavaScript console errors.
- **Confirmed Defects & Gaps:**
  1. **High — Broken Product Gallery Image Previews (`HTTP 403`):** `public/storage` symlink is absent in the local environment; requests to `/storage/products/*.webp` return `HTTP 403 Forbidden`.
  2. **High — Unimplemented Admin Modules (`FR-007`–`FR-011`, `FR-018`):** WhatsApp Template Management and WhatsApp Settings have no admin routes, controllers, or views (only disabled `"Segera"` placeholders in the sidebar and dashboard), leaving those admin workflows **BLOCKED** / unimplemented.
  3. **Medium — Category `is_active` Unchecked Ignored on Create:** Unchecking *"Aktifkan di navigasi publik"* on `/admin/categories/create` still creates the category as `is_active = true` (`Aktif`).
  4. **Medium — Visibility Invariant Mismatch (`price = 0`):** `Product::isPubliclyVisible()` requires `price > 0`, whereas `Product::scopePubliclyVisible()` and `StoreProductRequest`/`UpdateProductRequest` allow `price = 0`.
  5. **Low — Misleading `"Semua Aktif"` Tab Filter & Minor UX Issues:** `ProductController@index` includes archived products in the default `active` tab; destructive delete buttons lack confirmation prompts; `<select>` dropdown arrows wrap onto a second line.
  6. **Blocked / Pending Decisions:** Production admin access (`OQ-006`) remains intentionally fail-closed (`403`) outside `APP_ENV=local`, `OQ-001` (official WhatsApp number) and `OQ-013`/`OQ-015` remain `PENDING BUSINESS CONFIRMATION`, and MySQL `8.0+` virtual-column / `FOR UPDATE` locking behavior remains unverified on a live MySQL instance.

---

## 2. Scope and Environment

| Attribute | Value Observed |
|---|---|
| **Workspace** | `c:\Users\Aryaaa\Downloads\Dapoer-Malika-Banyuwangi` |
| **PHP Runtime** | PHP `8.5.13` (cli, ZTS, Win32-vs17-x64) |
| **Composer** | `2.11.3` |
| **Framework** | Laravel `^13.17` / PHPUnit `12.5.47` (`vendor/bin/phpunit`) |
| **Local App Env (`.env`)** | `APP_ENV=local`, `APP_DEBUG=true`, `DB_CONNECTION=sqlite`, `SESSION_DRIVER=database`, `DEV_ADMIN_EMAIL=admin@dapoermalika.test` |
| **Test Env (`phpunit.xml`)** | `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, `SESSION_DRIVER=array`, `CACHE_STORE=array` |
| **Vite Build (`public/build`)** | Present (`manifest.json`, `app-BmI_A6d-.css` 65,012 B, `app-Vz7dFNAs.js` 1,093 B) |
| **Storage Symlink (`public/storage`)** | **Absent** (`Test-Path public/storage` returned `False`) |
| **Database Migrations** | `9` of `9` migrations `[1] Ran` (`0001_01_01_000000` through `2026_12_07_000006`) |

---

## 3. Route-to-Requirement Matrix

All `26` `/admin/*` routes registered in `routes/web.php` (verified via `php artisan route:list --path=admin`):

| Method | URI | Route Name | Controller / Action | Middleware | SRS Req | Status |
|---|---|---|---|---|---|---|
| `GET\|HEAD` | `/admin/login` | `admin.login` | `Admin\AuthController@showLogin` | `web`, `guest` | `FR-013` | Implemented & Verified |
| `POST` | `/admin/login` | `admin.login.store` | `Admin\AuthController@login` | `web`, `guest`, CSRF | `FR-013`, `SEC-003`, `SEC-006` | Implemented & Verified |
| `POST` | `/admin/logout` | `admin.logout` | `Admin\AuthController@logout` | `web`, `auth`, CSRF | `FR-013`, `SEC-003` | Implemented & Verified |
| `GET\|HEAD` | `/admin` | `admin.dashboard` | `Admin\DashboardController` | `web`, `auth`, `EnsureAdminAuthorized` | `FR-016`, `SEC-002` | Implemented & Verified |
| `GET\|HEAD` | `/admin/categories` | `admin.categories.index` | `Admin\CategoryController@index` | `web`, `auth`, `EnsureAdminAuthorized` | `FR-019` | Implemented & Verified |
| `GET\|HEAD` | `/admin/categories/create` | `admin.categories.create` | `Admin\CategoryController@create` | `web`, `auth`, `EnsureAdminAuthorized` | `FR-019` | Implemented & Verified (UI bug on unchecked `is_active`) |
| `POST` | `/admin/categories` | `admin.categories.store` | `Admin\CategoryController@store` | `web`, `auth`, `EnsureAdminAuthorized`, CSRF | `FR-019` | Implemented & Verified (`QA-ADM-002`) |
| `GET\|HEAD` | `/admin/categories/{category}/edit` | `admin.categories.edit` | `Admin\CategoryController@edit` | `web`, `auth`, `EnsureAdminAuthorized` | `FR-019` | Implemented & Verified |
| `PUT` | `/admin/categories/{category}` | `admin.categories.update` | `Admin\CategoryController@update` | `web`, `auth`, `EnsureAdminAuthorized`, CSRF | `FR-019` | Implemented & Verified |
| `PATCH` | `/admin/categories/{category}/toggle-active` | `admin.categories.toggle-active` | `Admin\CategoryController@toggleActive` | `web`, `auth`, `EnsureAdminAuthorized`, CSRF | `FR-019` | Implemented & Verified |
| `DELETE` | `/admin/categories/{category}` | `admin.categories.destroy` | `Admin\CategoryController@destroy` | `web`, `auth`, `EnsureAdminAuthorized`, CSRF | `FR-019` | Implemented & Verified |
| `GET\|HEAD` | `/admin/products` | `admin.products.index` | `Admin\ProductController@index` | `web`, `auth`, `EnsureAdminAuthorized` | `FR-014`, `NFR-005` | Implemented & Verified (`QA-ADM-005`) |
| `GET\|HEAD` | `/admin/products/create` | `admin.products.create` | `Admin\ProductController@create` | `web`, `auth`, `EnsureAdminAuthorized` | `FR-014` | Implemented & Verified |
| `POST` | `/admin/products` | `admin.products.store` | `Admin\ProductController@store` | `web`, `auth`, `EnsureAdminAuthorized`, CSRF | `FR-014`, `FR-017` | Implemented & Verified |
| `GET\|HEAD` | `/admin/products/{product}/edit` | `admin.products.edit` (`withTrashed`) | `Admin\ProductController@edit` | `web`, `auth`, `EnsureAdminAuthorized` | `FR-014`, `FR-017` | Implemented & Verified |
| `PUT` | `/admin/products/{product}` | `admin.products.update` (`withTrashed`) | `Admin\ProductController@update` | `web`, `auth`, `EnsureAdminAuthorized`, CSRF | `FR-014`, `FR-017` | Implemented & Verified |
| `PATCH` | `/admin/products/{product}/publish` | `admin.products.publish` | `Admin\ProductController@publish` | `web`, `auth`, `EnsureAdminAuthorized`, CSRF | `FR-014` | Implemented & Verified |
| `PATCH` | `/admin/products/{product}/unpublish` | `admin.products.unpublish` | `Admin\ProductController@unpublish` | `web`, `auth`, `EnsureAdminAuthorized`, CSRF | `FR-014` | Implemented & Verified |
| `PATCH` | `/admin/products/{product}/archive` | `admin.products.archive` | `Admin\ProductController@archive` | `web`, `auth`, `EnsureAdminAuthorized`, CSRF | `FR-014` | Implemented & Verified |
| `PATCH` | `/admin/products/{product}/unarchive` | `admin.products.unarchive` | `Admin\ProductController@unarchive` | `web`, `auth`, `EnsureAdminAuthorized`, CSRF | `FR-014` | Implemented & Verified |
| `DELETE` | `/admin/products/{product}` | `admin.products.destroy` | `Admin\ProductController@destroy` | `web`, `auth`, `EnsureAdminAuthorized`, CSRF | `FR-014` | Implemented & Verified |
| `POST` | `/admin/products/{product}/restore` | `admin.products.restore` (`withTrashed`) | `Admin\ProductController@restore` | `web`, `auth`, `EnsureAdminAuthorized`, CSRF | `FR-014` | Implemented & Verified |
| `POST` | `/admin/products/{product}/images` | `admin.products.images.store` | `Admin\ProductImageController@store` | `web`, `auth`, `EnsureAdminAuthorized`, CSRF | `FR-015`, `SEC-005` | Implemented & Verified (`QA-ADM-001`) |
| `PATCH` | `/admin/products/{product}/images/{image}/primary` | `admin.products.images.primary` | `Admin\ProductImageController@setPrimary` | `web`, `auth`, `EnsureAdminAuthorized`, CSRF | `FR-015` | Implemented & Automated-Tested |
| `PATCH` | `/admin/products/{product}/images/reorder` | `admin.products.images.reorder` | `Admin\ProductImageController@reorder` | `web`, `auth`, `EnsureAdminAuthorized`, CSRF | `FR-015` | Implemented & Automated-Tested |
| `DELETE` | `/admin/products/{product}/images/{image}` | `admin.products.images.destroy` | `Admin\ProductImageController@destroy` | `web`, `auth`, `EnsureAdminAuthorized`, CSRF | `FR-015` | Implemented & Verified |
| *(Missing)* | `/admin/whatsapp-templates*` | *(Not registered)* | *(Not implemented)* | — | `FR-007`–`FR-011` | **NOT IMPLEMENTED** (`QA-ADM-003`) |
| *(Missing)* | `/admin/whatsapp-settings*` | *(Not registered)* | *(Not implemented)* | — | `FR-018` | **NOT IMPLEMENTED** (`QA-ADM-003`) |

---

## 4. Module-by-Module QA Results

### 4.1 Authentication and Session (`FR-013`)
- **Verification Method:** Automated Feature tests (`AdminAuthenticationTest`), static inspection (`AuthController`, `LoginRequest`, `EnsureAdminAuthorized`), and live browser verification.
- **Results:**
  - Login page (`/admin/login`) renders with `noindex, nofollow` and CSRF token.
  - Invalid credentials return generic Indonesian error `"Kredensial yang Anda masukkan tidak valid."` without revealing whether email or password was wrong.
  - Rate limiting triggers after `5` failed attempts (`LoginRequest::MAX_ATTEMPTS = 5`, `DECAY_SECONDS = 60`), keyed by `strtolower(email)|ip`.
  - Valid login calls `$request->session()->regenerate()`, mitigating session fixation, and redirects to `intended(route('admin.dashboard'))`.
  - Logout (`POST /admin/logout`) is accessible to authenticated users (even if `403` on `/admin`), calls `Auth::guard('web')->logout()`, `$request->session()->invalidate()`, and `$request->session()->regenerateToken()`.
  - Guest users hitting `/admin/*` are redirected (`302`) to `/admin/login`.
  - Authenticated users hitting `/admin/login` are redirected (`302`) to `/admin` without a redirect loop.

### 4.2 Dashboard (`FR-016`)
- **Verification Method:** Automated Feature tests (`AdminDashboardTest`), static inspection (`DashboardController`, `dashboard.blade.php`), and live browser verification.
- **Results:**
  - Loads cleanly for authorized `local` dev admin; gracefully handles missing tables (`Schema::hasTable`) and empty tables (`"Belum ada produk yang tersimpan di database."`).
  - `fetchProductMetrics()` accurately separates `total`, `published` (`deleted_at IS NULL AND archived_at IS NULL AND is_published = 1`), `draft`, `archived`, and `soft_deleted`.
  - `fetchRecentProducts()` excludes soft-deleted rows (`whereNull('products.deleted_at')`), preventing trashed items from leaking into recent activity.
  - Sensitive user fields (`password`, `remember_token`) are hidden via `#[Hidden]` on `User` and not passed to the view.
  - Quick navigation cards and sidebar links for `Ringkasan`, `Produk`, and `Kategori` resolve correctly; `Template WhatsApp` and `Pengaturan` are rendered as disabled `"Segera"` placeholders.

### 4.3 Category Management (`FR-019`)
- **Verification Method:** Automated Feature tests (`AdminCategoryCrudTest`), static inspection (`CategoryController`, `CategoryService`, `StoreCategoryRequest`, `UpdateCategoryRequest`), and live browser verification.
- **Results:**
  - Listing supports search (`q` matching `name` or `slug`), pagination (`15`/page), `sort_order` + `name` ordering, and `withCount(['products' => withTrashed()])`.
  - Auto-slug generation via `Str::slug($name)` works when `slug` is blank; duplicate slugs are rejected (`Rule::unique('categories', 'slug')` + DB `uq_categories_slug`).
  - **Defect Found (`QA-ADM-002`):** On `/admin/categories/create`, unchecking *"Aktifkan di navigasi publik"* omits `is_active` from POST data, and `StoreCategoryRequest::prepareForValidation()` defaults it to `true` (`$this->boolean('is_active', true)`). Confirmed in live browser QA: the created category appeared as `"Aktif"`.
  - Toggle active (`PATCH /admin/categories/{category}/toggle-active`) flips `is_active` without mutating any associated products' `is_published`, `archived_at`, or `deleted_at`.
  - Delete blocks categories referenced by any product (including soft-deleted products) via `CategoryService::delete()` and catches `QueryException` SQLSTATE `23000` without leaking SQL.

### 4.4 Product Management & Lifecycle (`FR-014`, `FR-017`)
- **Verification Method:** Automated Feature tests (`AdminProductCrudTest`), static inspection (`ProductController`, `ProductLifecycleService`, `StoreProductRequest`, `UpdateProductRequest`, `Product`), and live browser verification.
- **Results:**
  - Create always forces `is_published = false` and `archived_at = null` (ignoring tampered `active_slug` or `is_published` POST fields).
  - Price validated as `integer|min:0|max:1000000000`; `active_slug` uniqueness enforced across non-trashed products.
  - Lifecycle transitions verified both in tests and live browser:
    - `Publish`: Requires `>= 1` image and `archived_at === null && deleted_at === null`; rejects draft without image with `422`/validation error.
    - `Unpublish`: `Published -> Draft`.
    - `Archive`: `Draft/Published -> Archived` (`archived_at` set, `deleted_at = null`).
    - `Unarchive`: `Archived -> Draft` (`is_published = false`, never auto-published).
    - `Soft Delete`: Clears `archived_at = null` and `is_published = false` inside `DB::transaction()` with `lockForUpdate()`, then sets `deleted_at`.
    - `Restore`: Checks `active_slug` collision before restoring; returns to `Draft` (`is_published = false`), never stealing an active slug.
  - **Defect Found (`QA-ADM-004`):** `Product::isPubliclyVisible()` requires `$this->price > 0`, while `Product::scopePubliclyVisible()` and admin validation allow `price = 0`.
  - **Defect Found (`QA-ADM-005`):** In `ProductController@index`, the default `lifecycle=active` tab (`"Semua Aktif"`) does not filter `whereNull('archived_at')`, so archived products also appear there.

### 4.5 Product Image Gallery (`FR-015`, `SEC-005`)
- **Verification Method:** Automated Feature tests (`AdminProductGalleryTest`), static inspection (`ProductImageController`, `ProductImageService`, `UploadProductImagesRequest`, `ReorderProductImagesRequest`, `CleanupOrphanProductImages`), and live browser verification.
- **Results:**
  - Upload validates MIME/extension (`jpg,jpeg,png,webp`), max size (`5120` KB), max dimensions (`4096x4096`), max `10` files, and real binary image content via `@getimagesize()`. Spoofed `.php` files are rejected.
  - Converts valid images to WebP (with GD fallback) and stores under `products/{uuid}.webp` on `config('catalog.image_disk', 'public')`.
  - Uploading new images never silently replaces an existing primary image.
  - `setPrimary()` and `reorder()` preserve the single-primary invariant (`uq_product_images_primary` virtual column).
  - Deleting a primary image promotes the next image (`ORDER BY sort_order ASC, id ASC`) atomically inside `DB::transaction()`.
  - Deleting the last image of a `Published` product is rejected (`DomainException` -> validation error).
  - Physical file deletion executes inside `DB::afterCommit()`, and I/O failures are recorded in `failed_image_deletions` (atomic `insertOrIgnore` / `increment('attempts')`) for safe retry via `php artisan catalog:cleanup-orphan-images`.
  - **Defect Found (`QA-ADM-001`):** In the local environment, `public/storage` symlink does not exist, causing `/storage/products/*.webp` to return `HTTP 403 Forbidden` in the browser and rendering broken `<img>` thumbnails.

### 4.6 WhatsApp Template Management (`FR-007`–`FR-011`)
- **Verification Method:** Static inspection (`routes/web.php`, `app/Services/WhatsApp/*`, `dashboard.blade.php`, `admin.blade.php`) and automated service/model tests (`WhatsAppTemplateModelsTest`, `TemplateLifecycleServiceTest`, `TemplateValidatorTest`, `TemplateRendererTest`, `WhatsAppLinkGeneratorTest`, `WhatsAppVariableRegistryTest`).
- **Results:**
  - **Backend Domain Services:** `TemplateValidator` (blocks `<?php`, `@php`, `{!! !!}`, unknown placeholders, unbalanced braces), `TemplateRenderer` (single-pass `strtr()` plain-text substitution, no `eval()`/`Blade`), and `TemplateLifecycleService` (atomic `activate()`/`delete()` per context, prohibits direct `deactivate()` or deleting active template) are implemented and pass `45` unit/feature tests.
  - **Admin UI / HTTP Layer (`QA-ADM-003`):** **NOT IMPLEMENTED.** No routes, controllers, Form Requests, or Blade views exist for listing, creating, editing, previewing, or activating WhatsApp templates in `/admin`. Only disabled `"Segera"` placeholders appear in navigation.

### 4.7 WhatsApp Settings (`FR-018`)
- **Verification Method:** Static inspection (`config/whatsapp.php`, `routes/web.php`, `docs/requirements/BUSINESS-DECISION-REGISTER.md`).
- **Results:**
  - `config/whatsapp.php` reads `WHATSAPP_BUSINESS_NUMBER` and `WHATSAPP_BUSINESS_NAME` from `.env`.
  - **Admin UI / HTTP Layer (`QA-ADM-003`):** **NOT IMPLEMENTED.** No `/admin` settings page, route, or DB persistence exists for configuring the WhatsApp number via UI.
  - `OQ-001` (official business WhatsApp number) and `OQ-005` (single vs. multiple numbers) remain `PENDING BUSINESS CONFIRMATION` (**BLOCKED**).

---

## 5. Authentication and Authorization Results

- **Boundary Separation (`SEC-002`):** All `23` admin resource routes sit inside `Route::middleware('auth')->middleware(EnsureAdminAuthorized::class)`. `POST /admin/logout` sits inside `auth` only so an unauthorized (`403`) authenticated user can still log out.
- **Local-Only Dev Sandbox Restriction:** `EnsureAdminAuthorized` permits access **only** when `app()->environment('local')` AND `config('admin.dev_admin_email')` is non-empty AND `hash_equals()` matches the normalized authenticated user's email.
- **Production Fail-Closed Behavior:** Outside `local` (e.g., `production`, `staging`), even a user matching `DEV_ADMIN_EMAIL` (even with `APP_DEBUG=true`) receives `HTTP 403`. Verified by `AdminDashboardTest`, `AdminCategoryCrudTest`, `AdminProductCrudTest`.
- **Status of `OQ-006`:** Remains `PENDING BUSINESS CONFIRMATION` — production admin RBAC/access is intentionally **BLOCKED** until `OQ-006` is resolved.

---

## 6. Data Integrity Results

- **Database Constraints:**
  - `categories.slug` has `uq_categories_slug`.
  - `products.category_id` has `restrictOnDelete()` FK (`ON DELETE RESTRICT`).
  - `products.active_slug` virtual column (`CASE WHEN deleted_at IS NULL THEN slug ELSE NULL END`) has `uq_products_active_slug`.
  - `product_images.product_id` has `restrictOnDelete()` FK.
  - `product_images.primary_product_id` virtual column (`CASE WHEN is_primary = 1 THEN product_id ELSE NULL END`) has `uq_product_images_primary`.
  - `whatsapp_templates.active_context_id` virtual column has `uq_wa_templates_active_context`.
- **Transaction Boundaries & Rollback:**
  - `ProductLifecycleService::publish()`, `softDelete()`, `restore()` and `ProductImageService::upload()`, `setPrimary()`, `reorder()`, `delete()` execute inside `DB::transaction()` with `lockForUpdate()`.
  - `ProductImageService::delete()` defers physical file removal to `DB::afterCommit()`, and `AdminProductGalleryTest` verifies that a DB exception inside the transaction rolls back without deleting the physical file.
- **Unverified Engine Gap (`QA-ADM-007`):** All tests and local execution ran on SQLite; MySQL `8.0+` InnoDB `FOR UPDATE` locking and generated virtual column behavior were not tested against a live MySQL instance.

---

## 7. Security Findings

| Security Area | Observed Control | Result |
|---|---|---|
| **Guest & Unauthorized Access** | `auth` middleware redirects guests to `/admin/login`; `EnsureAdminAuthorized` returns `403` | **PASS** (local fail-closed verified) |
| **HTTP Method Restrictions** | State-changing routes use `POST`, `PUT`, `PATCH`, `DELETE` only | **PASS** |
| **CSRF Protection** | `@csrf` in all admin forms; `POST` without token returns `419` (`AdminCategoryCrudTest`) | **PASS** |
| **Input Validation & Mass Assignment** | All endpoints use Form Requests; models use `#[Fillable]` excluding `active_slug`, `primary_product_id`, `is_published` on create | **PASS** |
| **XSS Exposure** | Blade `{{ }}` escaping used throughout `resources/views/pages/admin/*` and `layouts/admin.blade.php`; no `{!! !!}` on untrusted input | **PASS** (static inspection) |
| **IDOR Risks** | `ProductImageService::setPrimary()` and `delete()` explicitly verify `$image->product_id === $product->id`; `reorder()` intersects against `$existingIds` | **PASS** |
| **File Upload Validation** | Extension/MIME/size/dimension validation + `@getimagesize()` binary check + randomized UUID filenames | **PASS** |
| **Error Leakage & Secrets** | `CategoryController@destroy` catches `23000` without leaking SQL; `User` hides `password` & `remember_token` | **PASS** |

---

## 8. Browser Verification Results

Executed via headless Chromium (`browser` subagent) against `php artisan serve --host=127.0.0.1 --port=8095` (`APP_ENV=local`, SQLite).

- **Console Errors:** `0` across all visited pages.
- **Failed Network Requests:** `GET /storage/products/f46ff035-9aa6-4070-90a5-7bd0633ed959.webp` returned **`HTTP 403 Forbidden`** whenever `/admin/products/1/edit` rendered the uploaded image (`QA-ADM-001`). No other `4xx`/`5xx` requests occurred.
- **Verified Live Flows:**
  1. Guest redirect `/admin -> /admin/login`, invalid login error, valid login to `/admin`.
  2. Dashboard empty state, `0` metrics, navigation links, and disabled `"Segera"` items.
  3. Desktop (`1280x800`) and Mobile (`390x844`) responsive layouts: `0` horizontal overflow.
  4. Category empty state, create active category (`QA Kue Basah`), **reproduced unchecked `is_active` bug** (`QA Test Nonaktif` created as `Aktif`), edit, toggle active/inactive, delete.
  5. Product empty state, create Draft (`QA Klepon`), publish-without-image validation error, upload `qa-test-image.png`, publish (`Tayang`), archive (`Diarsipkan`), unarchive (`Draf`), soft-delete (`Tempat Sampah`), restore (`Draf`), delete gallery image, re-soft-delete.
  6. Logout (`Keluar`) -> `/admin/login`, followed by `/admin` redirect confirming session invalidation.

---

## 9. Automated Test Results

All PHPUnit runs executed cleanly via `php vendor/bin/phpunit` against SQLite (`:memory:`):

| Scope | Exact Command | Exit Code | Tests / Passed / Failed / Skipped | Assertions | Duration |
|---|---|---|---|---|---|
| **Focused Admin Feature Tests** | `php vendor/bin/phpunit tests/Feature/AdminAuthenticationTest.php tests/Feature/AdminDashboardTest.php tests/Feature/AdminCategoryCrudTest.php tests/Feature/AdminProductCrudTest.php tests/Feature/AdminProductGalleryTest.php` | `0` | `33` / `33` / `0` / `0` | `209` | `5,949 ms` |
| **WhatsApp Model & Service Tests** | `php vendor/bin/phpunit tests/Feature/WhatsAppTemplateModelsTest.php tests/Unit/TemplateLifecycleServiceTest.php tests/Unit/TemplateRendererTest.php tests/Unit/TemplateValidatorTest.php tests/Unit/WhatsAppLinkGeneratorTest.php tests/Unit/WhatsAppVariableRegistryTest.php` | `0` | `45` / `45` / `0` / `0` | `176` | `1,943 ms` |
| **Full PHPUnit Suite** | `php vendor/bin/phpunit` | `0` | `113` / `113` / `0` / `0` | `576` | `11,669 ms` |

*(Note: Running `php artisan test` inside the restricted Windows sandbox failed to open `vendor/autoload.php` due to PHP `is_readable()` returning `false` under sandbox ACLs; `php vendor/bin/phpunit` executed unsandboxed ran all 113 tests cleanly.)*

---

## 10. Unverified Areas and Limitations

1. **WhatsApp Template & Settings Admin UI (`FR-007`–`FR-011`, `FR-018`):** Cannot be tested via HTTP or browser because routes, controllers, and views are not implemented.
2. **Production Admin Authorization (`OQ-006`):** Intentionally blocked (`403`) outside `local` environment; production RBAC/admin login cannot be verified until `OQ-006` is decided.
3. **MySQL `8.0+` Concurrency & Virtual Columns:** Generated columns (`active_slug`, `primary_product_id`, `active_context_id`) and InnoDB `FOR UPDATE` locking were not tested on a live MySQL `8.0+` database.
4. **Concurrent Browser Double-Submit / Race Conditions:** Parallel HTTP race conditions (e.g., simultaneous category delete + product insert, or concurrent primary image switches) were only partially covered via mocked `QueryException` tests in PHPUnit.
5. **Image Storage Failure & Retry via Browser:** Simulated via `Mockery` in `AdminProductGalleryTest`, not triggered on real disk I/O in the browser.

---

## 11. Findings

### `QA-ADM-001` — Uploaded Product Gallery Images Return HTTP 403 Forbidden (Missing `public/storage` Symlink)
- **Severity:** High
- **Affected File & Line:** `config/catalog.php:13`, `resources/views/pages/admin/products/edit.blade.php:205`, `app/Models/Product.php:125-127`, `public/storage` (missing)
- **Reproduction or Evidence:** In live browser QA on `http://127.0.0.1:8095/admin/products/1/edit`, uploading `qa-test-image.png` succeeded (`"1 gambar berhasil diunggah."`), but `GET /storage/products/f46ff035-9aa6-4070-90a5-7bd0633ed959.webp` returned `HTTP 403 Forbidden`. `Test-Path public/storage` returned `False`.
- **Expected Behavior:** Uploaded gallery images should load with `HTTP 200` in both the admin gallery and public storefront.
- **Actual Behavior:** Image requests return `HTTP 403 Forbidden` and render broken `<img>` icons.
- **Risk and Impact:** Administrators cannot visually verify uploaded product photos; public storefront product images also fail to render.
- **Recommended Remediation:** Run `php artisan storage:link` in deployment/setup scripts and document it as a required environment check (or add a health check / fallback warning in the admin panel if `public/storage` is missing).

### `QA-ADM-002` — Category `is_active` Unchecked Checkbox Ignored on Create
- **Severity:** Medium
- **Affected File & Line:** `app/Http/Requests/Admin/StoreCategoryRequest.php:25`, `resources/views/pages/admin/categories/create.blade.php:74-80`
- **Reproduction or Evidence:** On `/admin/categories/create`, unchecking `"Aktifkan di navigasi publik"` and submitting `"QA Test Nonaktif"` caused the browser to omit `is_active` from the `POST` body. `StoreCategoryRequest::prepareForValidation()` executes `'is_active' => $this->boolean('is_active', true)`, defaulting omitted input to `true`. Observed in live browser QA: `"QA Test Nonaktif"` was created with status `"Aktif"`.
- **Expected Behavior:** Unchecking `"Aktifkan di navigasi publik"` should create the category with `is_active = false` (`Nonaktif`).
- **Actual Behavior:** Category is always created with `is_active = true` when submitted from the HTML form.
- **Risk and Impact:** Admins cannot create an inactive/draft category directly and must perform an extra `"Nonaktifkan"` step afterward.
- **Recommended Remediation:** Add `<input type="hidden" name="is_active" value="0">` before the checkbox in `categories/create.blade.php` (and `categories/edit.blade.php` for consistency) and use `$this->boolean('is_active')` in `StoreCategoryRequest`.

### `QA-ADM-003` — WhatsApp Template Management (`FR-007`–`FR-011`) and Settings (`FR-018`) Admin UI Not Implemented
- **Severity:** High
- **Affected File & Line:** `routes/web.php:30-81`, `resources/views/layouts/admin.blade.php:65-75`, `resources/views/pages/admin/dashboard.blade.php:181-197`
- **Reproduction or Evidence:** `php artisan route:list --path=admin` lists `26` routes; zero routes exist for WhatsApp templates or WhatsApp settings. Sidebar and dashboard show static `"Segera"` badges.
- **Expected Behavior:** Authenticated admins can list, create, edit, preview (`FR-011`), and activate (`FR-007`) WhatsApp templates, and configure/validate the official WhatsApp number (`FR-018`).
- **Actual Behavior:** No HTTP endpoints or UI exist; only backend domain services (`TemplateLifecycleService`, `TemplateValidator`, `TemplateRenderer`) and `config/whatsapp.php` exist.
- **Risk and Impact:** Non-technical administrators cannot manage WhatsApp message templates or update the business WhatsApp number without developer intervention / `.env` edits.
- **Recommended Remediation:** Implement `WhatsAppTemplateController` and `WhatsAppSettingsController` (once `OQ-001`, `OQ-005`, `OQ-006`, `OQ-011` are confirmed), or formally mark these UIs as post-MVP in the SRS/BDR.

### `QA-ADM-004` — Inconsistency Between `Product::scopePubliclyVisible()` and `Product::isPubliclyVisible()` on `price = 0`
- **Severity:** Medium
- **Affected File & Line:** `app/Models/Product.php:95-113`, `app/Http/Requests/Admin/StoreProductRequest.php:46`, `app/Http/Requests/Admin/UpdateProductRequest.php:50`
- **Reproduction or Evidence:** `StoreProductRequest` and `UpdateProductRequest` allow `price >= 0`, and `Product::scopePubliclyVisible()` does not filter `price > 0`, whereas `Product::isPubliclyVisible()` enforces `&& $this->price > 0`.
- **Expected Behavior:** Public visibility predicates and admin price validation should agree on whether `price = 0` is valid and publicly visible.
- **Actual Behavior:** A published product with `price = 0` would be returned by `scopePubliclyVisible()` queries but fail `isPubliclyVisible()` checks.
- **Risk and Impact:** Potential inconsistent behavior between catalog/landing queries and cart/checkout revalidation if a `0`-price product is published.
- **Recommended Remediation:** Align both `scopePubliclyVisible()` and `isPubliclyVisible()` (or enforce `min:1` in product requests if free products are disallowed).

### `QA-ADM-005` — Default `"Semua Aktif"` Product Tab Includes Archived Products
- **Severity:** Low
- **Affected File & Line:** `app/Http/Controllers/Admin/ProductController.php:26-40`, `resources/views/pages/admin/products/index.blade.php:19-25`
- **Reproduction or Evidence:** `ProductController@index` defaults `$lifecycle = 'active'`, which applies no `whereNull('archived_at')` filter (unlike `published` and `draft`).
- **Expected Behavior:** Either the tab label should reflect `"Semua (Non-Sampah)"` or `lifecycle=active` should exclude archived items.
- **Actual Behavior:** Archived products appear under both `"Semua Aktif"` and `"Diarsipkan"`.
- **Risk and Impact:** Minor operator confusion when filtering active vs. archived catalog items.
- **Recommended Remediation:** Clarify the tab label to `"Semua"` or add `whereNull('archived_at')` for `lifecycle === 'active'`.

### `QA-ADM-006` — Missing Confirmation Prompts on Destructive Deletes & Minor Select Arrow Wrapping
- **Severity:** Low
- **Affected File & Line:** `resources/views/pages/admin/categories/index.blade.php:95-104`, `resources/views/pages/admin/categories/edit.blade.php:121-130`, `resources/views/pages/admin/products/edit.blade.php:276-285`, `resources/views/pages/admin/products/index.blade.php:52-63`
- **Reproduction or Evidence:** Observed in live browser QA: clicking `Hapus` on a category or gallery image submits the `DELETE` form immediately without confirmation; `<select>` elements wrap the dropdown arrow onto a second line.
- **Expected Behavior:** Destructive actions should prompt for confirmation; `<select>` controls should render cleanly on one line.
- **Actual Behavior:** Single accidental click deletes unreferenced categories or gallery images immediately.
- **Risk and Impact:** Accidental data/image loss by non-technical operators.
- **Recommended Remediation:** Add lightweight `onsubmit="return confirm(...)"` or accessible confirmation modals on `DELETE` forms and adjust `<select>` CSS padding/appearance.

### `QA-ADM-007` — MySQL `8.0+` Virtual Columns and `FOR UPDATE` Locking Unverified
- **Severity:** Informational
- **Affected File & Line:** `database/migrations/2026_12_07_000002_create_whatsapp_templates_table.php:22-29`, `2026_12_07_000004_create_products_table.php:21-35`, `2026_12_07_000005_create_product_images_table.php:23-32`
- **Reproduction or Evidence:** `phpunit.xml` and `.env` both use `sqlite`.
- **Expected Behavior:** Generated virtual columns and InnoDB `FOR UPDATE` transactions behave identically in staging/production MySQL `8.0+`.
- **Actual Behavior:** Verified only on SQLite.
- **Risk and Impact:** Low-probability dialect differences under concurrent MySQL writes.
- **Recommended Remediation:** Execute the PHPUnit suite against a staging MySQL `8.0+` database prior to production launch.

---

## 12. Prioritized Remediation Backlog

1. **[P0 / Blocker]** Resolve pending Business Decisions (`OQ-001`, `OQ-006`, `OQ-013`, `OQ-015`) in `BUSINESS-DECISION-REGISTER.md`.
2. **[P1 / High]** Run `php artisan storage:link` in all environments and verify `public/storage` serves `/storage/products/*.webp` with `HTTP 200` (`QA-ADM-001`).
3. **[P1 / High]** Implement Admin WhatsApp Template Management (`FR-007`–`FR-011`) and WhatsApp Settings (`FR-018`) UI/controllers, or formally adjust SRS scope (`QA-ADM-003`).
4. **[P2 / Medium]** Fix `StoreCategoryRequest` / `categories/create.blade.php` unchecked `is_active` bug (`QA-ADM-002`).
5. **[P2 / Medium]** Align `Product::isPubliclyVisible()`, `Product::scopePubliclyVisible()`, and product price validation (`QA-ADM-004`).
6. **[P2 / Medium]** Run full PHPUnit suite against MySQL `8.0+` staging DB (`QA-ADM-007`).
7. **[P3 / Low]** Refine `ProductController@index` `active` tab semantics (`QA-ADM-005`), add delete confirmation prompts, and fix `<select>` arrow wrapping (`QA-ADM-006`).

---

## 13. Final Verdict

**PASS WITH CONDITIONS**

The implemented Admin Dashboard modules (Authentication/Session, Dashboard, Category CRUD, Product CRUD & Lifecycle, and Product Image Gallery service logic) are well-structured, secure against CSRF/XSS/IDOR/mass-assignment, and pass all **113** automated PHPUnit tests (**576** assertions). However, production readiness is conditioned on:
1. Fixing the missing `public/storage` symlink (`QA-ADM-001`) and category `is_active` create bug (`QA-ADM-002`).
2. Aligning the `price = 0` visibility invariant (`QA-ADM-004`).
3. Implementing the missing WhatsApp Template & Settings Admin UIs (`QA-ADM-003`) or formally deferring them.
4. Resolving pending Business Decisions (`OQ-001`, `OQ-006`) and verifying MySQL `8.0+` execution (`QA-ADM-007`).
