# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Pelanggan lokal, kantor, dan penyelenggara acara di Banyuwangi yang memesan menu harian, nasi kotak, atau hidangan katering langsung melalui WhatsApp resmi pengelola.

## Product Purpose

Etalase katalog resmi Dapoer Malika Banyuwangi untuk memeriksa daftar menu, deskripsi, foto produk, harga resmi, dan status ketersediaan stok secara terbuka sebelum menghubungi pengelola via WhatsApp.

## Positioning

Setiap harga dan status ketersediaan berasal langsung dari data pengelolaan internal tanpa biaya tersembunyi atau pembayaran otomatis di website; kesepakatan pesanan dan pembayaran dilakukan langsung bersama pengelola melalui saluran WhatsApp resmi.

## Operating Context

Aplikasi Laravel + Blade + Tailwind CSS v4 dengan aset Vite 8, Bunny Fonts lokal (`vite.config.js`), dan ikon SVG Lucide lokal (`<x-icon>`). Permukaan publik mencakup beranda (`/`), katalog (`/katalog`), detail produk (`/produk/{slug}`), keranjang belanja (`/keranjang`), dan halaman ringkasan handoff WhatsApp.

## Capabilities and Constraints

- Pertahankan 100% isi/copy faktual Bahasa Indonesia, rute Laravel, prop Blade, serta hook JavaScript interaktif (`data-hero-showcase`, `data-hero-stage`, `data-hero-slide`, `data-hero-thumb`, `data-hero-track`, `data-hero-live`, `data-mobile-menu-toggle`, `data-parallax-scene`, `data-gallery-thumb`).
- Pertahankan optimasi FCP/LCP (preload gambar hero utama dengan `fetchpriority="high"`, slide pertama tampil langsung di `opacity: 1` tanpa animasi masuk yang menahan cat awal).
- Tidak ada pembayaran otomatis di website; dilarang mengarang testimoni, klaim komersial, atau menu dummy.
- Panel admin (`.adm--terracotta` di `resources/css/admin.css` dan `resources/views/layouts/admin.blade.php`) tidak diubah.

## Evidence on Hand

- Foto menu dan kategori produk aktual dari database/storage.
- Ilustrasi kuliner Banyuwangi di `public/images/tentang-banyuwangi.png`.
- Konten teks resmi dan rute publik pada `resources/views/pages/home.blade.php` serta `resources/views/components/public/*`.

## Product Principles

1. Transparansi harga resmi dan status stok yang dikelola langsung oleh tim internal.
2. Kejelasan langkah dari memilih menu hingga mengirim pesan terstruktur ke WhatsApp resmi.
3. Konsistensi visual di seluruh permukaan publik (beranda, katalog, detail produk, keranjang).
4. Kecepatan muat (FCP/LCP optimal) dan aksesibilitas tinggi di perangkat seluler maupun desktop.
