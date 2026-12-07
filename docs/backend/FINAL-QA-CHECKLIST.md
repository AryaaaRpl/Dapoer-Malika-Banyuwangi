# Final QA Checklist — Dapoer Malika Banyuwangi MVP

**Date:** 2026-12-07  
**Release Verdict:** **READY FOR PRODUCTION PENDING BUSINESS DECISIONS**

---

## 1. Automated Verification (Completed)

- [x] **Full Test Suite:** `php artisan test` — `106` passed, `544` assertions, `0` failures.
- [x] **Vite Production Build:** `npm run build` — succeeded (`446ms`).
- [x] **Database Migrations:** `php artisan migrate:status` — all `9` migrations ran cleanly; no `carts`, `cart_items`, `orders`, or `order_items` tables created.
- [x] **Route Inspection:** `php artisan route:list --except-vendor` — `36` routes verified.
- [x] **Orphan Image Cleanup Dry-Run:** `php artisan catalog:cleanup-orphan-images --dry-run` — exit code `0`.
- [x] **Headless Browser Smoke Check:** Verified HTTP `200` and DOM rendering for `/`, `/products`, `/cart`, and `/admin/login` at desktop (`1280x800`) and mobile (`390x844`) with `0` JS errors.

## 2. Manual QA Items for Staging / Tomorrow

- [ ] **Configure `WHATSAPP_BUSINESS_NUMBER` (`OQ-001`):** Set real business WhatsApp number in staging `.env` and test end-to-end `POST /cart/checkout` -> `wa.me` handoff on an actual mobile device with WhatsApp installed.
- [ ] **Activate Production WhatsApp Templates (`OQ-011`):** Seed/activate approved `order`, `availability_inquiry`, `product_inquiry`, and `general_contact` templates in `whatsapp_templates`.
- [ ] **Admin Production Auth (`OQ-006`):** Confirm production admin authorization policy (`EnsureAdminAuthorized` currently gates to `APP_ENV=local` + `DEV_ADMIN_EMAIL`).
- [ ] **MySQL `8.0+` Verification (`AUD-P67-005`):** Run migrations and test concurrent `publish()` vs. image `delete()` and category deletion against a live MySQL `8.0+` instance.
- [ ] **Image Upload & Storage Link:** Run `php artisan storage:link` on staging and verify WebP upload, gallery reorder (`←` / `→`), primary badge preservation, and public rendering on `/products/{slug}`.
- [ ] **Responsive & Visual Review:** Manually inspect `/`, `/products`, `/products/{slug}`, `/cart`, and `/admin/*` on mobile and desktop viewports with real product photography.
