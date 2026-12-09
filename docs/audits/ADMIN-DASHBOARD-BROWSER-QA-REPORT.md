# D.1 — Admin Dashboard Browser UI/UX QA Report

**Project:** Dapoer Malika Banyuwangi  
**Mode:** Strictly Read-Only Browser QA  
**Date:** 2026-12-08  
**Reference:** `docs/frontend/ADMIN-DASHBOARD-REDESIGN-REPORT.md`  

---

## 1. QA Scope and Environment

- **Server:** Local Laravel development server (`http://127.0.0.1:8099`) backed by local SQLite test data (`5` products: `3` published, `2` soft-deleted; `1` active WhatsApp template).
- **Strict Read-Only Compliance:** Zero source files, CSS, JS, Blade templates, tests, or database records were modified. Mutating `POST`/`PUT`/`PATCH`/`DELETE` forms (create, update, delete, activate) were **not** submitted.
- **Pre-QA Discovery:** Inspected `docs/frontend/ADMIN-DASHBOARD-REDESIGN-REPORT.md`, `resources/views/layouts/admin.blade.php`, `resources/css/admin.css`, `resources/css/app.css`, `resources/js/app.js`, and `routes/web.php`.

---

## 2. Browser and Viewport Details

Executed via headless Chromium WebView browser automation across all 5 required viewport profiles:

| Device Profile | Width | Height |
| :--- | :--- | :--- |
| Desktop | `1440px` | `900px` |
| Laptop | `1280px` | `800px` |
| Tablet | `768px` | `1024px` |
| Mobile | `390px` | `844px` |
| Small Mobile | `360px` | `800px` |

---

## 3. Pages Inspected

All inspected routes returned HTTP `200 OK`:
- `/admin/login`
- `/admin` (Dashboard)
- `/admin/products` (including GET tabs: `Semua Aktif`, `Tayang`, `Draf`, `Diarsipkan`, `Tempat Sampah`, and `?q=Nasi` search)
- `/admin/products/create`
- `/admin/products/5/edit` (including `Galeri Gambar (1)` section and `Status Lifecycle` aside)
- `/admin/categories`
- `/admin/categories/create`
- `/admin/whatsapp-settings`
- `/admin/whatsapp-templates`
- `/admin/whatsapp-templates/create` (including context switch + variable picker + live `POST /admin/whatsapp-templates/preview` JSON `200 OK`)
- `/admin/whatsapp-templates/1/edit`

---

## 4. Desktop Results (`1440x900` & `1280x800`)

- **Admin Shell:** Permanent `240px` (`15rem`) sidebar (`#adm-sidebar`), topbar (`96.8px` tall), content column starting at `x: 240px`, zero horizontal overflow (`body` / `html` `width <= viewport`). Active route highlights with `aria-current="page"`.
- **Dashboard (`/admin`):** Summary sentence (`"3 dari 5 produk sedang tayang di website."`) and `.adm-ledger` (`544px` wide, 5 rows at `47px` height) align cleanly. Note: `.adm-crumbs` is omitted on `/admin` (`0` crumbs), and `.adm-ledger__row` staggered fade-in (~700ms) leaves lower rows invisible immediately on initial paint.
- **Content Pages:** Two-column edit/gallery layout (`/admin/products/5/edit`) and WhatsApp preview split (`/admin/whatsapp-templates/create`) fit cleanly at both `1440x900` and `1280x800` without right-edge clipping. Product gallery image loaded cleanly (`181.2x135.9px`, `0` broken images).
- **Form Defect Observed:** `<select class="adm-input">` controls render `65.6px` tall with the dropdown chevron (`▼`) wrapped onto a second line below the option text across `/admin/products`, `/admin/products/create`, `/admin/products/5/edit`, and `/admin/whatsapp-templates/create`.

---

## 5. Tablet Results (`768x1024`)

- Toggle button (`[data-adm-menu-toggle]`) is visible (`aria-expanded="false"`, `aria-controls="adm-sidebar"`).
- **Observed Defect:** When closed at `768x1024`, `#adm-sidebar` is translated off-canvas (`x: -231.05px`, `width: 288px`) while remaining `visibility: visible` in the accessibility/render tree (unlike `360x800` / `390x844` where it is hidden).
- When opened, `#adm-sidebar` (`288px` at `x: 0`) and the full-viewport scrim (`768x1024`) display cleanly.

---

## 6. Mobile Results (`390x844` & `360x800`)

- **Page Overflow:** `0` page-level horizontal overflow (`bodyW` / `htmlW <= viewport`) across `/admin/login`, `/admin`, `/admin/products`, `/admin/categories`, `/admin/whatsapp-templates`, and `/admin/whatsapp-settings`.
- **Tables & Tabs:** Tables on `/admin/products` (`492.4px` inside `304.8px`/`335.2px` wrapper) and `/admin/categories` (`452.7px` inside `320px`/`350.4px` wrapper) scroll inside their wrappers. Filter tabs scroll horizontally inside their container.
- **Touch Targets:** Table row action buttons (`Edit`, `Nonaktifkan`, `Hapus`) measure `36px` tall, and dashboard text links (`Kelola produk`, product names) measure `20–24px` tall (below `44px`).

---

## 7. Drawer and Keyboard Interaction Results

Tested at `768x1024`, `390x844`, and `360x800`:
- **Open/Close:** Toggle opens drawer (`aria-expanded="true"`, `body.adm-lock` added); `[data-adm-menu-close]`, scrim click, `Escape` key, and nav-link click all close the drawer and reset `aria-expanded="false"`.
- **Focus Trap & Restore:** `10` consecutive `Tab` presses remained inside `#adm-sidebar` while open; `Escape` returned focus to `[data-adm-menu-toggle]`.
- **Observed Defects:**
  - `body.adm-lock` does **not** lock mouse-wheel scrolling of `<main>` while the drawer is open (`mainY` shifted `183.2 -> -216.8` on `360`/`390`, `144.8 -> -60.8` on `768`).
  - Resizing from `390x844` (drawer open) to `1280x800` closes the drawer and removes `adm-lock`, but leaves `aria-expanded=""` instead of `"false"`.
- **Back/Forward & Live Preview:** Browser Back/Forward (`/admin` -> `/admin/products` -> `/admin/categories`) accurately restored URLs and `aria-current="page"`. On `/admin/whatsapp-templates/create`, switching context updated the variable picker, clicking `Nama Toko` inserted `{{business_name}}`, and live preview returned `200 OK`.
- **Unverified Behavior:** Mutating `POST` submit feedback (`Memproses…`, `disabled`, `aria-busy="true"`, bfcache reset) was **not** triggered in order to respect Strict Read-Only QA mode (`POST /admin/whatsapp-settings/validate` has no button on `/admin/whatsapp-settings`, and `/admin/products` GET filter navigation does not trigger `Memproses…`).

---

## 8. Accessibility Observations

- **Landmarks:** `<aside aria-label="Menu admin">`, `<nav aria-label="Navigasi Admin">`, `<nav aria-label="Breadcrumb">` (on subpages), `<header>`, and `<main>` present.
- **Focus Indicators & Status:** Clear focus rings verified on login `#email` and sidebar links. Statuses pair colored dots with text labels (`• Tersedia`, `• Tayang`, `• Published (Tayang)`, `• Aktif`, `• Utama`).
- **Accessibility Defects:**
  - `/admin` contains an empty hidden `<h2>` element (`text: ""`, `visible: false`).
  - `/admin/products` contains `2` empty unassociated `<label>` tags (`for=""`, `text: ""`).
  - `/admin/products/5/edit` contains `1` empty unassociated `<label>` tag; `is_available` and `is_featured` checkboxes rely on implicit wrapping without `for`/`id`.
  - `#adm-sidebar` remains `visibility: visible` off-screen (`x: -231px`) when closed at `768x1024`.

---

## 9. Console and Network Observations

- **JavaScript Console Errors:** `0` across all pages and viewports.
- **Failed Network Requests (`>= 400`):** `0`.
- **Broken Images:** `0` (`naturalWidth > 0` on all visible images).

---

## 10. Evidence References

- Host-observed browser verification origin: `http://127.0.0.1:8099` (`blocked_origins: none`).
- Latest QA screenshot captured at `C:/Users/Aryaaa/.gemini/antigravity/brain/1acc1a67-84e1-44a6-b6c3-0abfe8a05c63/browser_evidence/ce078d65-a64d-421a-b6c3-0abfe8a05c63/final_step_56.png`.

---

## 11. Findings Classified by Severity

### Medium (Verified Defects)

1. **`ADM-QA-001` (Medium) — `<select class="adm-input">` Chevron Wraps Onto Second Line (`65.6px` Height)**
   - **Pages & Viewports:** `/admin/products`, `/admin/products/create`, `/admin/products/5/edit`, `/admin/whatsapp-templates/create` across `1440x900`, `1280x800`, and `360x800`.
   - **Expected:** Single-line `44px`-tall select control matching adjacent inputs/buttons with inline right-aligned chevron.
   - **Actual:** Renders `65.6px` tall with the dropdown indicator wrapped onto a second line below the selected option text.
   - **Relevant Files:** `resources/css/app.css` (`select` base rule), `resources/css/admin.css` (`.adm-input`).

2. **`ADM-QA-002` (Medium) — UTF-8 Mojibake (`â€”`) Across All Admin Page `<title>` Tags and SEO Placeholders**
   - **Pages & Viewports:** `/admin/login` and all admin pages (`<title>`), plus `Meta Title (SEO)` placeholder on `/admin/products/create` and `/admin/products/5/edit`.
   - **Expected:** Clean em-dash `—` (e.g., `Dasbor Admin — Dapoer Malika Banyuwangi`).
   - **Actual:** Displays `â€”` (`Masuk Admin â€” Dapoer Malika Banyuwangi`, `Produk â€” ...`, `Contoh: Nasi Tempong Ayam â€” Dapoer Malika`).
   - **Relevant Files:** `resources/views/layouts/admin.blade.php`, `resources/views/pages/admin/login.blade.php`, `resources/views/pages/admin/products/{create,edit}.blade.php`.

3. **`ADM-QA-003` (Medium) — Drawer Scroll Lock (`body.adm-lock`) Ineffective & Off-Canvas Visibility at `768x1024`**
   - **Pages & Viewports:** All admin pages at `768x1024`, `390x844`, `360x800`.
   - **Expected:** Background `<main>` does not scroll while drawer is open; closed drawer is hidden (`visibility: hidden` / `inert`) at `768x1024`; resizing to `1280x800` sets `aria-expanded="false"`.
   - **Actual:** Mouse-wheel scrolling moves `<main>` while `body.adm-lock` is applied (`mainY` shifted `183.2 -> -216.8`); `#adm-sidebar` remains `visibility: visible` off-screen (`x: -231px`) when closed at `768x1024`; resizing to `1280x800` clears `aria-expanded` to `""`.
   - **Relevant Files:** `resources/css/admin.css` (`.adm-lock`, `.adm-js .adm-side`), `resources/js/app.js` (`setDrawer`).

### Low (Verified Defects)

4. **`ADM-QA-004` (Low) — Empty Hidden `<h2>` and Unassociated Empty `<label>` Elements**
   - **Pages:** `/admin` (empty hidden `<h2>`), `/admin/products` (`2` empty `<label>` elements), `/admin/products/5/edit` (`1` empty `<label>`).
   - **Actual:** Empty heading and unassociated `<label>` nodes pollute accessibility tree.

5. **`ADM-QA-005` (Low) — Minor Layout, Touch Target & Animation Polish**
   - **Details:**
     - `.adm-ledger__row` staggered entrance animation leaves lower dashboard rows blank for ~700ms on load.
     - On `/admin/whatsapp-settings`, `"Nama bisnis"` wraps onto 2 lines in the status ledger.
     - Table action buttons (`36px` tall) and dashboard text links (`20–24px` tall) are below `44px` touch target height on mobile.
     - `.adm-crumbs` is absent on `/admin` root dashboard.

### Info (Unverified / Observations)

6. **`ADM-QA-006` (Info) — Non-Mutating Submit Feedback (`Memproses…`) Unverified in Strict Read-Only Mode**
   - **Detail:** `Validasi Format` button is not present on `/admin/whatsapp-settings`, and GET filter submission on `/admin/products` navigates immediately without disabling the button. Mutating `POST` forms were intentionally not submitted.

---

## 12. Release Recommendation

Recommend resolving `ADM-QA-001` (`<select>` height/chevron wrapping), `ADM-QA-002` (UTF-8 `â€”` mojibake), `ADM-QA-003` (drawer scroll lock + `768px` off-canvas visibility + `aria-expanded`), and `ADM-QA-004` (empty heading/labels) before releasing the redesigned Admin Dashboard.

**NEEDS REMEDIATION — Material issues must be fixed before release.**
