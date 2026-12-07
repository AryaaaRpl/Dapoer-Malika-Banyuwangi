# ADR-006: WhatsApp Click to Chat (`wa.me`) vs. WhatsApp Business Cloud API

**Status:** Accepted (Mandated by `EXT-001`, `BR-001`)  
**Date:** 2026-12-07  
**Related Requirement IDs:** `FR-005`, `FR-006`, `FR-012`, `FR-018`, `EXT-001`, `BR-001`

## Context
Customers must initiate orders and inquiries through WhatsApp with prefilled context-aware messages, completing further communication and payment externally.

## Decision
Integrate via **WhatsApp Click to Chat deep links** (`https://wa.me/{e164_digits}?text={rawurlencoded_plain_text}`) generated server-side and opened/redirected from the browser. Do **not** integrate the WhatsApp Business Cloud API.

## Alternatives Considered
1. **WhatsApp Business Cloud API:** Rejected. Requires Meta Business verification, webhook infrastructure, per-conversation API costs, and message template approval workflows with Meta—exceeding project requirements and introducing unnecessary complexity.

## Consequences
- **Positive:** Zero API fees, zero external API downtime dependency on the server, instant handoff to the customer's native WhatsApp app or WhatsApp Web.
- **Negative / Trade-offs:** The website cannot verify whether the customer actually sent the message or completed payment (`HIGH-002` / `OQ-003`, `OQ-007`), and URL length is bounded by browser/WhatsApp client limits (`FR-012`).
