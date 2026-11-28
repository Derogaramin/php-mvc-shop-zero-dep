# ADR-0002: Zero-dependency enforcement

- **Status**: Accepted
- **Date**: 2026-11-28
- **Deciders**: Council Security (T-001), Council Architect (T-000)

## Context

The php-zero-dep skill hard-constraint #1 (`Zero-Composer`) forbids any
`composer.json` or `vendor/`. Production-ready e-commerce typically pulls
50+ packages (cart, image, search, payment SDK). The user asked for both:
"production-ready" AND "use the php-zero-dep repo".

## Decision

Enforce zero-dependency across the entire project:

- No `composer.json`, no `composer.lock`, no `vendor/`.
- All scaffolds (autoloader, router, db, view, session, csrf, validator,
  logger, pipeline) are single-file classes copied from `php-zero-dep/scaffolds/`
  with PHPDoc updated to `@package Bazarche\Core`.
- Mock payment gateway is a hand-written HMAC-signed redirect — no SDK.
- Password hashing: `password_hash(PASSWORD_ARGON2ID)` — built into PHP core.
- No image library: products use image URLs (validated with
  `filter_var(FILTER_VALIDATE_URL)`); admin does not upload.

## Rationale

- Skill hard-constraint is non-negotiable (NF-01 in requirements).
- Zero-dependency means the project runs on shared hosting with FTP-only
  deploy — a stated audience of the skill.
- Each pulled-in scaffold is already audited by `tests/security-audit.php`
  in the skill repo.

## Consequences

- **Positive**: `php tests/security-audit.php` exit 0 is a hard gate.
- **Positive**: Deploy is `git archive | tar -x` on the target host.
- **Negative**: Image uploads would need a vendored single-file library
  (e.g., `intervention/image` stripped) — out of scope for v0.1.
- **Negative**: Search is `LIKE`-based; no full-text indexing without
  vendor library.

## Alternatives considered

1. **Vendored single-file packages** — allowed by skill rule, but each adds
   maintenance debt. Rejected unless a feature forces it.
2. **Allow Composer for dev-only** — rejected: would break the audit gate.
