---
name: Dapoer Malika Banyuwangi
description: Besek Bambu & Segel Persimon — etalase kuliner Banyuwangi terang dan berbingkai garis presisi.
colors:
  bambu-ground: "#F5F1E8"
  bambu-warm: "#E8E1D3"
  ivory-card: "#FDFBF6"
  jade-deep: "#164A3E"
  charcoal-ink: "#1D1B18"
  bamboo-fiber: "#544D44"
  persimmon-seal: "#C23814"
  persimmon-deep: "#9E2B0E"
  kunyit-gold: "#E9B43B"
  woven-rule: "#D7D0C2"
typography:
  display:
    fontFamily: "Archivo, ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(2.25rem, 5.2vw, 4.15rem)"
    fontWeight: 800
    lineHeight: 1.03
    letterSpacing: "-0.03em"
  headline:
    fontFamily: "Archivo, ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(1.875rem, 4vw, 3rem)"
    fontWeight: 800
    lineHeight: 1.06
    letterSpacing: "-0.03em"
  title:
    fontFamily: "Archivo, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.35rem"
    fontWeight: 800
    lineHeight: 1.3
    letterSpacing: "-0.02em"
  body:
    fontFamily: "Albert Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 400
    lineHeight: 1.6
    letterSpacing: "0em"
  label:
    fontFamily: "Albert Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.75rem"
    fontWeight: 700
    lineHeight: 1.2
    letterSpacing: "0.08em"
rounded:
  md: "12px"
  lg: "16px"
  pill: "9999px"
spacing:
  sm: "12px"
  md: "16px"
  lg: "24px"
  xl: "32px"
  band: "96px"
components:
  button-primary:
    backgroundColor: "{colors.persimmon-seal}"
    textColor: "#FFFFFF"
    rounded: "{rounded.md}"
    padding: "12px 24px"
  button-primary-hover:
    backgroundColor: "{colors.persimmon-deep}"
  button-secondary:
    backgroundColor: "{colors.ivory-card}"
    textColor: "{colors.charcoal-ink}"
    rounded: "{rounded.md}"
    padding: "12px 24px"
  card-besek:
    backgroundColor: "{colors.ivory-card}"
    textColor: "{colors.charcoal-ink}"
    rounded: "{rounded.lg}"
    padding: "12px"
---

# Design System: Dapoer Malika Banyuwangi

## Overview

**Creative North Star: "Kemasan Besek Bambu & Segel Persimon"**

Sistem visual publik Dapoer Malika Banyuwangi terinspirasi dari kemasan besek bambu katering modern dan papan label dapur resmi yang rapi. Permukaan utama selalu terang di atas warna anyaman bambu muda (`#F5F1E8`), dipadukan kartu gading (`#FDFBF6`), pembatas garis anyaman (`#D7D0C2`), serta satu pita kontras hijau jade tua (`#164A3E`) agar alur membaca harga dan ketersediaan stok terasa jernih sebelum pelanggan menghubungi WhatsApp.

Sistem ini secara sadar menolak hero hijau-gelap berarsitektur lengkung dengan stiker foto mengambang, efek kaca dekoratif, bayangan ganda (`border` + `box-shadow`), maupun label eyebrow di atas heading. Setiap permukaan disusun rata dengan garis aturan presisi dan tipografi geometris lugas.

**Key Characteristics:**
- Latar terang anyaman bambu (`#F5F1E8`) berselang-seling dengan pita bambu hangat (`#E8E1D3`), kartu gading (`#FDFBF6`), dan band kontras hijau jade (`#164A3E`).
- Tipografi tegas `Archivo` untuk judul dan angka harga (`tabular-nums`), berpasangan dengan `Albert Sans` untuk keterbacaan deskripsi.
- Elevasi datar berbasis bingkai `1px` (`#D7D0C2`) tanpa tumpukan bayangan kabur.
- Foto hidangan selalu tampil utuh dalam bingkai sudut presisi (`12px`–`16px`) tanpa overlay teks atau stiker yang menutupi makanan.

## Colors

Palet menggabungkan netral hangat bambu terang sebagai bidang utama dengan satu warna aksi segel persimon dan satu bidang kontras hijau jade.

### Primary
- **Segel Persimon** (`#C23814`, hover `#9E2B0E`): Dikhususkan untuk tombol aksi utama (`Tanya & pesan via WhatsApp`, `Lihat detail`, `+ Tambah ke keranjang`, `Pesan via WhatsApp`) serta penanda tautan aktif. Rasio kontras dengan teks putih `#FFFFFF` melampaui `5.3:1`.

### Secondary
- **Jade Banyuwangi** (`#164A3E`): Digunakan untuk band editorial kontras (`Kenapa memesan di sini`, kartu banner kontak WhatsApp, header katalog, tombol `Kontak` di header, dan lencana status `Tersedia`).

### Tertiary
- **Kunyit Matang** (`#E9B43B`): Penanda status dan sorotan pada permukaan gelap `#164A3E` (indeks slide aktif, titik status, dan fokus aksesibilitas `.on-dark`), dengan kontras `5.2:1` pada latar jade tua dan `8.8:1` bila dipasangkan dengan teks arang `#1D1B18`.

### Neutral
- **Anyaman Bambu Terang** (`#F5F1E8`, `--color-kertas`): Latar halaman utama.
- **Anyaman Bambu Hangat** (`#E8E1D3`, `--color-daun-soft`): Permukaan band selang-seling, wadah gambar pra-muat, dan lencana lembut.
- **Gading Kartu** (`#FDFBF6`, `--color-kartu`): Permukaan kartu katalog, kotak ringkasan, dan laci navigasi seluler.
- **Tinta Arang** (`#1D1B18`, `--color-tinta`): Teks utama, garis tombol sekunder, serta latar `<footer>`.
- **Serat Bambu** (`#544D44`, `--color-lumut`): Teks deskripsi, metadata, dan label pendukung.
- **Garis Anyaman** (`#D7D0C2`, `--color-garis`): Garis batas `1px` antarkartu dan pemisah tabel/daftar.

### Named Rules
**The Segel Persimon Rule.** Warna segel `#C23814` hanya dipakai untuk tindakan konversi utama dan status navigasi aktif agar hierarki aksi tetap terbaca seketika.

## Typography

**Display Font:** `Archivo`, sans-serif (weights `600, 700, 800`, dibundel lokal via Bunny Fonts).  
**Body Font:** `Albert Sans`, sans-serif (weights `400, 500, 600`, dibundel lokal via Bunny Fonts).

**Character:** Kombinasi geometris yang tegas dan jujur tanpa ornamentasi berlebih — `Archivo` memberi bobot papan menu pada judul hidangan dan nominal Rupiah, sementara `Albert Sans` menjaga deskripsi bahan dan instruksi WhatsApp tetap lega dibaca di layar ponsel.

### Hierarchy
- **Display** (`800`, `clamp(2.25rem, 5.2vw, 4.15rem)`, `1.03`, `-0.03em`): Judul produk unggulan di viewport pertama hero.
- **Headline** (`800`, `clamp(1.875rem, 4vw, 3rem)`, `1.06`, `-0.03em`): Heading bagian (`Tentang`, `Pilih dari kategori`, `Katalog menu`, `Kenapa memesan di sini`, `Cara pesan`, `Hubungi`).
- **Title** (`800`, `1.25rem–1.35rem`, `1.3`, `-0.02em`): Judul kartu produk, kategori, dan langkah pemesanan.
- **Body** (`400`, `1rem–1.0625rem`, `1.6`): Paragraf pengantar dan deskripsi menu dengan batas lebar `max-w-xl`–`max-w-2xl`.
- **Label** (`700`, `0.6875rem–0.75rem`, `+0.08em`, uppercase): Penanda kategori kartu, indeks harga, dan lencana status.

### Named Rules
**The Direct Heading Rule.** Dilarang menempatkan teks kicker/eyebrow di atas heading (`<h1>`, `<h2>`, `<h3>`); metadata atau kategori selalu mengikuti di bawah atau di samping judul.

**The Tabular Price Rule.** Seluruh nominal harga dan angka penghitung item wajib memakai `tabular-nums` (`font-variant-numeric: tabular-nums`) agar kolom daftar menu sejajar rapi.

## Layout

Container utama selebar `max-w-7xl` (`80rem`) dengan padding horizontal responsif `px-5 sm:px-8` dan grid 12 kolom (`lg:grid-cols-12`) pada bagian hero, perkenalan, kategori, serta daftar keunggulan. Ritme vertikal menjaga spasi antarbagian sebesar `py-14 sm:py-20 lg:py-24`.

Panel administrasi (`resources/css/admin.css` dengan `.adm--terracotta`) terisolasi di rute `/admin/*` dan tidak berbagi token warna publik.

## Elevation & Depth

Permukaan menggunakan sistem datar berlapis (`flat tonal layering + 1px rules`). Kedalaman dibangun dari perbedaan nilai nada antara `#F5F1E8` (bambu terang), `#E8E1D3` (bambu hangat), dan `#FDFBF6` (gading kartu) yang dipisahkan oleh border `1px solid #D7D0C2`, bukan dari `box-shadow` lebar.

### Named Rules
**The Single-Elevation Rule.** Gunakan border `1px` atau perbedaan warna blok latar sebagai penanda batas kartu; jangan menggabungkan border tipis dengan `box-shadow` menyebar pada elemen yang sama.

## Shapes

- **Kartu & Panel Utama:** `16px` (`rounded-2xl`) untuk wadah besek luar (`hero-showcase`, kartu produk, kartu kategori, panel keranjang).
- **Wadah Foto Dalam, Tombol & Input:** `12px` (`rounded-xl`) agar selaras dengan bingkai kartu `16px` di luarnya (`p-3`).
- **Pill (`9999px` / `rounded-full`):** Dikhususkan untuk lencana kecil (status stok, kategori, badge jumlah keranjang, lingkaran nomor langkah `1–3`).

## Components

### Buttons
- **Shape:** Persegi panjang berujung lembut `12px` (`rounded-xl`), tinggi sentuh minimum `44px` (`min-h-11` / `min-h-12`).
- **Primary:** Latar `#C23814`, teks `#FFFFFF`, font semibold; hover berpindah ke `#9E2B0E`.
- **Secondary:** Latar `#FDFBF6`, border `1px solid #1D1B18`, teks `#1D1B18`; hover terisi `#1D1B18` teks `#FDFBF6`.

### Chips & Status Badges
- **Style:** Pill `9999px` bertitik indikator; status `Tersedia` memakai `bg-daun-soft text-daun` di atas permukaan terang atau `bg-daun text-kertas` dengan titik `#E9B43B`.

### Cards / Containers
- **Corner Style:** `16px` (`rounded-2xl`) di luar, `12px` (`rounded-xl`) untuk foto di dalam.
- **Background & Border:** `#FDFBF6` di atas `#F5F1E8` (atau `#F5F1E8` di atas `#FDFBF6`) dengan `1px solid #D7D0C2`. Hover memperjelas border menjadi `border-tinta/45` atau `border-sambal`.
- **Internal Padding:** `12px` (`p-3`) bingkai luar foto + `16px–20px` area teks.

### Inputs / Fields
- **Style:** Border `1px solid #D7D0C2`, latar `#FDFBF6`, radius `12px` (`rounded-xl`), `caret-color: #C23814`.
- **Focus:** Ring luar `2px solid #C23814` dengan `outline-offset: 3px` (atau `#E9B43B` di dalam konteks `.on-dark`).

### Navigation
- **Desktop Header:** Bilah lengket penuh (`sticky top-0 z-40 border-b border-garis bg-kertas/95`) berisi wordmark `Dapoer Malika`, tautan garis bawah (`Katalog`, `Cara pesan`, `Tentang`), serta tombol `Keranjang` dan `Kontak`.
- **Mobile Header:** Laci pembuka vertikal (`#mobile-primary-nav`) berlatar `#FDFBF6` bertautan `divide-y divide-garis` yang merespons klik tautan maupun tombol `Escape`.

## Do's and Don'ts

### Do:
- **Do** jaga foto menu tampil bersih di dalam bingkai `12px`–`16px` tanpa stiker melayang yang menutupi hidangan.
- **Do** pertahankan warna aksi `#C23814` khusus pada tombol konversi utama (`WhatsApp`, `Lihat detail`, `+ Tambah ke keranjang`).
- **Do** gunakan `tabular-nums` pada seluruh nominal Rupiah dan angka penghitung.

### Don't:
- **Don't** tambahkan label kicker/eyebrow di atas elemen heading (`<h1>`, `<h2>`, `<h3>`).
- **Don't** gabungkan `1px border` dengan `box-shadow` besar pada kartu atau modal.
- **Don't** gunakan font daftar klise (`Inter`, `Instrument Sans`, `Bricolage Grotesque`, `Plus Jakarta Sans`) atau ubah token panel admin (`.adm--terracotta`) di `resources/css/admin.css`.
