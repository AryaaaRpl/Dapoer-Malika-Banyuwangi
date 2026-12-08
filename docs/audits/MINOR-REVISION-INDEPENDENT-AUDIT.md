# Minor Revision — Independent Security & Functional Audit

**Project:** Dapoer Malika Banyuwangi  
**Reference:** [`MINOR-REVISION-REPORT.md`](file:///c:/Users/Aryaaa/Downloads/Dapoer-Malika-Banyuwangi/docs/backend/MINOR-REVISION-REPORT.md)  
**Mode:** STRICT READ-ONLY  
**Date:** 2026-12-08  
**Final Verdict:** **PASS**

---

## 1. Files Inspected

- `resources/views/pages/admin/products/create.blade.php` (`lines 74–98`)
- `resources/views/pages/admin/products/edit.blade.php` (`lines 73–97`)
- `resources/js/app.js` (`lines 62–111`)
- `app/Http/Requests/Admin/StoreProductRequest.php`
- `app/Http/Requests/Admin/UpdateProductRequest.php`
- `app/Models/Product.php`
- `database/migrations/2026_12_07_000004_create_products_table.php`
- `app/Http/Middleware/EnsureAdminAuthorized.php`
- `app/Http/Controllers/Admin/DashboardController.php` (`lines 12–70`)
- `app/Http/Controllers/Admin/AuthController.php`
- `routes/web.php`
- `resources/views/layouts/admin.blade.php`
- `resources/views/components/public/header.blade.php`
- `tests/Feature/AdminProductCrudTest.php`, `tests/Feature/AdminDashboardTest.php`, `tests/Feature/AdminAuthenticationTest.php`

---

## 2. Requirement Traceability

| Scope | Requirement | Verified Implementation | Status |
|---|---|---|---|
| **A. Rupiah Price Input** | Display `Rp 25.000` with `.` separator; submit raw integer `25000` | `Rp` prefix + `#price_display` (`data-rupiah-input`) + hidden `input[name="price"]`; `StoreProductRequest` / `UpdateProductRequest` (`integer\|min:0\|max:1000000000`) | **PASS** |
| **A. Rupiah Price Input** | Edit formats DB value; validation errors preserve `old('price')`; `0` and large integers work without rounding | Blade `number_format((int) $rawPrice, 0, ',', '.')` + string-regex JS formatter (no `Number()` rounding) | **PASS** |
| **B. Admin Public Preview** | Authenticated authorized admin enters preview via dashboard link and sees `"Kembali ke Dashboard"` | `GET /admin/preview-public` (`admin.preview-public`) -> `session('admin_public_preview', true)` -> `/` | **PASS** |
| **B. Admin Public Preview** | Hidden from guests, unauthorized users, non-preview visits, non-local envs; logout & dashboard return clear state; no tokens exposed | `header.blade.php` checks `session('admin_public_preview') === true && EnsureAdminAuthorized::isAuthorized(auth()->user())`; `DashboardController::__invoke` forgets flag | **PASS** |
| **C. Regression** | All admin auth, product CRUD, public frontend tests, full PHPUnit suite, and Vite build pass | `125` passed, `0` failed, `722` assertions; `public/build/manifest.json` present | **PASS** |

---

## 3. Security Findings

- **`EnsureAdminAuthorized.php` Audit (`PASS`):**
  - `EnsureAdminAuthorized::isAuthorized(?Authenticatable $user)` (`lines 20–37`) preserves the exact fail-closed boundary: returns `false` for `null` users, non-`local` environments, empty `config('admin.dev_admin_email')`, or mismatched emails, using `hash_equals()` on normalized lowercase trimmed strings.
  - `handle()` (`lines 39–47`) enforces `self::isAuthorized($request->user())` and aborts `403` on failure.
  - `admin.preview-public` (`routes/web.php:42`) sits inside `Route::middleware('auth')->middleware(EnsureAdminAuthorized::class)`.
- **Public Header Gate (`header.blade.php:3–4` — `PASS`):**
  - Requires **both** `session('admin_public_preview') === true` AND `EnsureAdminAuthorized::isAuthorized(auth()->user())`. If a session expires, logs out (`AuthController::logout()` invalidates session), or `APP_ENV` changes to `production`, the control is not rendered.
- **No Token Exposure (`PASS`):** Zero authentication tokens, emails, or flags are exposed in URLs, HTML attributes, JS, or `localStorage`/`sessionStorage`.
- **Server-Side Price Validation (`PASS`):** `StoreProductRequest` and `UpdateProductRequest` validate `price` as `['required', 'integer', 'min:0', 'max:1000000000']`; formatted strings such as `'Rp 25.000'` are rejected (`422`).
- **No Critical/High/Medium Security Findings Identified.**

---

## 4. Functional Findings

### `MINOR-REV-001` — Price Edit Silently Retains Old Price When JavaScript Is Disabled
- **Severity:** **Low**
- **Affected Files & Lines:** `resources/views/pages/admin/products/create.blade.php:84-96`, `resources/views/pages/admin/products/edit.blade.php:83-95`, `resources/js/app.js:62-111`
- **Technical Evidence:** The visible `#price_display` input has no `name` attribute, while `input[name="price"]` is `type="hidden"`. Without JS executing `syncValues()`, typing into `#price_display` does not update `input[name="price"]`: on Create, `price` stays empty (validation rejects cleanly), whereas on Edit, `input[name="price"]` retains the previous `$product->price` and submits the unedited price silently.
- **Expected Behavior:** Either `<noscript>` guidance or server-side fallback if JS is unavailable.
- **Business/Technical Impact:** Low — modern admin browsers execute Vite JS, and no corrupted string can be persisted.
- **Recommendation:** Optional `<noscript>` warning or progressive enhancement fallback if no-JS admin editing is required.

### `MINOR-REV-002` — `GET` Method on `admin.preview-public` Sets Session UI Flag
- **Severity:** **Informational**
- **Affected Files & Lines:** `routes/web.php:42`, `app/Http/Controllers/Admin/DashboardController.php:64-69`
- **Technical Evidence:** `GET /admin/preview-public` sets `admin_public_preview = true` in the authenticated admin's session and redirects to `/`.
- **Assessment:** Acceptable for a benign UI navigation flag behind `auth` + `EnsureAdminAuthorized` (zero privilege escalation or data mutation). Multi-tab preview is governed by the single shared session (visiting `/admin` in another tab clears `admin_public_preview`).

---

## 5. Test Evidence

- **Full PHPUnit Suite (SQLite `:memory:`):**
  - Command: `php -d auto_prepend_file=vendor/autoload.php vendor/bin/phpunit -c .../scratch/phpunit.xml`
  - Result: Exit code `0` — `125` tests, `125` passed, `0` failed, `0` skipped, `722` assertions (`11,900 ms`).
- **PHP Syntax Lint (`php -l`):** `0` errors on `EnsureAdminAuthorized.php` and `DashboardController.php`.
- **Vite Build (`public/build/manifest.json`):** Present (`Test-Path public/build/manifest.json` -> `True`).
- **Browser Evidence (`MINOR-REVISION-REPORT.md` Section 5):** Prior headless Chromium run on `http://127.0.0.1:8098` verified guest hiding, desktop/mobile preview return, `Rp 25.000` create/edit formatting, and logout hiding with `0` console errors.

---

## 6. Severity Classification

- **Critical / High / Medium:** `0` findings.
- **Low:** `1` finding (`MINOR-REV-001` — no-JS edit fallback behavior).
- **Informational:** `1` observation (`MINOR-REV-002` — `GET` session preview flag / single-session tab behavior).

---

## 7. Production-Readiness Implications

- Both minor revisions are safe for production and do not weaken `EnsureAdminAuthorized` (`OQ-006` remains fail-closed `403` outside `local`), price integrity (`products.price` remains `unsignedBigInteger`), or public storefront isolation.

---

## 8. Final Verdict

**PASS**
