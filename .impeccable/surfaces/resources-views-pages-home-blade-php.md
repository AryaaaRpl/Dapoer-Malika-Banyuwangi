---
version: 1
slug: "resources-views-pages-home-blade-php"
primary_target: "resources/views/pages/home.blade.php"
related_targets: ["resources/views/components/public/header.blade.php","resources/views/components/public/hero-showcase.blade.php","resources/views/components/public/featured-products.blade.php","resources/views/components/public/footer.blade.php"]
---

# Surface Brief: Landing Page & Public Catalog (`home`)

- **Scope & Mode:** Persuade — Public landing page (`/`) and consistent public views (`header`, `footer`, `catalog`, `product-detail`, `cart`, `checkout-handoff`) for Dapoer Malika Banyuwangi.
- **Audience & Job:** Pelanggan lokal, kantor, dan acara di Banyuwangi yang memilih menu harian atau katering dengan harga resmi & stok aktual sebelum memesan via WhatsApp.
- **Constraints:** Pertahankan 100% isi faktual Bahasa Indonesia, rute Laravel, prop Blade, hook JS (`data-hero-showcase`, `data-mobile-menu-toggle`, `data-parallax-scene`, `data-gallery-thumb`), FCP/LCP optimization, dan tidak menyentuh admin dashboard.

## Direction contract

THESIS: Etalase bergaya kemasan besek katering modern dan papan label dapur Banyuwangi — terang, terstruktur, dan berbingkai garis presisi, menolak template hero-hijau-gelap berarsitektur lengkung sebelumnya maupun skema krem-terakota generik.

OWN-WORLD: Latar anyaman bambu muda (`#F5F1E8`), panel permukaan kedua (`#E8E1D3`), kartu gading bersih (`#FDFBF6`), papan kontras hijau jade-tua (`#164A3E`), tinta arang pekat (`#1D1B18`), teks sekunder serat bambu (`#544D44`), segel aksi persimon (`#C23814`, hover `#9E2B0E`), aksen kunyit matang (`#D89A1A`), garis aturan tegas (`#D7D0C2`), serta tipografi `Archivo` (display) & `Albert Sans` (body).

STORY: Pengunjung langsung melihat menu unggulan beserta harga resmi dan status ketersediaan dalam bingkai kartu besek di viewport pertama, memahami transparansi harga pengelola, memilih kategori atau kartu menu, lalu mengirim pesanan atau pertanyaan langsung ke WhatsApp resmi.

FIRST VIEWPORT: Header horisontal bersih berlatar anyaman `#F5F1E8` bergaris tipis bawah `#D7D0C2` di atas grid hero 12 kolom berbingkai kisi dapur modern: kolom kiri memuat judul menu `Archivo` skala besar (`clamp(2.4rem,5.5vw,4.25rem)`), deskripsi ringkas, blok harga resmi bertanda segel jade/kunyit + ketersediaan stok, serta CTA `Tanya & pesan via WhatsApp` (`#C23814` teks putih >=5.3:1) dan `Jelajahi katalog`; kolom kanan menampilkan foto menu utama dalam bingkai sudut presisi (`rounded-2xl`) beraksen stempel `Harga Resmi Pengelola` & bar pemilih menu aktif `01..0N` langsung di atas lipatan bawah viewport.

FORM: Candidate 6 ("Besek Bambu & Segel Persimon"), position 6 of 7, seed:d107e2f757227df7. Raises applied: luminance-focused active slide framing, literal box-index & state labels, numbered step progression checkpoints (`Cara pesan` 1-2-3), "Harga Resmi Pengelola" seal badge, and woven border divider geometry.

FINISH: unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance
