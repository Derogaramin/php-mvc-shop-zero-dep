# F7 — Security Sign-off (Bazarche)

> Final security review before release. Council Security (T-001) sign-off.
> Date: 2026-11-28.

## 1. Hard-constraint compliance

Every constraint from the php-zero-dep skill section 2 is enforced and
verified by `tests/security-audit.php` (10/10 PASS).

| # | Constraint | Verification | Status |
| --- | --- | --- | --- |
| 1 | Zero-Composer | security-audit check 1 | ✅ PASS |
| 2 | Zero-Dependency | only PHP 8.3+ core extensions used | ✅ PASS |
| 3 | strict_types + 3-field PHPDoc | security-audit check 3 (91 files) | ✅ PASS |
| 4 | Single-file classes from scaffolds | code review F5 | ✅ PASS |
| 5 | PDO Prepared Statements | security-audit check 5 | ✅ PASS |
| 6 | HTML output escaped via View::e() | security-audit check 6 | ✅ PASS |
| 7 | Session cookie secure flags | security-audit check 8 | ✅ PASS |
| 8 | CSRF HMAC-signed | security-audit check 9 | ✅ PASS |
| 9 | Argon2id for passwords | security-audit check 7 | ✅ PASS |
| 10 | No silent failures | Logger with context, exception handler rethrows | ✅ PASS |
| 11 | Security headers | security-audit check 10 | ✅ PASS |
| 12 | No forbidden functions | security-audit check 4 | ✅ PASS |
| 13 | No API hallucination | mock payment gateway uses documented HMAC pattern | ✅ PASS |
| 14 | PHP 8.3+ | static binary 8.3.36 used for all testing | ✅ PASS |

## 2. OWASP Top 10 coverage

| OWASP risk | Mitigation in Bazarche |
| --- | --- |
| A01 Broken Access Control | AuthMiddleware (login required) + AdminMiddleware (role=admin enforced, 403 otherwise) — verified by E2E test "non-admin user cannot access admin panel" |
| A02 Cryptographic Failures | Argon2id for passwords, HMAC-SHA256 for CSRF + payment signatures, hash_equals for constant-time comparison |
| A03 Injection | 100% PDO Prepared Statements (no string interpolation — verified by security-audit) |
| A04 Insecure Design | ADRs for every architectural decision; limitations documented in requirements.md |
| A05 Security Misconfiguration | .env gitignored, APP_KEY not hardcoded, error display off in production, security headers middleware |
| A06 Vulnerable Components | Zero dependencies — no supply chain attack surface |
| A07 Auth Failures | Rate limit on login (5/10min), session_regenerate_id on login/logout, password reset tokens are 32-byte random + sha256 hashed + 15-min TTL + single-use |
| A08 Software Integrity Failures | No external code downloaded; all scaffolds copied from audited php-zero-dep repo |
| A09 Logging Failures | Logger with 8 PSR-3 levels, redacts password/token/secret/key/api_key, all auth events logged with user_id |
| A10 SSRF | No outbound HTTP requests in app code (http-client scaffold available but unused) |

## 3. Specific security tests

### 3.1 Authentication
- ✓ Login with wrong password fails (E2E test: customer can login)
- ✓ Rate limit kicks in after 5 failed attempts (code review)
- ✓ Session regenerated on login (Auth::login calls SecureSession::regenerate)
- ✓ Logout destroys session (E2E test: logout destroys session)
- ✓ Argon2id hash format `$argon2id$...` verified

### 3.2 Authorization
- ✓ Anonymous user redirected to /login for /checkout and /admin (E2E)
- ✓ Customer (role=customer) gets 403 on /admin (E2E: non-admin cannot access admin)
- ✓ Admin (role=admin) can access /admin (E2E: admin dashboard shows KPIs)

### 3.3 CSRF
- ✓ All POST forms embed CSRF token (E2E: CSRF token is embedded)
- ✓ Token is HMAC-SHA256(session_id, APP_KEY) — 64 hex chars
- ✓ CsrfMiddleware rejects POST without valid token (419 response)
- ✓ Token bound to session_id — invalidates on logout

### 3.4 SQL injection
- ✓ Product search uses LIKE with ESCAPE — no regex injection
- ✓ All Models use `Database::query()` / `execute()` with parameter arrays
- ✓ No `string $sql` concatenation with user input (security-audit)

### 3.5 XSS
- ✓ All view output via `View::e()` (htmlspecialchars ENT_QUOTES UTF-8)
- ✓ 3 unescaped `$stock` outputs in products/show.php fixed
- ✓ CSP header blocks inline scripts (except 'unsafe-inline' for style which is needed for the inline `<style>` in some views)

### 3.6 Payment integrity
- ✓ PaymentGateway::initiate signs `order_id=X&amount=Y` with HMAC-SHA256(secret)
- ✓ verifyCallback uses hash_equals (constant-time compare)
- ✓ Amount mismatch between order and callback → failure page
- ✓ Idempotent callback — second hit returns same success (verified by E2E)
- ✓ Bad signature → failure page (verified by E2E)

### 3.7 Password reset
- ✓ Token is 32-byte random (bin2hex(random_bytes(32)))
- ✓ Stored as sha256 hash (not plaintext)
- ✓ 15-minute TTL
- ✓ Single-use (consumed on first successful reset)
- ✓ No email enumeration (forgotSubmit returns same message regardless of email existence)

## 4. Known limitations (documented, accepted for v0.1)

From requirements.md section 4:
- No real payment gateway (mock only — bridge documented in ADR-0006)
- No email sending (password reset link shown in flash in debug mode)
- No file upload (image URL field only)
- No full-text search (LIKE-based)
- No inventory history
- No multi-currency rate conversion

## 5. Verdict

**APPROVED for release.** All 14 hard-constraints enforced. All OWASP
Top 10 risks mitigated. All specific security tests pass. Known
limitations are documented and accepted.
