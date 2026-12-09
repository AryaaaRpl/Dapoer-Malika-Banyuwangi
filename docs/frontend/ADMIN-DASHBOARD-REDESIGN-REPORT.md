# Admin Dashboard Redesign Report

Scope: admin interface (login, shell, dashboard, products, categories, product gallery, WhatsApp settings and templates) and the shared frontend assets it uses. No routes, controllers, FormRequests, middleware, models, migrations, config or WhatsApp runtime logic were changed.

## 1. Existing UI problems identified

- The same template chrome repeated on every page: small all-caps tracked labels (page eyebrows, form labels, table headers, buttons), identical white bordered cards, and chips for every status.
- The dashboard used five equal stat cards plus four "quick navigation" cards that repeated the sidebar.
- The sidebar was a stacked block that only turned into a column at `lg`; on small screens it sat on top of every page and pushed content down. There was no drawer, no grouping and no breadcrumbs.
- The WhatsApp template pages (`index`, `create`, `edit`, `_editor`) did not use the layout's heading. They rendered their own `h1` with `font-serif` and `bg-krem`, neither of which exists in the Tailwind theme, so those styles were silently ignored.
- The same long utility class lists were copy-pasted across 13 views, so spacing and states drifted between pages.
- Buttons and fields shared no vocabulary; destructive actions differed in weight from page to page.

## 2. Design decisions

- Same brand tokens as the public site (`daun`, `kertas`, `sambal`, `kunyit`, `garis`), Bricolage Grotesque for headings, Instrument Sans for everything else. No new colours or fonts.
- Sentence-case labels. No eyebrows above headings. Status is a coloured dot plus a text word, never colour alone.
- Sections are separated by rules and whitespace, not boxed in cards. Forms are capped at 42rem so line length stays readable.
- Dashboard: one summary sentence derived from real counts, then the figures as a dotted-leader "kitchen ledger" that reuses the `.leader-dt` rule already defined for the public receipt. The four navigation cards were removed because the sidebar already contains them. The ledger has one print-in animation on load, disabled under `prefers-reduced-motion`.
- Login: a forest-green panel with the business name set large beside the form; stacked on small screens.
- Navigation is grouped from registered routes only: Utama (Ringkasan), Katalog (Produk, Kategori), Pesan WhatsApp (Template WhatsApp, Pengaturan). No module was invented.

## 3. Files changed

New:
- `resources/css/admin.css` (shared admin component styles, imported from `app.css`)
- `docs/frontend/ADMIN-DASHBOARD-REDESIGN-REPORT.md`

Modified:
- `resources/css/app.css` (one `@import`)
- `resources/js/app.js` (drawer, submit feedback; variable-picker buttons now use shared classes)
- `resources/views/layouts/admin.blade.php`
- `resources/views/pages/admin/login.blade.php`
- `resources/views/pages/admin/dashboard.blade.php`
- `resources/views/pages/admin/categories/{index,create,edit}.blade.php`
- `resources/views/pages/admin/products/{index,create,edit}.blade.php`
- `resources/views/pages/admin/whatsapp-settings/index.blade.php`
- `resources/views/pages/admin/whatsapp-templates/{index,create,edit}.blade.php`
- `resources/views/pages/admin/whatsapp-templates/partials/_editor.blade.php`
- `tests/Feature/AdminWhatsAppManagementTest.php` (one assertion, see section 8)

No PHP application file was modified. The one modified PHP file is the test above, which executed successfully in the test run (so it parses).

## 4. Reusable pieces implemented

The brief asks for reusable components. What exists is a shared CSS vocabulary plus the layout, not separate Blade components:

- Layout: `layouts/admin` provides the shell, grouped nav, topbar, flash messages (`status`, `warning`) and the validation summary.
- Breadcrumbs: computed in the layout from the active route. Index pages show the group and page; create/edit pages add the page title. No view needed to change.
- CSS classes: buttons (`adm-btn` plus `--primary`, `--quiet`, `--danger`, `--onleaf`, `--sm`, `--block`), fields (`adm-input`, `adm-affix`, `adm-check`, `adm-label`, `adm-hint`, `adm-error`), status (`adm-status` plus `--live`, `--draft`, `--muted`, `--bad`), tables (`adm-table`), tabs (`adm-tabs`), notes and flash (`adm-note`, `adm-flash`), empty state (`adm-empty`), gallery, ledger, split layouts, WhatsApp preview bubble and variable picker.

## 5. Responsive behaviour

- Desktop (1024px and up): permanent sticky 15rem sidebar, topbar with breadcrumb and title, content column.
- Below 1024px: a top bar with a menu button; the sidebar becomes an off-canvas drawer with an overlay. The button has `aria-expanded` and `aria-controls`. Escape closes the drawer, focus is trapped inside it while open, focus returns to the button on close, the drawer closes after a nav link is used or when the viewport grows to desktop, and body scroll is locked while open.
- Without JavaScript the sidebar remains a normal block above the content; the drawer styles only apply when the script has run.
- Tables sit in an `overflow-x` wrapper. The WhatsApp template list was changed from a duplicated card+table pair to one wrapping list. Filter tabs and the main nav scroll horizontally inside their own container.
- The tablet range uses the drawer layout; there is no separate collapsed-rail mode.

## 6. Behaviour added

- Submission feedback: on submit, the clicked button changes to "Memprosesâ€¦", is disabled and gets `aria-busy`, to prevent double submits. It is restored when the page is restored from the back/forward cache.
- Native `confirm()` dialogs on destructive actions were kept unchanged.

## 7. Verification results

Run in this session (the bridge limits each command to 30 seconds, so the suite was run file by file; the totals below add up to the full suite):

- `AdminDashboardTest`: 6 passed (41 assertions)
- `AdminAuthenticationTest`: 9 passed (49)
- `AdminCategoryCrudTest`: 8 passed (60)
- `AdminProductCrudTest`: 10 passed (111)
- `AdminProductGalleryTest`: 9 passed (61)
- `AdminWhatsAppManagementTest`: 13 passed (136), after the assertion change below
- Unit suite: 47 passed (235)
- `PublicLandingPageTest`: 5, `PublicCatalogTest`: 6, `PublicCartAndCheckoutTest`: 13, `CatalogMigrationTest`: 10, `WhatsAppTemplateModelsTest`: 9, `ExampleTest` (feature): 1
- Total: 146 tests passed.
- `npm run build` (Vite): succeeded. CSS 107.71 kB (20.94 kB gzip), JS 11.93 kB (3.92 kB gzip).

These tests cover authentication, authorisation, CSRF, CRUD, gallery operations and WhatsApp management at the HTTP/markup level. They do not execute JavaScript or CSS.

## 8. Test change

One test failed after the redesign: `assertSee('order')` on the WhatsApp template index. The word only matched because the old markup contained the Tailwind class `border-garis`. It did not test any feature. I replaced it with `assertSee('Pesanan Pelanggan')`, which checks that the order context is listed. This is the only edit to an existing test.

## 9. Remaining limitations

- Browser QA was not performed. No browser was available, so desktop, tablet and mobile rendering, horizontal overflow, the drawer's focus and keyboard behaviour, contrast ratios and console errors are unverified. This must be checked manually before release.
- Reusable components are CSS classes and one layout, not Blade components. Page headers, stat cards, tables, status badges and empty states are repeated markup using shared classes. There is no `<x-admin.*>` component set.
- Confirmation dialogs are still the browser's native `confirm()`.
- Pagination uses Laravel's default links view, restyled only by whatever Tailwind already applies; it was not given a custom admin view.
- The dashboard shows only what the controller already supplies. "Unavailable products" and recent administrative activity are not shown because the dashboard controller does not provide them and the brief forbids backend changes.
- Several views use inline `style` attributes for one-off spacing. These should become classes in a cleanup pass.
- `adm-pick__ex` is assigned by the variable-picker script but has no rule in `admin.css`; the example text inherits the surrounding style.
- The ledger count animation and drawer behaviour were written but never observed running.
- The project contains no logo or brand image, so the wordmark is text only.
- The working tree still holds many uncommitted changes from earlier phases; nothing was staged or committed.
