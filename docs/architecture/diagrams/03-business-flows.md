# Key Business Flow Sequence Diagrams — Dapoer Malika Banyuwangi

## 1. Public Catalog Browsing (`FR-002`, `NFR-004`, `NFR-005`)

```mermaid
sequenceDiagram
    actor V as Public Visitor
    participant C as CatalogController
    participant Cache as Laravel Cache
    participant DB as Database
    participant View as Blade SSR View

    V->>C: GET /products?page=1
    C->>C: Validate page param
    C->>Cache: Check cached catalog page
    alt Cache Hit
        Cache-->>C: Paginated product DTOs/models
    else Cache Miss
        C->>DB: Query published products (eager load images, paginate)
        DB-->>C: Paginated result
        C->>Cache: Store under explicit catalog key
    end
    C->>View: Render HTML with canonical & SEO metadata
    View-->>V: 200 OK (HTML)
```

## 2. Product Detail Access (`FR-003`, `FR-004`, `NFR-010`)

```mermaid
sequenceDiagram
    actor V as Public Visitor
    participant C as ProductController
    participant DB as Database
    participant SEO as SEO & JSON-LD Builder
    participant View as Blade SSR View

    V->>C: GET /products/{slug}
    C->>DB: Find published product by slug
    alt Not Found or Unpublished
        DB-->>C: null
        C-->>V: 404 Not Found (Friendly Error Page)
    else Found
        DB-->>C: Product entity
        C->>SEO: Build meta tags, canonical URL, JSON-LD Product schema
        C->>View: Render detail page (show order CTA if available, else availability_inquiry)
        View-->>V: 200 OK (HTML)
    end
```

## 3. WhatsApp Order Initiation (`FR-005`, `FR-012`, `BR-003`, `SEC-003`)

```mermaid
sequenceDiagram
    actor Cust as Customer
    participant MW as CSRF + RateLimit Middleware
    participant Ctrl as WhatsAppInitiationController
    participant Req as OrderInitiationRequest
    participant DB as Database
    participant WA as WhatsAppLinkGenerator
    participant Ext as WhatsApp (wa.me)

    Cust->>MW: POST /whatsapp/initiate (context=order, product_id, quantity, customer_name, _token)
    MW->>Ctrl: Forward valid CSRF & within rate limit
    Ctrl->>Req: Validate quantity (>=1), context, sanitize customer_name (strip \r\n)
    alt Validation Fails
        Req-->>Cust: 422 Validation Error / Redirect back with errors
    else Valid Input
        Ctrl->>DB: Fetch authoritative Product (price, availability) & Business WA Number
        alt Product Unavailable or Misconfigured
            Ctrl-->>Cust: Friendly error message + Log error (REL-004)
        else Product Available
            Ctrl->>WA: Compute order_total = price * quantity (ignore client prices)
            WA->>DB: Fetch active template for context='order'
            WA->>WA: Render plain text + optional fallback + rawurlencode()
            WA-->>Ctrl: https://wa.me/{phone}?text={encoded}
            Ctrl-->>Cust: 302 Redirect / Open WhatsApp URL
            Cust->>Ext: Send prefilled message & arrange payment externally
        end
    end
```

## 4. Product Inquiry (`FR-005`, `FR-006`)

```mermaid
sequenceDiagram
    actor Cust as Customer
    participant Ctrl as WhatsAppInitiationController
    participant DB as Database
    participant WA as WhatsAppLinkGenerator

    Cust->>Ctrl: POST /whatsapp/initiate (context=product_inquiry or availability_inquiry, product_id, customer_name)
    Ctrl->>Ctrl: Validate context & sanitize customer_name
    Ctrl->>DB: Fetch Product (name, price, availability) & active template for context
    alt Product Not Found or Template/Number Missing
        Ctrl-->>Cust: 404 or friendly error + log
    else Valid
        Ctrl->>WA: Render plain text using context-scoped Variable Registry
        WA-->>Ctrl: https://wa.me/{phone}?text={encoded}
        Ctrl-->>Cust: Redirect to WhatsApp URL
    end
```

## 5. Admin Product Creation & Image Upload (`FR-014`, `FR-015`, `SEC-005`, `REL-002`)

```mermaid
sequenceDiagram
    actor Adm as Administrator
    participant MW as Auth + Policy + CSRF
    participant Ctrl as AdminProductController
    participant Img as ImageService
    participant FS as Laravel Storage
    participant DB as Database
    participant Cache as Laravel Cache

    Adm->>MW: POST /admin/products (product fields + image file)
    MW->>Ctrl: Authorized admin
    Ctrl->>Ctrl: Validate FormRequest (name, slug, price >= 0, MIME, binary image, size/dims)
    alt Validation Fails
        Ctrl-->>Adm: 422 Validation Errors
    else Valid
        Ctrl->>Img: Process & optimize image (e.g., WebP, randomized filename)
        Img->>FS: Store image in non-executable public disk
        Ctrl->>DB: Begin Transaction -> Insert Product & image reference -> Commit
        alt DB Failure
            DB-->>Ctrl: Exception
            Ctrl->>FS: Rollback / delete orphaned uploaded image
            Ctrl-->>Adm: 500 Friendly Error + Log
        else Success
            Ctrl->>Cache: Invalidate catalog/landing/sitemap cache keys
            Ctrl-->>Adm: Redirect with success flash
        end
    end
```

## 6. WhatsApp Template Activation & Replacement (`FR-007`, `BR-002`, `REL-002`)

```mermaid
sequenceDiagram
    actor Adm as Administrator
    participant Ctrl as AdminTemplateController
    participant Svc as TemplateLifecycleService
    participant DB as Database
    participant Cache as Laravel Cache

    Adm->>Ctrl: POST /admin/whatsapp-templates/{templateB}/activate
    Ctrl->>Svc: activate(templateB)
    Svc->>DB: Begin Transaction
    Svc->>DB: Lock active row(s) for templateB.context (SELECT ... FOR UPDATE)
    Svc->>DB: Deactivate currently active templateA for context
    Svc->>DB: Activate templateB for context
    Svc->>DB: Commit Transaction
    Svc->>Cache: Invalidate active template cache for context
    Svc-->>Ctrl: Success
    Ctrl-->>Adm: Redirect with confirmation (exactly 1 active template preserved)
```

## 7. Admin Authentication & Authorization (`FR-013`, `SEC-001`, `SEC-002`, `SEC-006`)

```mermaid
sequenceDiagram
    actor User as Unauthenticated / Admin User
    participant MW as Auth + Throttle Middleware
    participant Auth as AdminAuthController
    participant DB as Database

    User->>MW: GET /admin/products
    alt Not Authenticated
        MW-->>User: 302 Redirect to /admin/login
    end

    User->>MW: POST /admin/login (email, password, _token)
    alt Rate Limit Exceeded
        MW-->>User: 429 Too Many Requests
    else Within Limit
        MW->>Auth: Forward request
        Auth->>DB: Lookup user & verify bcrypt/argon2id hash
        alt Invalid Credentials
            Auth-->>User: Generic error ("Kredensial tidak valid") + Log failed attempt
        else Valid Credentials & Authorized Role
            Auth->>Auth: Regenerate session ID & CSRF token
            Auth-->>User: 302 Redirect to /admin
        end
    end
```
