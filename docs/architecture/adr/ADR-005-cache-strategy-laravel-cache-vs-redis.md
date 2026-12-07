# ADR-005: Application Caching Strategy (Laravel Cache First, Redis Only If Justified)

**Status:** Proposed (Pending `OQ-008`, `NFR-004` Approval)  
**Date:** 2026-12-07  
**Related Requirement IDs:** `NFR-003`, `NFR-004`, `FR-001`, `FR-002`, `FR-007`, `OQ-008`

## Context
Public storefront pages (`/` and catalog) and active WhatsApp templates are read frequently and mutated infrequently by administrators. However, Phase 01 Environment Audit confirmed Redis is not installed in the current environment, and production hosting (`OQ-008`) is not yet confirmed.

## Decision
Use **Laravel's Cache abstraction (`Cache`)** backed by the `database` or `file` driver initially, with explicit cache keys and **event/service-driven invalidation** whenever an admin creates, updates, deletes, or activates a product, template, or WhatsApp setting. Introduce **Redis** only if production traffic, hosting support (`OQ-008`), or measurable latency metrics justify an in-memory store.

## Alternatives Considered
1. **Mandatory Redis from Day 1:** Rejected. Adds operational dependency not available on all shared hosting plans (`OQ-008`) and unnecessary for initial catalog traffic.
2. **No Caching:** Rejected. Increases database query load on landing/catalog pages and sitemap generation.

## Consequences
- **Positive:** Zero extra infrastructure required for MVP; seamless upgrade path to Redis by changing `CACHE_STORE=redis` in `.env`.
- **Negative / Trade-offs:** File/database cache invalidation must be carefully scoped (avoiding `Cache::flush()` side effects if sessions share the same store; use explicit keys or dedicated cache store).
