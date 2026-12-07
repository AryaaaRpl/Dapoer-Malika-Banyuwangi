# Phase 06.2 — Landing Page Redesign Report (v2)
Project: Dapoer Malika Banyuwangi · Date: 2026-12-07

> **Status: implemented, NOT built or rendered.** The authoring sandbox had no PHP, no `vendor/`, no `node_modules` and no network. Vite build, `php -l`, PHPUnit, Blade SSR and browser review were **not run** (see section 7).
> v2 supersedes the earlier v1 (cream / terracotta / serif), which matched common generic "editorial" defaults and did not suit a catalog site backed by a POS.

## 1. Direction
Modern food-catalog site for a business that runs a POS. One memorable element: a **nota (POS receipt)** in the hero that summarises how ordering works. Everything else stays quiet and functional.
No invented photos, products, history, claims, contact details or WhatsApp CTA.

## 2. Design system (`resources/css/app.css`)
| Token | Hex | Role |
|---|---|---|
| daun | #123524 | pandan green: structure, dark bands (hero, contact, footer) |
| daun-soft | #E5ECDE | pale surface (empty state, "Cara pesan") |
| kertas | #F6F8F2 | page paper |
| tinta / lumut | #0F1F17 / #44574B | text primary / secondary (lumut on kertas ≈7:1) |
| sambal | #D7261E (hover #B01D17) | actions only (white text ≈5:1) |
| kunyit | #F2B705 | status markers and the nota stripe only |
| garis | #CFD8C6 | borders |

Type: **Bricolage Grotesque** 600/800 (display, tight tracking) + **Instrument Sans** 400/500/600 (body/UI); the nota uses the system monospace stack (no extra font). Headings are sentence case; no tracked all-caps labels, no decorative numbering.
Radius hierarchy: 8px buttons, 12px cards, 16px empty-state panel, full pills for status; the nota has a sawtooth bottom edge.
Motion: one page-load moment (the nota "prints" down); disabled under `prefers-reduced-motion`. Hover effects are colour-only.

## 3. Sections
1. **Header:** wordmark in display type, 44px targets, dark "Kontak" button, mobile menu with Escape/auto-close.
2. **Hero:** green band, headline "Lihat menu, cek stok, pesan lewat WhatsApp." (business name present for SEO via `sr-only` in the h1), primary red / secondary outline buttons, tilted nota on desktop (flat on mobile).
3. **Katalog:** empty state keeps the literal heading *Katalog Produk Sedang Dipersiapkan* and shows an `aria-hidden` anatomy card (photo, name, description, stock status, price, detail link) so the future grid is understood. Product branch uses the same data keys as before and is ready for image, name, description, price, availability, detail URL.
4. **Cara pesan:** the only numbered element, because it is a real 3-step sequence. Replaces the old services block; wording taken from the previous copy.
5. **Tentang:** large statement + the two existing paragraphs.
6. **Kontak:** WhatsApp CTA only when `$whatsappContactUrl !== null`; otherwise a "WhatsApp segera tersedia" pill. No number, address or hours.
7. **Footer:** green, large wordmark, nav, copyright.

Anchors are now `#produk`, `#cara-pesan`, `#tentang`, `#kontak`.

## 4. Files
- Modified: `resources/css/app.css`, `resources/js/app.js` (from v1), `resources/views/layouts/public.blade.php`, `pages/home.blade.php`, `components/public/header|footer|featured-products.blade.php`, **`vite.config.js`** (adds Bricolage Grotesque via the existing `bunny()` font helper).
- Created/Deleted: none. Untouched: controller, routes, services, migrations, tests, SEO/OG/canonical/JSON-LD.

## 5. Accessibility
Skip link, landmarks, `aria-labelledby` per section, `aria-expanded/controls` on the menu toggle, visible focus ring (sambal on light, kunyit on dark), ≥44px targets, decorative nota details and the anatomy card are `aria-hidden`, nota uses a real `<dl>`.

## 6. Verification done here
Static Blade directive balance; stale-token grep (no old colour/font names left in `resources/`, except Laravel's default `welcome.blade.php`); manual read-through against `PublicLandingPageTest` (brand string, empty-state heading, landmarks, meta tags, no `wa.me` when unconfigured).

## 7. Must run locally
```
npm install && npm run build          # needs network the first time (Bricolage Grotesque via Bunny)
php -l app/Http/Controllers/Public/HomeController.php routes/web.php
php artisan test --filter=PublicLandingPageTest
php artisan serve                      # review 360, 390, 768, 1366, 1440 px; console + overflow
```
If the font fetch fails offline, remove the `bunny('Bricolage Grotesque', …)` entry in `vite.config.js`; the site falls back to system sans.
Things to eyeball: hero headline wrap at 360px, nota sawtooth edge/tilt/print animation (CSS mask + clip-path) in Safari, "Cara pesan" step markers.

## 8. Limitations and next steps
- Not visually verified. The hero is typographic; real food photography would lift it most.
- Nota text only restates the existing ordering flow; revise it if the POS flow changes. No live POS data is shown.
- A product detail page, categories, search/filter and cart/checkout are out of scope (not requested and restricted by phase rules).
- Assets still needed: official logo, product/hero photos with alt text, confirmed WhatsApp number (OQ-001), address/hours if they should appear.
