# ADR-007: Safe Placeholder-Based Plain-Text Template Engine

**Status:** Accepted (Mandated by `FR-009`, `BR-006`, `CON-002`, `SEC-008`)  
**Date:** 2026-12-07  
**Related Requirement IDs:** `FR-007`–`FR-012`, `BR-002`, `BR-006`, `CON-002`, `SEC-008`, `MNT-001`

## Context
Administrators must be able to create and edit WhatsApp message templates using registered `{variable}` placeholders per context, preview them, and render them into URL-encoded WhatsApp messages. Allowing arbitrary code or Blade compilation on admin-editable strings introduces critical Server-Side Template Injection (SSTI) / Remote Code Execution risks.

## Decision
Implement a **custom, deterministic, plain-text placeholder engine** using:
1. A server-owned **Variable Registry** mapping each of the 4 contexts (`order`, `product_inquiry`, `availability_inquiry`, `general_contact`) to allowed placeholder keys.
2. A strict **Placeholder Validator** (regex tokenizer + allowlist check) rejecting unknown placeholders or expression syntax (`{{ }}`, `{!! !!}`, PHP tags) at save/preview time.
3. A **Plain-Text Renderer** using literal `strtr()`/`str_replace()` substitution (never `eval()` or Blade) with sanitized inputs (`FR-005`), server-computed financials (`BR-003`), optional-variable fallback (`FR-010`), newline normalization, and `rawurlencode()` (`FR-012`).

## Alternatives Considered
1. **Blade `Blade::render()` on DB strings:** Strictly Rejected (`CON-002`, `SEC-008`). Enables arbitrary PHP execution.
2. **Full templating libraries (Twig/Mustache):** Unnecessary dependency overhead for flat `{key}` variable substitution; a small, well-tested Laravel service class is simpler, safer, and 100% auditable.

## Consequences
- **Positive:** Eliminates SSTI/RCE, guarantees predictable plain-text output, and is trivially unit-testable (`MNT-003`).
- **Negative / Trade-offs:** Does not support conditional/looping syntax inside template bodies (e.g., if multi-item cart is later enabled via `OQ-009`, `{order_items}` is formatted as a pre-rendered multi-line string by the server).
