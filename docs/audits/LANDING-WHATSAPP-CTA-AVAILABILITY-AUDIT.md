# DAPOER MALIKA — LANDING PAGE WHATSAPP CTA AVAILABILITY AUDIT

- **Tanggal Audit**: 2026-12-11
- **Repository**: `Dapoer-Malika-Banyuwangi`
- **Branch**: `main`
- **Mode**: STRICT READ-ONLY (tanpa mengubah kode, test, Blade, konfigurasi, cache, maupun database)

---

## 1. Executive Summary

Status **"WhatsApp segera tersedia"** pada landing page (`GET /`) dikendalikan secara dinamis oleh kondisi `@if ($whatsappContactUrl !== null)` di `resources/views/pages/home.blade.php:311-326`.

**Akar masalah utama yang terkonfirmasi pada level kode (`ROOT CAUSE CONFIRMED`):**
CTA kontak pada bagian bawah landing page (`$whatsappContactUrl`) **tidak menggunakan template `order`** (yang dipakai oleh keranjang/checkout). Sebaliknya, `HomeController::resolveGeneralContactUrl()` (`app/Http/Controllers/Public/HomeController.php:227-260`) secara eksklusif meminta context **`general_contact`** tanpa mekanisme fallback. Akibatnya, meskipun nomor WhatsApp bisnis sudah dikonfigurasi di admin dan template `order` sudah dibuat serta aktif (sehingga checkout keranjang berfungsi), landing page akan tetap menampilkan **"WhatsApp segera tersedia"** selama belum ada template **aktif** pada context `general_contact` (atau jika template `general_contact` gagal validasi/render/batas panjang URL).

---

## 2. Observed Behavior

1. Halaman landing page (`GET /`) menampilkan katalog produk/kategori dan fitur keranjang dengan normal.
2. Pada bagian CTA kontak di bawah landing page, pengguna melihat badge status:
   `WhatsApp segera tersedia`
   beserta teks:
   `Saluran kontak WhatsApp resmi sedang dalam tahap aktivasi dan akan segera tersedia pada halaman ini.`
3. Kondisi ini tetap terjadi meskipun nomor WhatsApp bisnis telah disimpan melalui halaman admin dan template konteks `order` telah dibuat.

---

## 3. CTA Source and Conditional Rendering

- **Lokasi Blade**: `resources/views/pages/home.blade.php:5, :295-327`
- **Variabel pengendali**: `$whatsappContactUrl` (default `null` pada `:5`).
- **Kondisi rendering**:
  - `resources/views/pages/home.blade.php:295-299`:
    - Jika `$whatsappContactUrl !== null`: menampilkan deskripsi ajakan konsultasi acara.
    - Jika `$whatsappContactUrl === null`: menampilkan teks status aktivasi.
  - `resources/views/pages/home.blade.php:311-326`:
    - `@if ($whatsappContactUrl !== null)`: merender tombol `<a>` **"Chat via WhatsApp"** menuju `{{ $whatsappContactUrl }}`.
    - `@else`: merender `<span>` **"WhatsApp segera tersedia"** (hardcoded sebagai fallback UI saat `$whatsappContactUrl === null`).
- **Sumber data**: Dikirim oleh `HomeController::__invoke()` (`app/Http/Controllers/Public/HomeController.php:28, :39`).

---

## 4. End-to-End Data Flow

```text
GET / (Landing Page)
  └─▶ HomeController::__invoke() [HomeController.php:28]
        └─▶ resolveGeneralContactUrl($whatsAppLinkGenerator, $settingsService) [:227-260]
              ├─ 1. $settingsService->isConfigured() [:231]
              │     └─ false ──▶ return null ──▶ "WhatsApp segera tersedia"
              ├─ 2. Schema::hasTable('whatsapp_template_contexts' & 'whatsapp_templates') [:236]
              │     └─ false ──▶ return null ──▶ "WhatsApp segera tersedia"
              └─ 3. $whatsAppLinkGenerator->generate(context: 'general_contact', allowPending: true) [:240-243]
                    ├─ WhatsAppSettingsService::getConfiguredRawNumber() + PhoneNormalizer::normalize()
                    ├─ TemplateLifecycleService::renderActive('general_contact', ...)
                    │     ├─ getActive('general_contact') [TemplateLifecycleService.php:25-64]
                    │     ├─ TemplateValidator::validate(...)
                    │     └─ TemplateRenderer::render(...)
                    ├─ buildValidatedUrlResult(...) [WhatsAppLinkGenerator.php:278-325]
                    └─ !$result->isSuccess ──▶ Log::warning(...) & return null ──▶ "WhatsApp segera tersedia"
```

---

## 5. WhatsApp Number Resolution

- **Service**: `App\Services\WhatsApp\WhatsAppSettingsService` (`app/Services/WhatsApp/WhatsAppSettingsService.php:16-109`).
- **Sumber utama**: Record singleton pada tabel `whatsapp_settings` (`setting_key = 'business_whatsapp_number'`) via `currentRecord()` (`:22-31`).
- **Fallback konfigurasi**: `config('whatsapp.business_number')` (`config/whatsapp.php:12`, membaca `env('WHATSAPP_BUSINESS_NUMBER')`) hanya dipakai jika record DB tidak ada atau kosong (`:35-42`).
- **Normalisasi**: `WhatsAppPhoneNormalizer::normalize()` dipanggil oleh `getNormalizedNumber()` (`:45-48`) dan `isConfigured()` (`:50-53`).
- **Kesimpulan**:
  1. Nomor yang dikonfigurasi melalui admin **dibaca langsung** oleh runtime publik (`HomeController`, `CatalogController`, `CartController`, dan `WhatsAppLinkGenerator` semuanya memakai `WhatsAppSettingsService`).
  2. Nilai `config('whatsapp.business_number')` yang kosong/stale **tidak menimpa** record DB yang valid karena DB diprioritaskan lebih dulu (`:35-38`).
  3. Perbedaan hanya mungkin terjadi jika environment/koneksi database antara admin dan publik berbeda, atau jika nomor di DB tidak valid menurut `WhatsAppPhoneNormalizer::normalize()`.

---

## 6. Template Context and Resolution

- **Konteks yang diminta Landing CTA**: `'general_contact'` (`HomeController.php:241`).
- **Relevansi template `order`**: **Tidak relevan.** Template `order` hanya digunakan oleh `CartController::checkout()` -> `WhatsAppLinkGenerator::generateForCart()` (`app/Services/WhatsApp/WhatsAppLinkGenerator.php:117`).
- **Perbandingan CTA Publik**:
  - **Landing Page Contact CTA** (`HomeController::resolveGeneralContactUrl()`): meminta `general_contact` (`allowPending: true`, tanpa fallback).
  - **Landing Page & Detail Produk Inquiry CTA** (`HomeController::resolveProductInquiryUrl()`, `CatalogController::resolveInquiryUrl()`): meminta `product_inquiry`, lalu fallback ke `availability_inquiry`.
  - **Cart Checkout CTA** (`CartController::checkout()`): meminta `order`.
- **Syarat agar `general_contact` berhasil**:
  1. Baris `context_key = 'general_contact'` ada di `whatsapp_template_contexts`.
  2. Ada baris di `whatsapp_templates` untuk `context_id` tersebut dengan `is_active = true`.
  3. Body template lolos `TemplateValidator::validate()` (hanya boleh memakai placeholder yang terdaftar untuk `general_contact`: `business_name`, `customer_name`) dan `TemplateRenderer::render()`, serta hasil pesan tidak kosong dan panjang URL `<= config('whatsapp.max_url_length', 2048)`.

---

## 7. URL Generation and Failure Handling

- `HomeController::resolveGeneralContactUrl()` (`:245-259`):
  - Jika `!$result->isSuccess`, mencatat `Log::warning('Failed to generate general_contact WhatsApp CTA URL.', ['errors' => $result->errors])` dan mengembalikan `null`.
  - Jika terjadi `Throwable`, mencatat `Log::warning('Unexpected error generating general_contact WhatsApp CTA URL.', ['error' => $exception->getMessage()])` dan mengembalikan `null`.
- Nilai `null` inilah yang langsung diterjemahkan oleh `home.blade.php:311-326` menjadi badge **"WhatsApp segera tersedia"**.
- Tidak ada data sensitif (nomor telepon atau isi pesan) yang dicatat pada `Log::warning` tersebut.

---

## 8. Existing Test Coverage

- `tests/Feature/PublicLandingPageTest.php`:
  - `test_landing_page_renders_semantic_html_seo_and_empty_products_state` (`:24`): menguji badge saat nomor tidak dikonfigurasi.
  - `test_landing_page_shows_whatsapp_cta_only_when_configured_and_active_template_exists` (`:45`): menguji CTA muncul saat nomor + template `general_contact` aktif ada.
  - `test_landing_page_general_contact_renders_pending_business_name_and_omitted_optional_customer_name` (`:78`): menguji rendering `general_contact`.
  - `test_landing_page_hides_whatsapp_cta_safely_when_general_contact_template_is_missing` (`:97`): menguji `"WhatsApp segera tersedia"` muncul saat template `general_contact` tidak ada.
- **Gap yang ditemukan**: Belum ada test yang secara eksplisit membuktikan skenario kasus ini: **nomor valid + template `order` aktif, tetapi template `general_contact` belum ada/nonaktif**, sehingga landing page tetap menampilkan `"WhatsApp segera tersedia"` sementara checkout tetap bekerja.

---

## 9. Confirmed Root Causes

| Field | Detail |
| --- | --- |
| **Finding ID** | `RCA-WA-LANDING-001` |
| **Severity** | **High** |
| **Exact File & Line** | `app/Http/Controllers/Public/HomeController.php:227-260`, `resources/views/pages/home.blade.php:311-326` |
| **Observed Behavior** | Landing page menampilkan `"WhatsApp segera tersedia"` meskipun nomor WhatsApp sudah dikonfigurasi di admin dan template `order` sudah dibuat. |
| **Expected Behavior** | Tombol `"Chat via WhatsApp"` hanya tampil jika template aktif untuk context `general_contact` tersedia dan valid, atau jika kontrak bisnis menginginkan fallback ke context lain. |
| **Root Cause** | Ketidakcocokan context template: Landing page CTA (`$whatsappContactUrl`) secara ketat meminta context `general_contact` (`HomeController.php:241`), bukan `order`. Membuat/mengaktifkan template `order` tidak memenuhi kebutuhan `general_contact`. |
| **Evidence** | `HomeController.php:240-243` memanggil `$whatsAppLinkGenerator->generate(context: 'general_contact', allowPending: true)`; `home.blade.php:311-326` menampilkan `"WhatsApp segera tersedia"` setiap kali `$whatsappContactUrl === null`. |
| **Status** | **PROVEN (Code-level)** |
| **Recommended Minimal Remediation** | Pastikan context `general_contact` memiliki template aktif di admin/seeder (solusi operasional sesuai kontrak saat ini), atau jika diinginkan secara bisnis, tambahkan pesan diagnostik yang jelas di admin bahwa landing CTA membutuhkan template `general_contact` aktif. |
| **Regression Test** | Tambahkan test di `PublicLandingPageTest` untuk skenario: nomor valid + template `order` aktif + template `general_contact` tidak aktif/kosong -> landing page menampilkan `"WhatsApp segera tersedia"` dan mencatat warning `general_contact`. |

---

## 10. Potential Causes Requiring Runtime Verification

1. **Status record `whatsapp_templates` untuk `general_contact` di database runtime/produksi**: Perlu diverifikasi apakah context `general_contact` sudah di-seed dan memiliki 1 template dengan `is_active = 1`.
2. **Isi `storage/logs/laravel.log` pada runtime**: Jika `general_contact` gagal karena alasan lain (misalnya placeholder tidak valid atau panjang URL > 2048), `HomeController` sudah mencatatnya via `Log::warning('Failed to generate general_contact WhatsApp CTA URL.', ...)`.

---

## 11. Minimal Remediation Plan

1. **Verifikasi di Admin Panel / Database**:
   - Buka menu manajemen template WhatsApp di admin, pilih context **`general_contact`**, buat dan **aktifkan** satu template (misalnya: `Halo {{business_name}}, saya ingin bertanya mengenai menu katering.`).
2. **Jangan mengubah `HomeController` ke `order`**:
   - Context `order` membutuhkan variabel produk/keranjang (`order_items`, `order_total`) yang tidak relevan untuk tombol konsultasi umum di landing page.

---

## 12. Regression Test Plan

Tambahkan pada `tests/Feature/PublicLandingPageTest.php`:
- Test skenario: nomor WhatsApp valid + template `order` aktif + template `general_contact` tidak ada/nonaktif -> `GET /` mengembalikan `200 OK`, menampilkan `"WhatsApp segera tersedia"`, dan tidak merender tautan `https://wa.me/` untuk CTA kontak umum.

---

## 13. Remaining Unknowns

- Status aktual isi tabel `whatsapp_settings` dan `whatsapp_templates` pada database produksi/staging tidak diperiksa dalam audit ini (mode read-only terhadap kode & test).

---

## 14. Final Verdict

**ROOT CAUSE CONFIRMED**

Landing page CTA (`$whatsappContactUrl`) meminta context `general_contact` di `HomeController::resolveGeneralContactUrl()` (`app/Http/Controllers/Public/HomeController.php:241`), bukan `order`. Selama context `general_contact` belum memiliki template aktif yang valid, `home.blade.php:324` akan selalu menampilkan `"WhatsApp segera tersedia"`.
