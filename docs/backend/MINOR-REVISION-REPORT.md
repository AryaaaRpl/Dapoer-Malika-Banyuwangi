# Minor Revision Report — Admin UX & Product Price Formatting

**Project:** Dapoer Malika Banyuwangi  
**Mode:** Controlled Implementation + Regression Testing  
**Date:** 2026-12-08  
**Final Verdict:** **PASS**

---

## 1. Requirement Traceability

| Revision | Requirement | Implementation | Verification |
|---|---|---|---|
| **Revision 1** | Indonesian Rupiah formatting (`Rp 25.000` with `.` separator) on Admin Product Create & Edit forms | `resources/views/pages/admin/products/create.blade.php`, `edit.blade.php`, `resources/js/app.js` | `AdminProductCrudTest`, Live Browser QA (`1280x800`) |
| **Revision 1** | Backend receives unformatted integer (`25000` / `0`), rejects formatted strings (`Rp 25.000`), preserves `old('price')` on validation failure | Hidden `input[name="price"]`, `StoreProductRequest`, `UpdateProductRequest` (`integer\|min:0`) | `AdminProductCrudTest::test_product_price_input_renders_rupiah_formatting_preserves_old_input_and_rejects_formatted_backend_strings` |
| **Revision 2** | `"Lihat Website Publik"` from Admin Dashboard enters public preview mode and shows `"Kembali ke Dashboard"` | `DashboardController::enterPublicPreview()`, `routes/web.php` (`admin.preview-public`), `layouts/admin.blade.php`, `components/public/header.blade.php` | `AdminDashboardTest::test_admin_public_preview_shows_return_to_dashboard_only_for_authorized_preview_sessions`, Live Browser QA (`1280x800` & `390x844`) |
| **Revision 2** | Hidden from guests, unauthorized users, non-preview visits, and non-local environments; preserves `EnsureAdminAuthorized` | `EnsureAdminAuthorized::isAuthorized()`, `DashboardController::__invoke()` clears `admin_public_preview`, `AuthController::logout()` invalidates session | `AdminDashboardTest`, Live Browser QA |

---

## 2. Implementation Details

### Revision 1 — Indonesian Rupiah Formatting (`Rp 25.000`)
- **UI & Form Structure (`create.blade.php`, `edit.blade.php`):**
  - Replaced `<input type="number" name="price">` with a visual `Rp` prefix badge + `<input id="price_display" type="text" inputmode="numeric" data-rupiah-input data-rupiah-target="price">` paired with `<input type="hidden" id="price" name="price">`.
  - Server-side Blade initialization formats `old('price')` (create) and `old('price', $product->price)` (edit) using `number_format((int) $rawPrice, 0, ',', '.')` so existing DB values and validation-error `old()` values render formatted immediately without waiting for JS.
- **Client-Side Formatter (`resources/js/app.js`):**
  - Strips non-digit characters (`\D+`), normalizes leading zeros (`'0'` preserved, `'00025000'` -> `'25000'`), formats thousands with `.` (`\B(?=(\d{3})+(?!\d))`), updates the hidden `price` input, and preserves caret position from the right during mid-string edits.
  - Syncs hidden `price` on form `submit` as a safeguard.
- **Backend Integrity:** `StoreProductRequest` and `UpdateProductRequest` continue to enforce `'price' => ['required', 'integer', 'min:0', 'max:1000000000']`; `products.price` remains `unsignedBigInteger`.

### Revision 2 — Return to Admin Dashboard from Public Website
- **Authenticated Preview Entry (`routes/web.php`, `DashboardController.php`):**
  - Registered `GET /admin/preview-public` (`admin.preview-public`) inside `Route::middleware('auth')->middleware(EnsureAdminAuthorized::class)`.
  - `DashboardController::enterPublicPreview()` sets `session('admin_public_preview', true)` and redirects to `route('home')`.
  - `DashboardController::__invoke()` calls `$request->session()->forget('admin_public_preview')` so returning to the dashboard resets preview state.
- **Public Header Control (`components/public/header.blade.php`, `EnsureAdminAuthorized.php`):**
  - Extracted `EnsureAdminAuthorized::isAuthorized(?Authenticatable $user): bool`.
  - `header.blade.php` renders `"Kembali ke Dashboard"` (`href="{{ route('admin.dashboard') }}"`) in both desktop nav and `#mobile-primary-nav` **only** when `session('admin_public_preview') === true` AND `EnsureAdminAuthorized::isAuthorized(auth()->user())` is `true`.

---

## 3. Files Changed

- `app/Http/Middleware/EnsureAdminAuthorized.php`
- `app/Http/Controllers/Admin/DashboardController.php`
- `routes/web.php`
- `resources/views/layouts/admin.blade.php`
- `resources/views/components/public/header.blade.php`
- `resources/views/pages/admin/products/create.blade.php`
- `resources/views/pages/admin/products/edit.blade.php`
- `resources/js/app.js`
- `tests/Feature/AdminProductCrudTest.php`
- `tests/Feature/AdminDashboardTest.php`
- `docs/backend/MINOR-REVISION-REPORT.md` *(new report)*

---

## 4. Test Cases and Results

- **PHP Syntax Lint (`php -l`):** `0` syntax errors across `EnsureAdminAuthorized.php`, `DashboardController.php`, `routes/web.php`, `AdminProductCrudTest.php`, and `AdminDashboardTest.php`.
- **Full PHPUnit Suite (`php vendor/bin/phpunit`, SQLite `:memory:`):** `125` tests, `125` passed, `0` failed, `0` skipped, `722` assertions (`10,793 ms`), exit code `0`.
  - `AdminProductCrudTest::test_product_price_input_renders_rupiah_formatting_preserves_old_input_and_rejects_formatted_backend_strings` — **PASSED**
  - `AdminDashboardTest::test_admin_public_preview_shows_return_to_dashboard_only_for_authorized_preview_sessions` — **PASSED**
  - All `AdminAuthenticationTest`, `PublicLandingPageTest`, `PublicCatalogTest`, `PublicCartAndCheckoutTest`, and `WhatsApp*` tests — **PASSED**
- **Vite Production Build (`npm run build`):** Passed (`1.15 s`), generating `app-Com4CBYw.css` (`80.48 kB`) and `app-CTvfIADZ.js` (`1.82 kB`).
- **Routes (`php artisan route:list --path=admin`):** `37` admin routes registered cleanly including `admin.preview-public`.

---

## 5. Browser Verification

Executed via headless Chromium against `http://127.0.0.1:8098` (`0` console errors, `0` failed network requests):

1. **Guest Check:** Visited `http://127.0.0.1:8098/` -> `"Kembali ke Dashboard"` not rendered (`count = 0`).
2. **Admin Preview & Mobile/Desktop Return:** Logged in as `admin@dapoermalika.test`, clicked `"Lihat Website Publik"` -> `/` rendered `"Kembali ke Dashboard"` in desktop header (`1280x800`) and inside `#mobile-primary-nav` (`390x844`, `375.2px <= 390px`, `0` horizontal overflow); clicking `"Kembali ke Dashboard"` returned to `/admin` (`HTTP 200`).
3. **Rupiah Price Formatting:** On `/admin/products/create`, verified `Rp` prefix, typed `25000` -> `#price_display` formatted to `"25.000"`, typed `abc` -> stripped without corrupting `"25.000"`, submitted `"QA Rupiah Test"` -> `/admin/products/3/edit` rendered `#price_display = "25.000"` and `input[name="price"][value="25000"]`. Soft-deleted the temporary product afterward.
4. **Logout:** Clicked `"Keluar"` and visited `/` -> `"Kembali ke Dashboard"` no longer rendered (`count = 0`).

---

## 6. Security Considerations

- **No Token Exposure:** Preview state uses Laravel's encrypted/server-side HTTP session (`admin_public_preview = true`); zero tokens or admin identifiers are placed in URLs, HTML, JS, or `localStorage`.
- **Fail-Closed Authorization Preserved:** `/admin/preview-public` and `/admin` both sit behind `auth` + `EnsureAdminAuthorized`, and `header.blade.php` re-verifies `EnsureAdminAuthorized::isAuthorized(auth()->user())` on every render.
- **No Unformatted String Persistence:** Backend Form Requests strictly reject formatted strings like `Rp 25.000` (`422` validation error), ensuring only non-negative integers reach `products.price`.

---

## 7. Remaining Limitations

- Production admin access (`OQ-006`) remains intentionally fail-closed (`403`) outside `APP_ENV=local` until Business Owner confirmation.
- Database schema was not modified (`products.price` remains `unsignedBigInteger`).
