# Phase 06.8 — Public Catalog & WhatsApp Cart Implementation Report

**Project:** Dapoer Malika Banyuwangi  
**Date:** 2026-12-07  
**Scope:** Public shopping workflow (`Landing Page -> Product Catalog -> Product Detail -> Session Cart -> Checkout Validation -> WhatsApp Click-to-Chat`)

---

## 1. Summary of Implemented Functionality

1. **Canonical Public Product Visibility (`Product::scopePubliclyVisible` & `isPubliclyVisible`):**
   - Enforced uniformly across `HomeController`, `CatalogController`, `CartService`, `EloquentWhatsAppProductProvider`, and `SitemapController`:
     - `products.is_published = true`
     - `products.is_available = true`
     - `products.archived_at IS NULL`
     - `products.deleted_at IS NULL`
     - `categories.is_active = true`
   - Any draft, unavailable, archived, soft-deleted, or inactive-category product is excluded from `/` featured cards, `/products` catalog listings, `/sitemap.xml`, and returns HTTP `404` on `/products/{slug}`.

2. **Database-Backed Featured Products (`HomeController`):**
   - Landing page `/` loads featured publicly visible products (falling back to latest publicly visible products) and links directly to `route('products.show', $product->slug)` and `route('catalog.index')`.

3. **Public Catalog, Category Filtering, Search & Pagination (`CatalogController@index`):**
   - Route: `GET /products` (`catalog.index`).
   - Renders active category filter pills (`categories.is_active = true`), keyword search (`?q=...` with escaped `LIKE` wildcards across `name` and `description`), and 12-item pagination (`withQueryString()`).
   - Unknown or inactive `?category=` slugs yield an empty result without leaking hidden categories.

4. **Product Detail & Image Gallery (`CatalogController@show`):**
   - Route: `GET /products/{slug}` (`products.show`).
   - Displays full product details, primary-first image gallery with progressive-enhancement thumbnail switching (`resources/js/app.js`), related products in the same category, JSON-LD `Product` structured data (`priceCurrency: "IDR"`), add-to-cart form, and optional WhatsApp inquiry link (`availability_inquiry` / `product_inquiry`) when `WHATSAPP_BUSINESS_NUMBER` and an active template are configured.

5. **Session-Based Cart (`CartService` & `CartController`):**
   - Routes: `GET /cart`, `POST /cart/items`, `PATCH /cart/items/{product}`, `DELETE /cart/items/{product}`, `DELETE /cart`, `POST /cart/checkout`.
   - Stores **only** `product_id => quantity` in Laravel HTTP session (`dapoer_cart.items`); zero `carts`, `cart_items`, `orders`, or `order_items` database tables were created (`ADR-009`).
   - Duplicate product additions merge quantities on the existing line.
   - Server-side price calculation and stale-item revalidation run on every `GET /cart` and `POST /cart/checkout` via a single eager-loaded DB query (`Product::withTrashed()->with(['category', 'primaryImage', 'images'])`).
   - Stale/unavailable items are flagged with a clear Indonesian reason, excluded from `subtotalIdr`, and block checkout until removed.

6. **Multi-Product WhatsApp Checkout (`WhatsAppLinkGenerator::generateForCart` & `EloquentWhatsAppProductProvider`):**
   - Bound `WhatsAppProductProviderInterface` to `EloquentWhatsAppProductProvider` in `AppServiceProvider`.
   - Uses existing `TemplateLifecycleService::renderActive('order', ...)` (`TemplateRenderer` single-pass `strtr()` substitution) with server-computed `order_items` and `order_total`, plus sanitized optional `customer_name`.
   - Preserves the session cart after generating the WhatsApp handoff (`ADR-009`).
   - Displays a clear unconfigured-state notice on `/cart` and rejects checkout cleanly when `WHATSAPP_BUSINESS_NUMBER` is not configured or no active `order` template exists—never inventing a fallback phone number.

---

## 2. Verification Results

- **Focused Public Tests (`php artisan test tests/Feature/PublicCatalogTest.php tests/Feature/PublicCartAndCheckoutTest.php tests/Feature/PublicLandingPageTest.php`):** **Passed** — `12` tests, `89` assertions, `0` failures.
- **Full PHPUnit Suite (`php artisan test`):** **Passed** — `106` tests, `544` assertions, `0` failures (`12053ms`).
- **Vite Production Build (`npm run build`):** **Passed** (`app-Dcwxs6W5.css` `65.16 kB`, `app-Vz7dFNAs.js` `1.09 kB` in `446ms`).
- **Headless Chromium Verification:** Verified HTTP `200` on `/`, `/products`, `/cart`, and `/admin/login` with desktop (`1280x800`) and mobile (`390x844`) DOM rendering.

---

## 3. Files Added & Modified

- **Models & Providers:** `app/Models/Product.php`, `app/Providers/AppServiceProvider.php`
- **Services:** `app/Services/Cart/CartLine.php`, `app/Services/Cart/CartSummary.php`, `app/Services/Cart/CartMutationResult.php`, `app/Services/Cart/CartService.php`, `app/Services/WhatsApp/EloquentWhatsAppProductProvider.php`, `app/Services/WhatsApp/WhatsAppLinkGenerator.php`
- **Controllers & Requests:** `app/Http/Controllers/Public/HomeController.php`, `app/Http/Controllers/Public/CatalogController.php`, `app/Http/Controllers/Public/CartController.php`, `app/Http/Controllers/Public/SitemapController.php`, `app/Http/Requests/Public/AddToCartRequest.php`, `app/Http/Requests/Public/UpdateCartItemRequest.php`, `app/Http/Requests/Public/CheckoutCartRequest.php`
- **Routes & Views:** `routes/web.php`, `resources/js/app.js`, `resources/views/components/public/header.blade.php`, `resources/views/components/public/footer.blade.php`, `resources/views/components/public/featured-products.blade.php`, `resources/views/pages/home.blade.php`, `resources/views/pages/public/catalog.blade.php`, `resources/views/pages/public/product-detail.blade.php`, `resources/views/pages/public/cart.blade.php`, `resources/views/pages/public/checkout-handoff.blade.php`
- **Tests:** `tests/Feature/PublicCatalogTest.php`, `tests/Feature/PublicCartAndCheckoutTest.php`
