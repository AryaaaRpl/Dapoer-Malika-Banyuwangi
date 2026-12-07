# System Context Diagram — Dapoer Malika Banyuwangi

```mermaid
flowchart TD
    Visitor["Public Visitor / Customer (Unauthenticated Browser)"]
    Admin["Administrator / Business Owner (Authenticated Browser)"]
    Crawler["Search Engine Crawlers (Googlebot, etc.)"]

    subgraph TrustBoundary["Trust Boundary: Dapoer Malika Web Platform"]
        App["Dapoer Malika Laravel 13 Monolith (SSR + Admin + WhatsApp Engine)"]
        DB[("Database (MySQL Candidate / SQLite Test)")]
        Storage[("File Storage (Laravel Storage / Public Disk)")]
    end

    WhatsApp["WhatsApp Client / wa.me Deep Link (External Channel)"]

    Visitor -->|"HTTPS: Browse Landing, Catalog, Product Detail"| App
    Visitor -->|"HTTPS POST: Submit Order / Inquiry Action"| App
    App -->|"302 / Link: https://wa.me/{phone}?text=..."| Visitor
    Visitor -->|"Opens Prefilled Chat & Completes Payment Externally"| WhatsApp
    WhatsApp <-->|"Manual Order Confirmation & Payment"| Admin

    Admin -->|"HTTPS (Authenticated + CSRF): Manage Products, Images, Templates, WA Number"| App
    Crawler -->|"HTTPS GET: HTML Pages, /sitemap.xml, /robots.txt"| App

    App <-->|"SQL Queries & Transactions"| DB
    App <-->|"Read / Write / Delete Product Images"| Storage
```
