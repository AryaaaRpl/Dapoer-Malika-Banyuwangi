# ADR-003: MySQL for Production vs. SQLite for Isolated Automated Testing

**Status:** Proposed (Pending `OQ-008` Hosting Confirmation)  
**Date:** 2026-12-07  
**Related Requirement IDs:** `REL-002`, `MNT-003`, `FR-007`, `OQ-008`, `ASM-004`

## Context
The application requires transactional integrity (`REL-002`), concurrent-safe enforcement of the "exactly one active template per context" rule (`FR-007`), and reliable production operation. The repository's `.env.example` defaults to SQLite, while production hosting (`OQ-008`) is not yet confirmed.

## Decision
Target **MySQL 8.0+ (or MariaDB 10.11+)** as the primary production database candidate, while using **SQLite** (in-memory or isolated file) for fast, isolated PHPUnit automated tests where appropriate—supplemented by MySQL-compatible query design and avoiding SQLite-only or MySQL-only dialect lock-in where possible.

## Alternatives Considered
1. **SQLite in Production:** Viable only for very low-write single-server VPS deployments, but lacks row-level locking semantics (`SELECT ... FOR UPDATE`), has write-concurrency limits, and is less standard on Indonesian shared hosting (`OQ-008`).
2. **PostgreSQL:** Strong engine, but MySQL/MariaDB is more widely supported across Indonesian shared hosting and cPanel environments (`OQ-008`) and already has `pdo_mysql` verified in the Phase 01 environment.

## Consequences
- **Positive:** Broad hosting compatibility, mature transactional locking for atomic template replacement (`FR-007`), and fast local test execution via SQLite.
- **Negative / Trade-offs:** Minor SQL behavioral differences (e.g., strict mode, `FOR UPDATE` locking, partial unique indexes) require running integration checks against MySQL before production release.
