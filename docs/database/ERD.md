# Preliminary Entity Relationship Diagram (ERD)
## Project: Dapoer Malika Banyuwangi

**Status:** Phase 06.5 Engineering Baseline (v1.2) — Aligns with Developer Engineering Decisions (`ADR-008`–`ADR-011`); `OQ-002`, `OQ-003`, `OQ-004`, `OQ-005`, `OQ-006`, `OQ-007`, `OQ-009`, `OQ-014` remain `PENDING BUSINESS CONFIRMATION`.

```mermaid
erDiagram
    users {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at
        string password
        string remember_token
        timestamp created_at
        timestamp updated_at
    }

    whatsapp_settings {
        bigint id PK
        string label
        string phone_number UK
        timestamp created_at
        timestamp updated_at
    }

    whatsapp_template_contexts {
        bigint id PK
        string context_key UK
        string name
        timestamp created_at
        timestamp updated_at
    }

    whatsapp_templates {
        bigint id PK
        bigint context_id FK
        string name
        text body
        boolean is_active
        bigint active_context_id UK "Generated nullable unique"
        timestamp created_at
        timestamp updated_at
    }

    categories {
        bigint id PK "Baseline OQ-004"
        string name
        string slug UK
        text description
        int sort_order
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    products {
        bigint id PK
        bigint category_id FK "Baseline OQ-004 (RESTRICT)"
        string name
        string slug
        string active_slug UK "Generated nullable unique (OQ-014)"
        text description
        bigint price "IDR integer, no default"
        boolean is_available "Boolean baseline OQ-003"
        boolean is_published
        boolean is_featured
        string meta_title
        string meta_description
        timestamp archived_at "Baseline OQ-014"
        timestamp deleted_at "Baseline OQ-014 (SoftDeletes)"
        timestamp created_at
        timestamp updated_at
    }

    product_images {
        bigint id PK "Gallery baseline OQ-002"
        bigint product_id FK "ON DELETE RESTRICT"
        string disk
        string path
        string alt_text
        boolean is_primary
        bigint primary_product_id UK "Generated nullable unique"
        smallint sort_order
        smallint width
        smallint height
        int file_size_bytes
        timestamp created_at
        timestamp updated_at
    }

    whatsapp_template_contexts ||--|{ whatsapp_templates : "owns templates"
    categories ||--o{ products : "categorizes (food types)"
    products ||--o{ product_images : "has gallery images"
```

> **Notes:**
> 1. `users` reflects the implemented Phase 04.3 schema without an invented `role` column while `OQ-006` is unresolved.
> 2. `products` uses boolean `is_available` (`ADR-011`) with no `stock_quantity` column, and separates `is_published`, `archived_at`, and `deleted_at` (`ADR-010`).
> 3. `carts` (`ADR-009`) and `order_inquiries` (`OQ-007`) are omitted from the database schema; MVP cart uses HTTP session storage.
> 4. `whatsapp_template_contexts` and `whatsapp_templates` preserve the existing Phase 04.3 schema unchanged.
