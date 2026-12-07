# MVP Database Scope Freeze Proposal
## Project: Dapoer Malika Banyuwangi

**Document Version:** 1.1 (Phase 06.5 Engineering Baseline Revision — Pending Business Owner Sign-Off)  
**Date:** 2026-12-07  
**Phase:** Phase 06.5 — Engineering Decision & Scope Revision  
**Source Baseline:** `SRS.md` (v1.2), `BUSINESS-DECISION-REGISTER.md` (v1.2), `DATABASE-DESIGN.md` (v1.2), `ERD.md` (v1.2), `DATA-DICTIONARY.md` (v1.2), `DATABASE-DECISION-LOG.md` (v1.2), `ADR-008`–`ADR-011`

> **Governance Note:**  
> This revision aligns the proposed database scope with the **Phase 06.5 Developer Engineering Baseline** (`categories`, `products` with boolean `is_available` + `archived_at` + `deleted_at` + `active_slug`, `product_images` gallery, session-based cart with no cart tables, and no invented `users.role` column while `OQ-006` is unresolved). Unresolved `OQ-*` items **remain `PENDING BUSINESS CONFIRMATION`** and must not be treated as approved.

---

## 1. Classification of All Unresolved Open Questions (`OQ-001`–`OQ-016`)

| OQ ID | Topic | Classification | Rationale |
|---|---|---|---|
| **OQ-001** | Official business WhatsApp number | **Mandatory Business Owner Approval** | Required for production launch; dev/staging may use a placeholder E.164 test number (`[UNAPPROVED ASSUMPTION]`). |
| **OQ-002** | Single vs. multiple product images | **Mandatory Business Owner Approval** | Determines UI & upload scope; `product_images` table supports 1 primary image in MVP and expands non-destructively. |
| **OQ-003** | Binary availability vs. numeric inventory | **Safe MVP Scope Exclusion Candidate** *(requires confirmation)* | Numeric stock can be excluded in favor of binary `is_available`, pending Business Owner confirmation. |
| **OQ-004** | Product categories in MVP | **Safe MVP Scope Exclusion Candidate** *(requires confirmation)* | Flat paginated catalog works for small catalogs; categories can be added non-destructively later, pending Business Owner confirmation. |
| **OQ-005** | Single vs. multiple WhatsApp numbers | **Safe MVP Scope Exclusion Candidate** *(requires confirmation)* | Single official number in `whatsapp_settings` is sufficient for MVP, pending Business Owner confirmation. |
| **OQ-006** | Single admin vs. Owner/Admin roles | **Safe MVP Scope Exclusion Candidate** *(requires confirmation)* | Single `'admin'` role baseline; `users.role` column allows non-destructive expansion, pending Business Owner confirmation. |
| **OQ-007** | Order/inquiry click-log persistence | **Safe MVP Scope Exclusion Candidate** *(requires confirmation)* | Stateless `wa.me` handoff works cleanly without an `order_inquiries` table, pending Business Owner confirmation. |
| **OQ-008** | Production hosting environment | **Technical Decision** *(within Owner budget/domain constraints)* | Technical Lead selects MySQL 8.0+ compatible hosting stack once budget/domain constraints are given. |
| **OQ-009** | Single-product ordering vs. multi-product cart | **Safe MVP Scope Exclusion Candidate** *(requires confirmation)* | Single-product ordering from product detail page is functional MVP; cart is non-destructive later, pending Business Owner confirmation. |
| **OQ-010** | Content ownership & timeline | **Mandatory Business Owner Approval** | Operational prerequisite for UAT/launch; does not affect DB schema. |
| **OQ-011** | Finalized template variables & fallback wording | **Technical Decision** *(wording confirmed by Owner)* | Technical Lead owns registry/rendering; default seed wording awaits Owner confirmation before UAT. |
| **OQ-012** | Deadline, staging review, NFR approval | **Mandatory Business Owner Approval** | Governs release sign-off; does not affect DB schema. |
| **OQ-013** | Image upload size & pixel limits | **Technical Decision** | Technical Lead sets safe limits (e.g., 5 MB / WebP) within hosting constraints. |
| **OQ-014** | Product deletion / archival policy | **Mandatory Business Owner Approval** | Hard-delete vs. soft-delete/archive affects data recoverability expectations; cannot be assumed silently. |
| **OQ-015** | Admin password policy & recovery UX | **Technical Decision** *(recovery UX confirmed by Owner)* | Technical Lead sets password policy; email reset vs. CLI reset awaits Owner UX preference. |
| **OQ-016** | Max order quantity & `customer_name` length | **Technical Decision** *(bulk cap confirmed by Owner)* | Technical Lead sets safe validation caps (`customer_name` <= 100 chars, quantity <= 999) unless Owner specifies otherwise. |

---

## 2. Proposed MVP Schema Baseline (Phase 06.5 — 7 Core Tables)

Under the Phase 06.5 Developer Engineering Baseline (pending Business Owner confirmation on `OQ-002`, `OQ-003`, `OQ-004`, `OQ-005`, `OQ-006`, `OQ-009`, `OQ-014`), the proposed schema consists of **7 tables** (no DB `carts` or `orders` tables):

1. `users` *(implemented in Phase 04.3; no invented `role` column until `OQ-006` resolved)*
2. `whatsapp_settings` *(pending `OQ-005`)*
3. `whatsapp_template_contexts` *(implemented in Phase 04.3 — preserved unchanged)*
4. `whatsapp_templates` *(implemented in Phase 04.3 — preserved unchanged)*
5. `categories` *(Developer Engineering Decision — food-type categories, pending `OQ-004`)*
6. `products` *(Developer Engineering Decision — boolean `is_available`, `archived_at`, `deleted_at`, `active_slug`, pending `OQ-003`, `OQ-014`)*
7. `product_images` *(Developer Engineering Decision — multi-image gallery, `primary_product_id` unique, `sort_order`, pending `OQ-002`, `OQ-014`)*

**Session-Based Cart (`FR-020`, `ADR-009`):** No `carts` or `cart_items` database tables are added for MVP; session storage is sufficient.

---

## 3. Evaluation of Safe MVP Scope Exclusions

| Excluded Feature | OQ | Safe to Exclude? | Schema Impact | Non-Destructive Later? | Required Business Confirmation |
|---|---|---|---|---|---|
| **Categories** | `OQ-004` | **Yes** (for catalogs <15–20 items) | Omits `categories` table and `products.category_id`. | **Yes** — create `categories` + add nullable `category_id` FK on `products`. | Confirm whether launch catalog needs category filtering. |
| **Numeric Inventory** | `OQ-003` | **Yes** (`is_available` binary baseline) | Omits `stock_quantity`; uses `is_available` (`TINYINT(1)`). | **Yes** — add `stock_quantity`, backfill from `is_available`, drop `is_available`. | Confirm binary status suffices and no daily quota counter is needed. |
| **Cart & Multi-Product Ordering** | `OQ-009` | **Yes** (single-product order on detail page) | Zero DB impact (stateless `POST /whatsapp/initiate`). | **Yes** — add session cart or cart tables without altering existing tables. | Confirm customers can order 1 product per WhatsApp message at launch. |
| **Inquiry Click Logging** | `OQ-007` | **Yes** (WhatsApp chat is record) | Omits `order_inquiries` table. | **Yes** — add `order_inquiries` table independently later. | Confirm no admin click-log history is needed in MVP. |
| **Multiple WhatsApp Numbers** | `OQ-005` | **Yes** (1 official number) | Keeps `whatsapp_settings` minimal (`id`, `label`, `phone_number`). | **Yes** — add `is_default`/`is_active`/`default_lock` columns later. | Confirm 1 official WhatsApp number for MVP. |
| **Multiple Admin Roles** | `OQ-006` | **Yes** (single `'admin'` role) | Retains `users.role` defaulted to `'admin'`. | **Yes** — add `'owner'` role value & policies later without schema change. | Confirm whether all admins share full access at launch. |
| **Soft-Delete / Archiving** | `OQ-014` | **Conditional / Caution** | Omits `deleted_at`/`archived_at`/`active_slug`; uses `is_published` + hard-delete. | **Yes** technically (add `deleted_at` + `active_slug`), **but risky operationally** if admin expects undo. | **Mandatory:** Confirm hard-delete vs. recoverable archive/soft-delete before launch. |

---

## 4. MVP Entity & Column Scope Matrix (Phase 06.5 Canonical Baseline)

*(Aligned with `DATABASE-DESIGN.md` v1.2, `ERD.md` v1.2, and `DATA-DICTIONARY.md` v1.2. Live MySQL 8.0+ generated-column, unique-constraint, and `FOR UPDATE` concurrency verification is a **technical validation prerequisite** separate from `OQ-008` hosting-tier selection.)*

| Entity | Canonical Columns | Structure Status | OQ / Validation Dependencies |
|---|---|---|---|
| **`users`** | `id`, `name`, `email` (`UNIQUE`), `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at` | **Implemented (Phase 04.3)** *(no `role` column invented; `/admin` returns `403`)* | `OQ-006` (admin authorization/RBAC), `OQ-015` (recovery UX) |
| **`whatsapp_settings`** | `id`, `label`, `phone_number` (`UNIQUE`), `created_at`, `updated_at` | **Proposed (Not Implemented)** | `OQ-001` (number), `OQ-005` (single vs. multi-number) |
| **`whatsapp_template_contexts`** | `id`, `context_key` (`UNIQUE`), `name`, `created_at`, `updated_at` | **Implemented (Phase 04.3 — Preserved)** | Live MySQL 8.0+ concurrency verification (technical prerequisite) |
| **`whatsapp_templates`** | `id`, `context_id` (`FK RESTRICT`), `name`, `body`, `is_active`, `active_context_id` *(virtual unique)*, `created_at`, `updated_at` | **Implemented (Phase 04.3 — Preserved)** | `OQ-011` (seed wording); live MySQL 8.0+ generated-column/concurrency verification (technical prerequisite) |
| **`categories`** | `id`, `name`, `slug` (`UNIQUE`), `description`, `sort_order`, `is_active`, `created_at`, `updated_at` | **Proposed (Engineering Baseline — Not Implemented)** | `OQ-004` (`PENDING BUSINESS CONFIRMATION`) |
| **`products`** | `id`, `category_id` (`FK RESTRICT`), `name`, `slug`, `active_slug` *(virtual unique)*, `description`, `price` *(no default)*, `is_available` *(boolean only)*, `is_published`, `is_featured`, `meta_title`, `meta_description`, `archived_at`, `deleted_at`, `created_at`, `updated_at` | **Proposed (Engineering Baseline — Not Implemented)** | `OQ-003`, `OQ-004`, `OQ-014` (`PENDING BUSINESS CONFIRMATION`); live MySQL 8.0+ `active_slug` verification (technical prerequisite) |
| **`product_images`** | `id`, `product_id` (`FK RESTRICT`), `disk`, `path`, `alt_text`, `is_primary`, `primary_product_id` *(virtual unique)*, `sort_order`, `width`, `height`, `file_size_bytes`, `created_at`, `updated_at` | **Proposed (Engineering Baseline — Not Implemented)** | `OQ-002`, `OQ-014` (`PENDING BUSINESS CONFIRMATION`); live MySQL 8.0+ `primary_product_id`/locking verification (technical prerequisite) |
| **`carts` / `order_inquiries`** | *Excluded from DB schema in MVP* | **Excluded** *(session cart `ADR-009`)* | `OQ-007`, `OQ-009` (`PENDING BUSINESS CONFIRMATION`) |
