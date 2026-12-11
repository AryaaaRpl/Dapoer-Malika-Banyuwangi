# PHASE 3.1 — R-02 AND REGRESSION GAP VERIFICATION

- **Tanggal Verifikasi**: 2026-12-11
- **Repository**: `/root/Dapoer-Malika-Banyuwangi`
- **Branch / Baseline**: `main` (`d8c4667`)
- **Mode**: STRICT READ-ONLY (tanpa mengubah kode, test, migration, konfigurasi, index/commit, maupun perubahan lokal footer)

## Verdict

**READY FOR REMEDIATION**

Implementasi inti R-02 pada `HomeController` dan `CatalogController` sudah konsisten dan aman, namun terdapat gap nyata pada **regression test** (fallback failure, negative price, homepage-generator parity, query-count) serta **agregasi warning per request** di `HomeController`. Seluruh gap ini terisolasi dan siap diremediasi tanpa mengubah arsitektur utama.

---

## 1. Verifikasi R-02 Fallback Behavior

| Aspek Pemeriksaan | `HomeController::resolveProductInquiryUrl()` | `CatalogController::resolveInquiryUrl()` |
| --- | --- | --- |
| **Lokasi** | `app/Http/Controllers/Public/HomeController.php:188-213` | `app/Http/Controllers/Public/CatalogController.php:123-167` |
| **Urutan Context** | `['product_inquiry', 'availability_inquiry']` | `['product_inquiry', 'availability_inquiry']` |
| **Saat template primer valid** | Langsung mengembalikan `$result->url`; `availability_inquiry` tidak dipanggil. | Langsung mengembalikan `$result->url`; `availability_inquiry` tidak dipanggil. |
| **Saat template primer nonaktif** | `generate()` mengembalikan `isSuccess: false`; loop lanjut ke `availability_inquiry`. | `generate()` mengembalikan `isSuccess: false`; loop lanjut ke `availability_inquiry`. |
| **Saat lookup fallback melempar exception** | Ditangkap `catch (Throwable)`, dicatat via `Log::warning`, mengembalikan `null` tanpa menggagalkan produk lain. | Ditangkap `catch (Throwable)`, dicatat via `Log::warning`, mengembalikan `null` tanpa menggagalkan halaman detail. |
| **Template primer dipertahankan saat fallback gagal** | **Ya.** `WhatsAppLinkGenerator::generate()` dan `TemplateLifecycleService::renderActive()` bersifat read-only (tidak ada write ke DB). | **Ya.** Tidak ada mutasi template di DB. |
| **Perbedaan minor antar controller** | Mengecek `canGenerateInquiryLinks()` sekali sebelum `map()`. Tidak mencatat log jika kedua context gagal normal (`!$isSuccess`). | Mengecek `isConfigured()` & `Schema::hasTable()` di dalam method. Mencatat `Log::warning` dengan `$attemptErrors` jika kedua context gagal normal. |

**Kesimpulan R-02**: Perilaku implementasi **sudah memenuhi R-02**. Gap yang tersisa hanya pada **ketiadaan regression test** untuk skenario kegagalan fallback.

---

## 2. Evaluasi Regression Test Gaps

| Test yang Dievaluasi | Perilaku yang Dilindungi | Test yang Sudah Ada | Gap yang Terbukti | Rekomendasi Assertion |
| --- | --- | --- | --- | --- |
| **Fallback failure** | Halaman tetap `200 OK`, CTA disembunyikan (`null`), dan template primer tidak termutasi saat `product_inquiry` & `availability_inquiry` sama-sama gagal/error. | `PublicCatalogTest::test_product_detail_prefers_product_inquiry_and_falls_back_to_availability_inquiry_and_hides_when_unconfigured` (hanya menguji fallback sukses & unconfigured di `products.show`). | Belum ada test saat fallback gagal atau melempar exception pada homepage maupun product detail. | Assert `assertOk()`, `assertDontSee('https://wa.me/', false)`, dan `assertDatabaseHas('whatsapp_templates', ['id' => $primary->id, 'is_active' => true])`. |
| **Negative price** | `WhatsAppLinkGenerator` menolak produk dengan `priceIdr < 0` dan tidak menghasilkan URL `wa.me` bernilai negatif. | Guard sudah ada di `WhatsAppLinkGenerator.php:384`, tetapi belum ada test di `WhatsAppLinkGeneratorTest.php`. | **0 test** untuk `priceIdr < 0` di `WhatsAppLinkGeneratorTest.php`. | Gunakan `WhatsAppProductProviderInterface` stub dengan `priceIdr: -1000`; assert `$result->isSuccess === false` dan `$result->url === null`. |
| **Homepage-generator parity** | URL CTA produk unggulan di `/` identik dengan output `WhatsAppLinkGenerator::generate()`. | `PublicLandingPageTest` hanya menguji `general_contact` CTA, belum menguji CTA produk unggulan. | Belum ada test parity antara `HomeController` dan `WhatsAppLinkGenerator` untuk kartu produk unggulan. | Buat 1 produk featured + template `product_inquiry` aktif; assert response `GET /` mengandung URL persis dari `$generator->generate('product_inquiry', ...)`. |
| **Query-count regression** | Mencegah ledakan query N+1 pada `GET /` saat merender produk & kategori unggulan. | `CatalogModelsTest.php:170-174` hanya menguji eager loading model `Product`. | Belum ada query-count test untuk `HomeController` (`GET /`). | Aktifkan `DB::enableQueryLog()` sebelum `GET /` dengan N produk; assert jumlah query berada di bawah batas wajar dan tidak bertambah linear secara berlebihan terhadap jumlah produk. |

---

## 3. Evaluasi Aggregated Warning

- **Pencatatan saat ini**:
  - `HomeController` mencatat `Log::warning('Unexpected error generating landing hero WhatsApp CTA URL.', ['product_id' => $productId, 'error' => $exception->getMessage()])` per produk saat `Throwable`.
  - `CatalogController` mencatat `Log::warning` per request detail produk (1 produk per halaman).
- **Evaluasi**:
  - **Informatif**: Cukup (`product_id` dan pesan error tercatat).
  - **Risiko log berlebihan**: Pada `HomeController` (maksimal `FEATURED_LIMIT = 8` produk), jika terjadi kegagalan sistemik pada generator/DB, satu request `GET /` dapat menghasilkan hingga 8 entri `Log::warning` terpisah.
  - **Data sensitif**: **Aman.** Tidak ada nomor telepon, nama pelanggan, atau credential yang masuk ke log.
  - **Kebutuhan agregasi**: **Perlu pada `HomeController`** (prioritas rendah-sedang) agar kegagalan CTA beberapa produk dalam 1 request diringkas menjadi 1 `Log::warning` dengan daftar `product_ids` yang gagal.

---

## Daftar Pekerjaan, Dependensi, Risiko, dan Urutan Pengerjaan

1. **Tambahkan unit test `negative price`** di `tests/Unit/WhatsAppLinkGeneratorTest.php`
   - *Dependensi*: Tidak ada. *Risiko*: Sangat rendah (hanya menambah test).
2. **Tambahkan feature test `fallback failure` & `homepage-generator parity`** di `tests/Feature/PublicLandingPageTest.php`
   - *Dependensi*: Tidak ada. *Risiko*: Rendah.
3. **Tambahkan `query-count regression test`** di `tests/Feature/PublicLandingPageTest.php`
   - *Dependensi*: Tidak ada. *Risiko*: Rendah (gunakan batas atas yang aman agar tidak rapuh terhadap detail internal).
4. **Implementasikan aggregated warning per request** di `app/Http/Controllers/Public/HomeController.php` + test `Log::spy()`
   - *Dependensi*: Langkah 2 selesai agar perilaku fallback tetap terjaga. *Risiko*: Rendah.
5. **Jalankan full test suite** di SQLite `:memory:` untuk memastikan seluruh test lulus tanpa regresi, tetap memisahkan perubahan `resources/views/components/public/footer.blade.php` di luar scope.
