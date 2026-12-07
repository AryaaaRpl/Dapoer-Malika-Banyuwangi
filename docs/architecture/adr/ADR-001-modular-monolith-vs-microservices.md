# ADR-001: Laravel Modular Monolith vs. Microservices

**Status:** Proposed (Aligned with `CON-004`)  
**Date:** 2026-12-07  
**Related Requirement IDs:** `CON-004`, `MNT-001`, `MNT-003`, `OBJ-001`–`OBJ-005`

## Context
Dapoer Malika Banyuwangi is a single-business storefront with a public catalog, an admin panel for catalog/template management, and a WhatsApp Click to Chat handoff. The repository already contains a Laravel 13 monolith skeleton. The team needs an architectural style that maximizes maintainability, security, and operational simplicity for a single-business deployment.

## Decision
Adopt a **Laravel 13 Monolith** organized into clear internal domain/application boundaries (Public Storefront, Admin Application, WhatsApp Template Engine, Shared Infrastructure) without introducing microservices or distributed service boundaries.

## Alternatives Considered
1. **Microservices (e.g., separate Catalog API, Admin Service, Template Service):** Rejected. Introduces network latency, distributed failure modes, deployment overhead, and operational complexity with zero business justification at this scale.
2. **Headless Backend + Separate Frontend App:** Rejected. Adds dual-deployment overhead and weakens out-of-the-box SEO compared to Laravel SSR (see `ADR-002`).

## Consequences
- **Positive:** Single codebase, single deployment unit, atomic database transactions (`REL-002`), simple local testing, and low hosting cost.
- **Negative / Trade-offs:** Scaling is vertical/single-app-tier by default, though horizontal web scaling remains possible later if session/cache/storage are externalized.
- **Mitigation:** Enforce modular separation of concerns (`MNT-001`) via dedicated Action/Service classes for WhatsApp rendering and image processing.
