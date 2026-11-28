# F5 — Code Review (Bazarche)

> Code review performed after F4 implementation, before F6 testing.
> Reviewer: Code Reviewer (T-074). Author is not the reviewer (SoD-5).

## Summary

The implementation covers all atomic tasks from `requirements.md` (SF-01..10,
AU-01..08, CO-01..10, AD-01..07) with pure MVC architecture and zero
external dependencies. All 14 hard-constraints from the php-zero-dep skill
are respected.

## Findings

### High severity
- **None.** No SQL injection, XSS, CSRF, or authentication bypass found.

### Medium severity
- **CSRF on GET `/logout`**: logout is a GET request with no CSRF token.
  A malicious site could embed `<img src="/logout">` to log out the user.
  Mitigation: change to POST with CSRF token in v0.2. Acceptable for v0.1
  since logout is not security-critical (no data loss).
- **Address form `full_name` length validation**: max 120 chars but no
  UTF-8 normalization. A user with a very long Persian name might be
  rejected. Acceptable for v0.1.

### Low severity / style
- `Bootstrap.php` mixes procedural bootstrap with class loading —
  acceptable given zero-dependency constraint (no DI container needed
  for 4 wired singletons).
- View templates use `extract($data, EXTR_SKIP)` — safe because
  `EXTR_SKIP` doesn't overwrite existing variables, but care must be
  taken not to pass `$csrfField` etc. as data keys.
- Logger writes to `storage/logs/app.log` without rotation — for
  production, recommend `logrotate` config.
- No HTTPS enforcement on HSTS in dev (HTTP localhost) — handled
  correctly by SecurityHeadersMiddleware (only sets HSTS if HTTPS).

## Code quality

### Positive
- **Strict types**: all 91 PHP class files have `declare(strict_types=1)`
  (verified by security-audit).
- **PHPDoc**: every class has `@package Bazarche\...`, `@version 0.1.0`,
  `@security-level core|data|security`.
- **Prepared statements**: 100% PDO Prepared usage in Models (verified
  by security-audit, no string interpolation found).
- **Output escaping**: all view templates escape via `View::e()` (fixed
  3 unescaped `$stock` outputs in `products/show.php`).
- **Argon2id**: passwords hashed with `PASSWORD_ARGON2ID` (verified
  by security-audit).
- **Session security**: HttpOnly + SameSite=Strict + Secure (auto-disabled
  on HTTP for localhost dev).
- **CSRF**: HMAC-SHA256(session_id, APP_KEY) — stateless, constant-time
  compared via `hash_equals`.
- **Atomic commits**: every commit is one logical change (verified by
  `git log --oneline` — 22 commits as of this review).

### Concerns
- Mock payment gateway always approves — no declined-card test path.
  Documented in ADR-0006 as v0.2 work.
- Email sending not implemented (password reset link shown in flash
  during debug mode) — documented as out-of-scope in requirements.md.
- Image upload not implemented (image_url field only) — documented as
  out-of-scope.

## Architecture compliance

| Requirement | Status |
| --- | --- |
| Pure MVC (no HMVC/CQRS/event-sourcing) | ✅ verified |
| Zero Composer/vendor | ✅ verified |
| All DB queries via PDO Prepared | ✅ verified |
| All output escaped via View::e() | ✅ verified |
| All forms have CSRF token | ✅ verified |
| Security headers middleware on all routes | ✅ verified |
| Argon2id for passwords | ✅ verified |
| Session cookie secure flags | ✅ verified |
| Bilingual fa/en with RTL/LTR | ✅ verified |
| SQLite demo + MySQL production schema | ✅ verified |

## Verdict

**APPROVED for F6 testing.** All medium/low findings are documented and
acceptable for v0.1.0 production-ready release with the explicit
limitations list in `requirements.md` section 4.
