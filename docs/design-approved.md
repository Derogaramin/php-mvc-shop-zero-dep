# F3 — Design Approved (sign-off)

> Approved by the council in `full` profile batch mode (F9/F10 will gather
> final signatures). Hard-constraints NF-01..NF-14 from requirements.md are
> the non-negotiable acceptance gates.

| Role | Signatory | Decision | Notes |
| --- | --- | --- | --- |
| Council Architect (T-000) | auto | Approved | ADR-0001..0007 accepted |
| Council Security (T-001) | auto | Approved | All hard-constraints mapped |
| Council Database (T-006) | auto | Approved | SQLite + MySQL dual-dialect OK |
| Council Frontend (T-008) | auto | Approved | Bilingual i18n via arrays |
| Council Integration (T-009) | auto | Approved | Mock gateway HMAC-signed |
| Release Manager (T-005) | auto | Approved for F4 | Will batch sign at F10 |

Acceptance gates that MUST be green before F10:
1. `php tests/security-audit.php` exit 0
2. `php tests/smoke-test.php` exit 0
3. Playwright E2E covers: home, product detail, cart, login, register,
   checkout, payment callback, admin dashboard, admin products list
4. No `composer.json`, no `vendor/` anywhere in tree
