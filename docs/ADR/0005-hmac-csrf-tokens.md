# ADR-0005: HMAC-signed CSRF tokens (stateless verification)

- **Status**: Accepted
- **Date**: 2026-11-28
- **Deciders**: Council Security (T-001), Council Architect (T-000)

## Context

Skill hard-constraint #8 requires CSRF tokens "signed with HMAC". The
scaffold `Csrf` class implements:

```
token = HMAC-SHA256(session_id, APP_KEY)
verify: hash_equals(expected, submitted)
```

## Decision

Adopt the scaffold unchanged. Every `POST` form embeds `Csrf::field()`.
`CsrfMiddleware` runs before the controller on POST/PUT/DELETE and aborts
with 419 if verification fails.

## Rationale

- Stateless: no DB lookup, no cache lookup — signature alone proves the form
  came from a page that knew the session id AND the APP_KEY.
- Constant-time compare via `hash_equals` defeats timing attacks.
- APP_KEY from env, never hardcoded — rotation = new session ids invalidate
  all old tokens (acceptable for key rotation events).

## Consequences

- **Positive**: Token works across tab/window of same browser (same session).
- **Positive**: No DB schema for CSRF tokens.
- **Negative**: Token is fixed for the session lifetime — not rotated per
  request. Acceptable because session is rotated on login (skill constraint).
- **Negative**: If APP_KEY leaks, attacker can forge tokens for known session
  ids. Mitigation: APP_KEY in `.env` (gitignored), 32-byte random hex.

## Alternatives considered

1. **Per-request rotating token stored in session** — more secure against
   replay but adds session writes; rejected for simplicity.
2. **Double-submit cookie** — needs `Secure` + `SameSite=None` which weakens
   cookie security; rejected.
