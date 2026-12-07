# ADR-002: Blade Server-Side Rendering (SSR) vs. Single Page Application (SPA)

**Status:** Proposed  
**Date:** 2026-12-07  
**Related Requirement IDs:** `FR-001`–`FR-003`, `NFR-001`, `NFR-006`–`NFR-012`, `SEC-004`, `OBJ-005`

## Context
The application must deliver strong organic SEO (unique metadata, canonical URLs, JSON-LD structured data, immediate crawlable HTML) and fast Core Web Vitals (`LCP <= 2.5s`, `INP <= 200ms`, `CLS <= 0.1` as recommended targets) on mobile 4G networks, using the existing Laravel 13 + Tailwind CSS 4 + Vite 8 stack.

## Decision
Use **Laravel Blade Server-Side Rendering (SSR)** for both the Public Storefront and Admin Panel, paired with Tailwind CSS 4. Use **Alpine.js** strictly for minimal, progressive client-side interactivity where needed (e.g., mobile menu toggle, quantity stepper, admin image preview, template live-preview trigger) without building a client-side SPA.

## Alternatives Considered
1. **Full SPA (React / Vue + REST/GraphQL API):** Rejected. Requires client-side hydration or separate SSR node server (Inertia SSR/Next/Nuxt), increasing JavaScript bundle size, INP/LCP risk on low-end mobile devices, and operational complexity (`OQ-008`).
2. **Livewire-heavy Admin/Storefront:** Deferred. Standard Blade + Form Requests + Alpine.js keeps HTTP request/response lifecycles explicit, cacheable, and easy to test with standard PHPUnit Feature tests.

## Consequences
- **Positive:** Immediate first-byte HTML for search engine crawlers (`NFR-006`–`NFR-012`), minimal JS payload, native Laravel CSRF/validation integration, and simpler caching.
- **Negative / Trade-offs:** Full-page reloads on form submissions unless enhanced with lightweight fetch/Alpine where beneficial (e.g., template preview).
