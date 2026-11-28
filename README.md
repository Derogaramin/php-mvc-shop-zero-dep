# Bazarche — Production-ready bilingual e-commerce store

> **Pure MVC, zero-dependency PHP 8.3+** — no Composer, no `vendor/`, no framework.
> Built using the [`php-zero-dep`](https://github.com/andrbi102/php-zero-dep) skill.

A fully functional, production-ready e-commerce store with admin panel,
checkout flow, mock payment gateway, bilingual Persian/English UI (RTL/LTR),
and full security hardening (Argon2id, HMAC-signed CSRF, PDO Prepared
Statements, security headers).

**Profile**: `full` (php-zero-dep skill — all 10 phases F1–F10)
**Version**: 0.1.0
**Tests**: 61 checks green (22 smoke + 10 security-audit + 29 Playwright E2E)

## Quick start

```bash
# Configure
cp .env.example .env

# Run migrations (creates SQLite DB)
php scripts/migrate.php

# Seed demo data (admin, customer, 5 categories, 20 products, 2 coupons)
php scripts/seed.php

# Start dev server
php -S 0.0.0.0:8080 -t public
```

Open http://localhost:8080 — admin panel at `/admin`.

**Demo credentials:**
- Admin: `admin@bazarche.local` / `admin1234`
- Customer: `customer@bazarche.local` / `customer1234`

## Full documentation

See `docs/README.md` for the complete product documentation including:
- Features (storefront, auth, checkout, admin panel)
- Architecture diagram and folder structure
- Security summary
- Testing instructions
- Deployment guide (shared hosting, MySQL, real payment gateway bridge)
- Honest limitations list

Additional docs:
- `docs/requirements.md` — atomic SF/AU/CO/AD tasks + NF-01..14
- `docs/design-draft.md` — architecture + 10-table schema + routing
- `docs/ADR/` — 7 Architecture Decision Records
- `docs/review.md` — F5 code review
- `docs/test-report.md` — F6 test results
- `docs/security-signoff.md` — F7 OWASP Top 10 mapping
- `docs/CHANGELOG.md` — version history
- `docs/RELEASE.md` — release preparation

## Built with

- [php-zero-dep](https://github.com/andrbi102/php-zero-dep) skill v0.0.2
- PHP 8.3.36
- Playwright 1.57 + Chromium for E2E inspection
- Zero Composer dependencies

## License

MIT.
