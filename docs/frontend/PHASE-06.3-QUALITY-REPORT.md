# Phase 06.3 — Public Website Quality & SEO Hardening Report
## Project: Dapoer Malika Banyuwangi

**Date:** 2026-12-07  
**Phase:** Phase 06.3 — Public Website Quality & SEO Hardening  
**Verdict:** **PASS WITH CONDITIONS** *(Live browser viewport & console verification NOT EXECUTED in offline sandbox)*

---

## 1. Audit Findings & Perbaikan yang Dilakukan

| ID | Category | Finding (Before Hardening) | Fix Applied | Verification |
|---|---|---|---|---|
| **Q63-001** | **SEO / Branding (High)** | `.env` memiliki default `APP_NAME=Laravel`, sehingga `HomeController` sebelumnya meneruskan `Laravel` ke `<h1>`, `<title>`, dan JSON-LD `Organization` saat `WHATSAPP_BUSINESS_NAME` belum diset. | `app/Http/Controllers/Public/HomeController.php`: menambahkan fallback aman ke `'Dapoer Malika Banyuwangi'` ketika nilai config kosong atau `'Laravel'`. | **Verified (Runtime SSR):** `JSON_LD_OK: Dapoer Malika Banyuwangi`. |
| **Q63-002** | **Accessibility — WCAG 2.2 AA (Medium)** | Eyebrow `03 — Alur Layanan` (`home.blade.php:129`) memakai `text-terracotta` (`#B84A27`) pada `bg-sand` (`#F2EAE0`) dengan rasio kontras **`4.35:1`** (di bawah batas `4.5:1` untuk teks kecil). | Mengubah kelas eyebrow tersebut menjadi `text-terracotta-dark` (`#94391C` pada `#F2EAE0` = **`6.16:1`**, WCAG AA PASS). | **Verified (Formula + Build):** `6.16:1`. |
| **Q63-003** | **Accessibility — Reduced Motion (Medium)** | `<html class="scroll-smooth">` tetap mengaktifkan smooth scroll saat pengguna mengaktifkan `prefers-reduced-motion: reduce`. | Mengubah `<html class="motion-safe:scroll-smooth">` di `resources/views/layouts/public.blade.php` dan menambahkan `@media (prefers-reduced-motion: reduce)` di `resources/css/app.css`. | **Verified (Build):** `prefers-reduced-motion` terkompilasi di CSS. |
| **Q63-004** | **Accessibility — Keyboard Nav (Low)** | Menu seluler di `resources/js/app.js` dilengkapi `Escape` close + restore focus ke tombol toggle, `aria-label` swap (`Buka`/`Tutup`), dan auto-close pada `>= 768px`. | Diperbarui di `resources/js/app.js` (`0.71 kB` / `0.36 kB` gzip). | **Static + Build verified** (browser keyboard test pending). |
| **Q63-005** | **SEO — Robots & Sitemap (Medium)** | `public/robots.txt` sebelumnya tidak memblokir `/admin` (`NFR-009`), dan belum ada endpoint `/sitemap.xml` (`NFR-008`). | Menambahkan `Disallow: /admin` ke `public/robots.txt` dan membuat `app/Http/Controllers/Public/SitemapController.php` + route `GET /sitemap.xml` (`application/xml`, `Cache-Control: public, max-age=3600`). | **Verified (Runtime SSR):** `SITEMAP_OK (status=200, urls=1)`. |

---

## 2. Responsive Verification Matrix

> **Keterbatasan Jujur:** Pengujian browser live (Playwright/Chrome) tidak dieksekusi di dalam sandbox offline. Matriks di bawah mencatat status **Static CSS/Markup Audit** dan **Live Browser Verification** secara terpisah.

| Viewport | Static Markup & CSS Audit | Live Browser Test | Catatan |
|---|---|---|---|
| **360 × 800** | `overflow-x-clip`, `clamp(3.6rem, 19vw, 9.5rem)` hero, tombol `min-h-11`/`min-h-12`, mobile nav panel | **NOT EXECUTED** | Perlu inspeksi visual fit wordmark di `360px` saat dev server dijalankan lokal. |
| **390 × 844** | Mobile-first single column, `min-[400px]` subtitle threshold, stacked CTAs | **NOT EXECUTED** | Perlu inspeksi visual & tap-target lokal. |
| **768 × 1024** | Desktop nav aktif (`md:flex`), auto-close mobile nav (`matchMedia`), 2-col `Tentang` | **NOT EXECUTED** | Perlu inspeksi visual lokal. |
| **1366 × 768** | 12-col grid, sticky `Layanan` (`lg:sticky`), staggered offsets (`lg:ml-16`/`lg:ml-32`) | **NOT EXECUTED** | `overflow-x-clip` menjaga `position: sticky` tetap bekerja. |
| **1440 × 900** | `max-w-7xl` container, ritme band Ivory/Sand/Espresso | **NOT EXECUTED** | Perlu inspeksi visual lokal. |

---

## 3. Accessibility Findings (WCAG 2.2 AA)

- **Contrast Verified Empirically:**
  - `espresso` (`#231815`) on `ivory` (`#FAF6F0`): **`16.08:1`** (AA PASS)
  - `cocoa` (`#57453D`) on `ivory` / `sand`: **`8.39:1`** / **`7.58:1`** (AA PASS)
  - `terracotta` (`#B84A27`) on `ivory` & `ivory` on `terracotta`: **`4.82:1`** (AA PASS)
  - `terracotta-dark` (`#94391C`) on `sand` (`#F2EAE0`): **`6.16:1`** (AA PASS — fixed in `Q63-002`)
  - `clay` (`#E8906A`) on `espresso` (`#231815`): **`7.11:1`** (AA PASS)
  - `olive` (`#4F5D43`) on `ivory` / `sand`: **`6.55:1`** / **`5.91:1`** (AA PASS)
- **Heading Hierarchy Verified (Runtime SSR):** `1,2,2,3,2,3,3,3,2` (tepat 1 `<h1>`, tidak ada level terlewat).
- **Landmarks & Focus:** `<header>`, `<nav>`, `<main id="main-content">`, `<section aria-labelledby>`, `<footer>`, skip-to-content link, global `:focus-visible` (`.on-dark` memakai `--color-clay`).

---

## 4. SEO Findings

- Unique `<title>`, `<meta name="description">`, `<link rel="canonical">`, `robots: index, follow`, Open Graph (`og:type`, `og:locale`, `og:site_name`, `og:title`, `og:description`, `og:url`).
- JSON-LD `Organization` valid (`@type: Organization`, `name: Dapoer Malika Banyuwangi`, `url`) — **tanpa** alamat, telepon, rating, atau jam buka fiktif, dan tanpa `Product` schema sebelum produk aktual tersedia.
- `public/robots.txt` memuat `Disallow: /admin`; `/sitemap.xml` aktif (`HTTP 200`, valid XML).

---

## 5. Performance Measurements (Actual Build Output)

- **Vite Production Build (`npm.cmd run build`, `1.01s`, `exit 0`):**
  - `public/build/assets/app-CNjRJd7N.css`: `67.66 kB` (`14.04 kB` gzip)
  - `public/build/assets/app-DKR2akMH.js`: `0.71 kB` (`0.36 kB` gzip)
  - Self-hosted `Instrument Sans` `.woff2` (`400`, `500`, `600`): `16.86–17.40 kB` per weight
  - `public/build/manifest.json`: `1.47 kB` (`0.33 kB` gzip)
- **Core Web Vitals (LCP, INP, CLS):** Tidak diklaim tanpa pengukuran Lighthouse live; struktur siap CWV (SSR HTML, `0.36 kB` JS gzip, self-hosted fonts, `aspect-4/3` + `width`/`height` pada slot gambar produk).

---

## 6. Test & Verification Results

| Check | Exit Code | Status |
|---|---|---|
| `npm.cmd run build` | `0` | **PASS** (`1.01s`, zero errors) |
| `php -l` (`HomeController.php`, `SitemapController.php`, `routes/web.php`) | `0` | **PASS** |
| `php artisan route:list` | `0` | **PASS** (`/` -> `home`, `/sitemap.xml` -> `sitemap`) |
| Real Blade SSR, JSON-LD, Heading Hierarchy, `/sitemap.xml`, Built CSS & Contrast Check | `0` | **PASS** (`PHASE_06_3_VERIFY_PASS`) |
| Live Browser Responsive, Console Error & Lighthouse Check | — | **NOT EXECUTED** (lingkungan sandbox offline) |

---

## 7. Remaining Technical Debt & Readiness for Phase 06.4

- **Remaining Technical Debt:**
  1. Jalankan `php artisan serve` di luar sandbox dan inspeksi live pada `360px`, `390px`, `768px`, `1366px`, `1440px` (khususnya wordmark hero `360px`, `.tumpal` di Safari, dan console DevTools).
  2. Set `APP_NAME="Dapoer Malika Banyuwangi"` di `.env` produksi.
  3. Tambahkan `Sitemap: https://<domain>/sitemap.xml` ke `public/robots.txt` setelah domain produksi (`OQ-008`) dikonfirmasi.
- **Readiness for Phase 06.4:** **READY WITH CONDITIONS** untuk pengerjaan lanjutan setelah verifikasi browser live lokal dan konfirmasi `OQ-001`–`OQ-004`, `OQ-010`, `OQ-014`.
