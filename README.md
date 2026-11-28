# Shop — Production-ready bilingual e-commerce store

> **Pure MVC, zero-dependency PHP 8.3+** — no Composer, no `vendor/`, no framework.
> Built using the [`php-zero-dep`](https://github.com/andrbi102/php-zero-dep) skill.

A fully functional, production-ready e-commerce store with admin panel,
checkout flow, mock payment gateway, bilingual Persian/English UI (RTL/LTR),
RBAC with 5 roles (super_admin/admin/accountant/staff/customer), and full
security hardening (Argon2id, HMAC-signed CSRF, PDO Prepared Statements,
security headers).

**Author**: [Amin Derogar](https://github.com/Derogaramin) · [derogaramin.ir](https://derogaramin.ir)
**Repository**: [github.com/Derogaramin/php-mvc-shop-zero-dep](https://github.com/Derogaramin/php-mvc-shop-zero-dep)
**Version**: 0.3.1
**Tests**: 97 checks green (22 smoke + 10 security-audit + 65 Playwright E2E)

## Quick start

```bash
# Configure
cp .env.example .env

# Run migrations (creates SQLite DB)
php scripts/migrate.php

# Seed demo data (5 users with different roles, 5 categories, 20 products, 2 coupons, 6 static pages)
php scripts/seed.php

# Start dev server
php -S 0.0.0.0:8080 -t public
```

Open http://localhost:8080 — admin panel at `/admin`.

**Demo credentials (5 roles):**

| Role | Email | Password |
| --- | --- | --- |
| Super Admin | `super@shop.local` | `super1234` |
| Admin | `admin@shop.local` | `admin1234` |
| Accountant | `accountant@shop.local` | `acc1234` |
| Staff | `staff@shop.local` | `staff1234` |
| Customer | `customer@shop.local` | `customer1234` |

## Features

### Storefront
- Home page with featured products, latest products, category tiles
- Product list with pagination (12 per page) and category filter
- Product detail with gallery, price, stock status, reviews, wishlist
- Search products by title/description (fa + en)
- Cart add / update quantity / remove (session-based)
- Bilingual fa/en with RTL/LTR layout switch (`/lang/fa`, `/lang/en`)
- Wishlist (save products for later)
- Recently viewed products
- Product reviews & ratings (purchase-verified)
- Newsletter subscription
- Order tracking by tracking number (`/track`)
- Contact form (`/contact`)
- Static pages: About, FAQ, Terms, Privacy, Shipping Policy, Returns Policy

### Authentication & Authorization (RBAC)
- 5 roles: super_admin, admin, accountant, staff, customer
- Role-based access control with RoleMiddleware
- Admin sidebar filters menu items by role
- Staff roles blocked from shopping (security: no self-purchases)
- Argon2id password hashing
- Login rate limit (5 attempts / 10 minutes)
- Session regenerated on login
- Password reset with one-time HMAC-signed token

### Checkout & Payment
- Multi-step checkout: shipping address → review → place order
- Single-form design (address + place order in one step)
- Tax 9% + flat shipping 45,000 IRR
- Coupon codes (percent or fixed, min-subtotal, usage-limit)
- Transactional order placement (atomic stock decrement)
- Tracking number: BZ-YYYYMMDD-NNNNN
- Mock payment gateway with HMAC-signed callback (idempotent)
- Printable order invoice

### Admin Panel
- Dashboard with KPIs + recent orders + low-stock products
- Products CRUD (title fa/en, slug, price, stock, image, featured)
- Categories CRUD
- Orders list + detail + status update + invoice + refund
- Users management (super_admin only)
- Coupons CRUD
- Sales reports with 7-day bar chart + top products
- Admin audit log (all admin actions recorded)
- Contact messages inbox
- Static pages CRUD
- Maintenance mode toggle (CLI)

### Security
- Argon2id for passwords
- HMAC-SHA256 CSRF tokens (stateless verification)
- 100% PDO Prepared Statements
- All output escaped via `View::e()`
- Session: HttpOnly + Secure + SameSite=Strict
- Security headers: CSP, HSTS, X-Content-Type-Options, X-Frame-Options, Referrer-Policy
- No forbidden functions (eval, exec, shell_exec, etc.)
- Zero Composer dependencies
- Sitemap.xml + robots.txt for SEO

### CLI Tools
```bash
php scripts/cli.php stats              # Store statistics
php scripts/cli.php create-admin <name> <email> <password>
php scripts/cli.php list-orders [--status=paid]
php scripts/cli.php maintenance-on     # Enable maintenance mode
php scripts/cli.php help               # Show all commands
```

## Architecture

Pure MVC — one Router dispatching to Controllers, which call Models and
render Views through a single `View::render()` helper. No HMVC, no CQRS,
no event sourcing.

```
HTTP request → public/index.php → bootstrap.php
  → Autoloader (no Composer)
  → Core glob (Database, Router, View, Session, Csrf, ...)
  → Config::load(.env)
  → SecureSession::start()
  → DI wire (Database, View, Logger)
  → Router::dispatch() with middleware chain:
      Maintenance → SecurityHeaders → Csrf → Auth → Role → Admin
  → Controller → Model (PDO Prepared) → View::render() with View::e()
  → HTTP response (HTML)
```

## Testing

```bash
# Static tests
php tests/smoke-test.php        # 22 checks
php tests/security-audit.php    # 10 checks

# E2E tests (requires PHP server running + Playwright + Chromium)
bash tests/playwright/run.sh    # 65 tests + 30 screenshots
```

All tests pass: 22 + 10 + 65 = **97 checks green**.

## Documentation

- `docs/requirements.md` — full requirements
- `docs/design-draft.md` — architecture + schema + routing
- `docs/ADR/` — 7 Architecture Decision Records
- `docs/review.md` — code review
- `docs/test-report.md` — test results
- `docs/security-signoff.md` — OWASP Top 10 mapping
- `docs/CHANGELOG.md` — version history (v0.1.0 → v0.3.1)
- `docs/RELEASE.md` — release preparation

## Deployment

### Shared hosting (no SSH, FTP-only)
1. Upload all files except `.env`, `storage/database.sqlite`, `storage/logs/`.
2. Create `.env` on the server with real `APP_KEY`, `DB_DRIVER=mysql`.
3. Run `php scripts/migrate.php` once.
4. Point Apache DocumentRoot to `public/`.

### Production with MySQL
Set `DB_DRIVER=mysql` in `.env` and configure MySQL credentials.
Same migrations run on MySQL (dialect-aware DDL with utf8mb4 + InnoDB).

## Built with

- [php-zero-dep](https://github.com/andrbi102/php-zero-dep) skill v0.0.2
- PHP 8.3.36
- Playwright 1.57 + Chromium for E2E inspection
- Zero Composer dependencies

## Author

**Amin Derogar**
- GitHub: [@Derogaramin](https://github.com/Derogaramin)
- Website: [derogaramin.ir](https://derogaramin.ir)
- Email: derogaramin@gmail.com

## License

MIT — see `LICENSE`.
