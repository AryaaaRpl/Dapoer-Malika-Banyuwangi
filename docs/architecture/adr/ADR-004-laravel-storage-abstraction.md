# ADR-004: Laravel Storage Abstraction for Product Image Management

**Status:** Proposed (Pending `OQ-002`, `OQ-008`, `OQ-013`, `OQ-014`)  
**Date:** 2026-12-07  
**Related Requirement IDs:** `FR-015`, `NFR-002`, `SEC-005`, `REL-003`, `OQ-002`, `OQ-008`, `OQ-013`, `OQ-014`

## Context
Administrators must upload, preview, replace, and delete product images (`FR-015`). Images must be validated server-side (`SEC-005`), served efficiently (`NFR-002`), and backed up (`REL-003`). Production hosting (`OQ-008`) may be a VPS, shared hosting, or PaaS.

## Decision
Use **Laravel's Filesystem Storage abstraction (`Illuminate\Support\Facades\Storage`)** configured via a dedicated disk (defaulting to `public` local disk for single-server deployments, swappable to S3-compatible object storage via `.env` without code changes). Store files with randomized non-guessable filenames in a non-executable path, and perform image optimization (e.g., WebP conversion/resizing) through an isolated Image Processing Service.

## Alternatives Considered
1. **Direct `public/` filesystem manipulation (`move_uploaded_file`):** Rejected. Couples code to local disk paths, complicates testing (`Storage::fake()`), and hinders future migration to object storage/CDN.
2. **Storing images as BLOBs in the database:** Rejected. Bloats database size/backups and degrades web serving performance (`NFR-001`, `NFR-002`).

## Consequences
- **Positive:** Clean testability with `Storage::fake('public')`, zero vendor lock-in for storage backend, and centralized cleanup/lifecycle management (`OQ-014`).
- **Negative / Trade-offs:** Requires `php artisan storage:link` (or equivalent web-server alias) on local/VPS deployments and inclusion of `storage/app/public` in backup plans (`REL-003`).
