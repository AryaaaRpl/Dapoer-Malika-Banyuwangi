# Container & Component Architecture Diagram — Dapoer Malika Banyuwangi

```mermaid
flowchart TB
    Browser["User Browser (Public / Admin)"]

    subgraph LaravelApp["Laravel 13 Monolith (PHP 8.3+)"]
        MW["HTTP Middleware Layer (CSRF, Auth, Throttle, Security Headers)"]

        subgraph PublicStorefront["Public Storefront Module"]
            PubCtrl["Public Controllers (Home, Catalog, Product, Sitemap)"]
            SeoSvc["SEO Metadata & JSON-LD Builder"]
            BladePub["Blade SSR Views (Tailwind CSS 4 + Minimal Alpine.js)"]
        end

        subgraph AdminApp["Admin Application Module (/admin)"]
            AuthCtrl["Admin Auth Controller"]
            AdminCtrl["Admin Controllers (Product, Template, WhatsApp Settings)"]
            Policies["Authorization Policies & Form Requests"]
            BladeAdm["Admin Blade Views"]
        end

        subgraph WaEngine["WhatsApp Template Engine"]
            WaSvc["WhatsApp Link Generator Service"]
            Registry["Context & Variable Registry"]
            Validator["Placeholder Allowlist Validator"]
            Renderer["Safe Plain-Text Renderer + RFC 3986 Encoder"]
        end

        subgraph SharedInfra["Shared Infrastructure"]
            Models["Eloquent Models (DB Access & Transactions)"]
            ImgSvc["Image Processing & Storage Service"]
            CacheLayer["Laravel Cache (Explicit Key Invalidation)"]
            LogLayer["Structured Logger & Exception Handler"]
        end
    end

    DB[("Database")]
    FS[("Laravel Storage (Public Disk)")]

    Browser --> MW
    MW --> PubCtrl
    MW --> AuthCtrl
    MW --> AdminCtrl

    PubCtrl --> SeoSvc
    PubCtrl --> BladePub
    PubCtrl --> CacheLayer
    PubCtrl --> WaSvc

    AdminCtrl --> Policies
    AdminCtrl --> BladeAdm
    AdminCtrl --> ImgSvc
    AdminCtrl --> Validator
    AdminCtrl --> Models

    WaSvc --> Registry
    WaSvc --> Renderer
    WaSvc --> Models
    WaSvc --> CacheLayer

    ImgSvc --> FS
    Models --> DB
    AdminCtrl --> CacheLayer
    LaravelApp --> LogLayer
```
