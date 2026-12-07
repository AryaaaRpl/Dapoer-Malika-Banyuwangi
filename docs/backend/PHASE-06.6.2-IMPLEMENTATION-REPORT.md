# PHASE 06.6.2 — ELOQUENT MODELS, RELATIONSHIPS, FACTORIES & MODEL TESTS REPORT

**Project:** Dapoer Malika Banyuwangi  
**Date:** 2026-12-07  
**Verdict:** **PASS WITH CONDITIONS**

---

## 1. File yang Dibuat / Diubah

### Dibuat
- `app/Models/Category.php`
- `app/Models/Product.php`
- `app/Models/ProductImage.php`
- `database/factories/CategoryFactory.php`
- `database/factories/ProductFactory.php`
- `database/factories/ProductImageFactory.php`
- `tests/Unit/CatalogModelsTest.php`
- `docs/backend/PHASE-06.6.2-IMPLEMENTATION-REPORT.md` (laporan ini)

*(Tidak ada file migrasi, controller, route, Blade view, dashboard, middleware authorization, service WhatsApp, maupun `BUSINESS-DECISION-REGISTER.md` yang diubah.)*

---

## 2. Model & Relasi

- **`Category` (`app/Models/Category.php`):**
  - `products()`: `HasMany` → `Product::class` (`category_id`).
- **`Product` (`app/Models/Product.php`):**
  - Menggunakan `HasFactory` dan `SoftDeletes`.
  - `category()`: `BelongsTo` → `Category::class` (`category_id`).
  - `images()`: `HasMany` → `ProductImage::class` (`product_id`), diurutkan `orderBy('sort_order')->orderBy('id')`.
  - `primaryImage()`: `HasOne` → `ProductImage::class` (`product_id`) dengan filter `where('is_primary', true)`.
- **`ProductImage` (`app/Models/ProductImage.php`):**
  - `product()`: `BelongsTo` → `Product::class` (`product_id`).

---

## 3. Fillable & Casts

| Model | `#[Fillable]` Attributes | `casts()` | Generated / Excluded Columns |
|---|---|---|---|
| **`Category`** | `name`, `slug`, `description`, `sort_order`, `is_active` | `sort_order => integer`, `is_active => boolean` | — |
| **`Product`** | `category_id`, `name`, `slug`, `description`, `price`, `is_available`, `is_published`, `is_featured`, `meta_title`, `meta_description`, `archived_at` | `category_id => integer`, `price => integer`, `is_available => boolean`, `is_published => boolean`, `is_featured => boolean`, `archived_at => datetime`, `deleted_at => datetime` | `active_slug` (virtual generated, read-only), `deleted_at` (dikelola `SoftDeletes`); tanpa kolom `status` redundan |
| **`ProductImage`** | `product_id`, `disk`, `path`, `alt_text`, `is_primary`, `sort_order`, `width`, `height`, `file_size_bytes` | `product_id => integer`, `is_primary => boolean`, `primary_product_id => integer`, `sort_order => integer`, `width => integer`, `height => integer`, `file_size_bytes => integer` | `primary_product_id` (virtual generated, read-only) |

---

## 4. Factory Coverage

- **`CategoryFactory`:** Menghasilkan nama dan slug unik sintetis, `sort_order = 0`, `is_active = true`, serta state `inactive()`.
- **`ProductFactory`:** Menghasilkan `category_id => Category::factory()`, harga integer Rupiah sintetis, slug unik sintetis, serta state `published()`, `unavailable()`, dan `featured()`.
- **`ProductImageFactory`:** Menghasilkan `product_id => Product::factory()`, path relatif sintetis (`products/synthetic-*.webp` tanpa membuat file fisik), default `is_primary = false` agar aman untuk multi-gambar tanpa melanggar `uq_product_images_primary`, serta state `primary()`.

---

## 5. Test Results

| Check | Command | Exit Code | Result |
|---|---|---|---|
| PHP Syntax | `php -l` pada 3 model + 3 factory + `CatalogModelsTest.php` | `0` | Passed — zero syntax errors |
| Migration Status | `php artisan migrate:status` | `0` | 8/8 migrations `Ran` |
| Model Tests | `php artisan test --filter=CatalogModelsTest` | `0` | **5 tests, 43 assertions passed** (`856ms`) |
| Full Suite | `php artisan test` | `0` | **78 tests, 331 assertions passed** (`4244ms`) |

---

## 6. Query Count Evidence (Anti-N+1)

`CatalogModelsTest::test_eager_loading_prevents_n_plus_one_queries_across_relations` memuat `3` produk (masing-masing memiliki `1` kategori, `1` primary image, dan `1` secondary image) menggunakan:

```php
Product::query()->with(['category', 'images', 'primaryImage'])->get();
```

Iterasi seluruh relasi (`$item->category->name`, `$item->images->count()`, `$item->primaryImage?->path`) dieksekusi dengan **tepat `4` query** (`1` query `products` + `1` query `categories` + `1` query `product_images` untuk `images` + `1` query `product_images` untuk `primaryImage`), tanpa query tambahan per baris produk.

---

## 7. Known Limitations

- Pengujian lokal dijalankan pada **SQLite**; verifikasi runtime pada **MySQL `8.0+`** belum dijalankan.
- Lifecycle service, upload gambar, controller CRUD, dan integrasi WhatsApp multi-produk merupakan cakupan fase selanjutnya.

---

## 8. Verdict

**PASS WITH CONDITIONS**

Seluruh Eloquent models, relasi, casts, `#[Fillable]` guards, factories, dan 5 model tests (serta total 78 tests PHPUnit) lulus pada SQLite. Verifikasi live MySQL `8.0+` dan konfirmasi `OQ-*` tetap menjadi prasyarat sebelum rilis produksi.
