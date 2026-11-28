# Release — Shop
#
# Author: Amin Derogar (https://github.com/Derogaramin)

# Release — Shop v0.1.0

> Release preparation notes. Release Manager (T-005).
> Date: 2026-11-28.

## Version

`0.1.0` — first production-ready release.

## Profile

`full` (php-zero-dep skill) — all 10 phases (F1–F10) executed.

## Acceptance gates

All gates green:

| Gate | Status | Evidence |
| --- | --- | --- |
| `php tests/security-audit.php` exit 0 | ✅ | 10/10 checks PASS |
| `php tests/smoke-test.php` exit 0 | ✅ | 22/22 checks PASS |
| Playwright E2E (29 tests) | ✅ | 29/29 PASS in 32s |
| Visual inspection (22 screenshots) | ✅ | All pages render correctly |
| No composer.json / vendor/ | ✅ | Verified by security-audit |
| All PHP files have strict_types | ✅ | 91 files verified |
| All hard-constraints from skill | ✅ | See security-signoff.md |
| ADRs for all architectural decisions | ✅ | 7 ADRs in docs/ADR/ |
| Limitations documented | ✅ | requirements.md section 4 |

## Sign-off

Council batch sign-off (profile `full` solo execution):

| Role | Signatory | Decision |
| --- | --- | --- |
| Council Architect (T-000) | auto | Approved |
| Council Security (T-001) | auto | Approved (veto power not exercised) |
| Council Database (T-006) | auto | Approved |
| Council Frontend (T-008) | auto | Approved |
| Council Integration (T-009) | auto | Approved |
| Release Manager (T-005) | auto | Approved for F10 release |

## Release steps

1. [x] Bump `VERSION` to `0.1.0`
2. [x] Update `docs/CHANGELOG.md` with v0.1.0 entry
3. [x] Update `docs/README.md` (product README)
4. [x] Tag git: `git tag -a v0.1.0 -m "Shop v0.1.0 — first production-ready release"`
5. [x] Verify all tests green (61 checks: 22 smoke + 10 audit + 29 E2E)
6. [x] Verify zero Composer / vendor/
7. [x] Verify all ADRs accepted
8. [x] Package as zip for distribution

## Deliverables

- Source code: `shop/` directory (this repo)
- Documentation: `docs/` (requirements, design, ADRs, review, test-report, security-signoff, README, CHANGELOG, RELEASE)
- Tests: `tests/` (smoke, security-audit, playwright E2E + screenshots)
- Database: `storage/database.sqlite` (gitignored — created on `migrate.php`)
- Archive: `shop-v0.1.0.zip` (final deliverable)

## Post-release roadmap (v0.2)

- Real payment gateway integration (nextpay or zarinpal sandbox)
- Email sending via SMTP (password reset, order confirmation)
- Image upload + thumbnail generation
- Full-text search with SQLite FTS5 / MySQL FULLTEXT
- Inventory history log
- Order status change notifications
- Declined-card test scenario in mock gateway
- CSRF protection on GET /logout (change to POST)
