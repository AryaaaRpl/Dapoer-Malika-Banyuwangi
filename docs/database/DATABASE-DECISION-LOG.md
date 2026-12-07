# Database Decision and Assumption Register
## Project: Dapoer Malika Banyuwangi

**Document Version:** 1.2 (Phase 06.5 Engineering Baseline Revision)  
**Date:** 2026-12-07  
**Phase:** Phase 06.5 — Engineering Decision & Scope Revision

> **Governance Rule:** Phase 06.5 records **Developer Engineering Decisions** for the target schema baseline (`ADR-008`–`ADR-011`), while preserving `PENDING BUSINESS CONFIRMATION` on all unresolved `OQ-*` business policies. Final migrations must still respect confirmation gates.

---

| ID | OQ Ref | Unresolved Design Choice | Schema Impact | Phase 06.5 Engineering Baseline | Required Confirmation Before Final Schema | Status |
|---|---|---|---|---|---|---|
| **DB-DEC-001** | `OQ-002` | Single image column on `products` vs. `product_images` gallery | `product_images` table with `primary_product_id` unique & `sort_order` | **Developer Baseline:** Multi-image gallery (`product_images`, `ADR-008`) | Business Owner confirmation of gallery scope | `PENDING BUSINESS CONFIRMATION` |
| **DB-DEC-002** | `OQ-003` | Binary availability vs. numeric stock quantity | `products.is_available` (`TINYINT(1)`), no `stock_quantity` | **Developer Baseline:** Boolean availability (`is_available`, `ADR-011`) | Business Owner confirmation of binary availability | `PENDING BUSINESS CONFIRMATION` |
| **DB-DEC-003** | `OQ-004` | Product categories in MVP | `categories` table + `products.category_id` FK (`ON DELETE RESTRICT`) | **Developer Baseline:** Food-type `categories` enabled (`FR-019`) | Business Owner confirmation of categories in MVP | `PENDING BUSINESS CONFIRMATION` |
| **DB-DEC-004** | `OQ-005` | Single global WhatsApp number vs. multiple numbers | Single-row `whatsapp_settings` vs. multi-row with `default_lock` | Clean single-number baseline | Confirm single vs. multiple WhatsApp numbers | `PENDING BUSINESS CONFIRMATION` |
| **DB-DEC-005** | `OQ-006` | Admin-only vs. RBAC roles | Do not add `users.role` until `OQ-006` resolved | **Developer Baseline:** Admin-only boundary (`/admin` `403`), extensible to RBAC | Confirm admin access scope & RBAC requirements | `PENDING BUSINESS CONFIRMATION` |
| **DB-DEC-006** | `OQ-007` | Stateless WhatsApp redirect vs. persisted inquiry click logs | Presence of `order_inquiries` table | Omitted `order_inquiries` from MVP schema | Confirm whether click-log persistence is required | `PENDING BUSINESS CONFIRMATION` |
| **DB-DEC-007** | `OQ-008` | Production DB engine (MySQL 8.0+ / MariaDB / SQLite) | Migration syntax & engine compatibility | Target MySQL 8.0+ InnoDB + SQLite 3.31.0+ compatible virtual columns | Confirm hosting tier & supported DB engine/version | `PENDING BUSINESS CONFIRMATION` |
| **DB-DEC-008** | `OQ-009` | Single-product ordering vs. multi-product cart | Session cart vs. DB cart/line-item tables | **Developer Baseline:** Session-based multi-product cart, no DB cart tables (`ADR-009`) | Business Owner confirmation of multi-product cart UX | `PENDING BUSINESS CONFIRMATION` |
| **DB-DEC-009** | `OQ-014` | Hard-delete vs. archive vs. soft-delete for products | `archived_at`, `deleted_at`, `active_slug`, `product_images` `ON DELETE RESTRICT` | **Developer Baseline:** Archive + soft delete + restore (`ADR-010`), no normal-CRUD hard delete | Business Owner confirmation of archival/soft-delete policy | `PENDING BUSINESS CONFIRMATION` |
| **DB-DEC-010** | `OQ-015` | Email password reset vs. CLI reset | Active use of `password_reset_tokens` table | Retained `users.email_verified_at`; reset table deferred until confirmed | Confirm account recovery expectation & SMTP availability | `PENDING BUSINESS CONFIRMATION` |
| **DB-DEC-011** | `FR-007` | Template integrity: Parent context + generated `active_context_id` | Eliminates circular FK; works in MySQL 5.7.6+/8.0+ & SQLite 3.31.0+ | **Implemented (Phase 04.3)** — Preserved unchanged | Verify in live MySQL 8.0+ before production | `IMPLEMENTED (MYSQL UNVERIFIED)` |
