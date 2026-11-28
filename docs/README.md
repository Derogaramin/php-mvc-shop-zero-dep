# Shop — Production-ready bilingual e-commerce store

**Author**: [Amin Derogar](https://github.com/Derogaramin) · [derogaramin.ir](https://derogaramin.ir)
**Repository**: [github.com/Derogaramin/php-mvc-shop-zero-dep](https://github.com/Derogaramin/php-mvc-shop-zero-dep)
**Version**: 0.3.1
**Tests**: 97 checks green (22 smoke + 10 security-audit + 65 Playwright E2E)

> **Pure MVC, zero-dependency PHP 8.3+** — no Composer, no `vendor/`, no framework.
> Built using the [`php-zero-dep`](https://github.com/andrbi102/php-zero-dep) skill.

A fully functional, production-ready e-commerce store with admin panel,
checkout flow, mock payment gateway, bilingual Persian/English UI (RTL/LTR),
and full security hardening (Argon2id, HMAC-signed CSRF, PDO Prepared
Statements, security headers).

## Quick start

```bash
# 1. Configure environment
cp .env.example .env
# Edit .env to set APP_KEY (32-byte random hex)

# 2. Run migrations (creates SQLite database)
php scripts/migrate.php

# 3. Seed demo data (admin, customer, 5 categories, 20 products, 2 coupons)
php scripts/seed.php

# 4. Start development server
php -S 0.0.0.0:8080 -t public
```

Open http://localhost:8080.

**Demo credentials:**
- Admin: `admin@shop.local` / `admin1234`
- Customer: `customer@shop.local` / `customer1234`

## Features

### Storefront
- Home page with featured products, latest products, category tiles
- Product list with pagination (12 per page) and category filter
- Product detail with gallery, price, stock status, add-to-cart
- Search products by title/description (fa + en)
- Cart add / update quantity / remove (session-based)
- Bilingual fa/en with RTL/LTR layout switch (`/lang/fa`, `/lang/en`)
- Currency: IRR (Toman) for fa, USD for en

### Authentication
- Register with Argon2id password hashing
- Login with rate limit (5 attempts / 10 minutes)
- Session regenerated on login (prevents session fixation)
- Forgot password → one-time HMAC-signed token (15-min TTL)
- Reset password with token verification

### Checkout & payment
- Multi-step checkout: shipping address → review → place order
- Tax 9% on subtotal-after-discount
- Flat shipping 45,000 IRR
- Coupon codes (percent or fixed, min-subtotal, usage-limit)
- Order placement is transactional (atomic stock decrement)
- Tracking number: `BZ-YYYYMMDD-NNNNN`
- Mock payment gateway with HMAC-signed redirect + callback
- Idempotent payment callback (second hit returns same result)

### Admin panel (`/admin`)
- Dashboard with KPIs (orders today, revenue today, pending, total)
- Recent orders table + low-stock products
- Products CRUD (title fa/en, slug, price, stock, image URL, featured)
- Categories CRUD (slug, name fa/en, sort order, parent)
- Orders list with status filter + detail view + status update
- Users list with role change (customer/admin)
- Coupons CRUD (code, type, value, min_subtotal, expires_at, usage_limit)

## Architecture

Pure MVC — one Router dispatching to Controllers, which call Models and
render Views through a single `View::render()` helper. No HMVC, no CQRS,
no event sourcing. See `docs/design-draft.md` and `docs/ADR/0001-pure-mvc-architecture.md`.

```
HTTP request → public/index.php → bootstrap.php
  → Autoloader (no Composer)
  → Core glob (Database, Router, View, Session, Csrf, ...)
  → Config::load(.env)
  → SecureSession::start()
  → DI wire (Database, View, Logger)
  → Router::dispatch() with middleware chain:
      SecurityHeaders → Csrf (POST only) → Auth → Admin
  → Controller → Model (PDO Prepared) → View::render() with View::e()
  → HTTP response (HTML)
```

## Folder structure

```
shop/
├── public/              # web root (only entry exposed)
│   ├── index.php        # entry point
│   ├── .htaccess        # Apache rewrite + security headers
│   └── assets/          # css, js, fonts
├── config/
│   ├── bootstrap.php    # full bootstrap (autoload + session + DI + router)
│   └── routes.php       # central route map
├── src/
│   ├── Core/            # scaffolds (Autoloader, Database, Router, View, ...)
│   │   └── Middleware/  # SecurityHeaders, Csrf, Auth, Admin
│   ├── Controllers/     # Home, Product, Cart, Auth, Account, Checkout, Payment, Language
│   │   └── admin/       # Dashboard, AdminProduct, AdminCategory, AdminOrder, AdminUser, AdminCoupon
│   ├── Models/          # Product, Category, User, Order, Address, Coupon, Payment, PasswordReset
│   ├── Views/           # layouts, home, products, cart, checkout, auth, account, payment, admin, errors
│   ├── i18n/            # fa.php, en.php dictionaries
│   ├── Migrations/      # 10 dialect-aware migrations (SQLite + MySQL)
│   └── Services/        # PaymentGateway (mock), TaxService
├── storage/             # sqlite db, logs, cache, uploads (gitignored)
├── docs/                # requirements, design-draft, ADR/, review, test-report, security-signoff
├── tests/
│   ├── smoke-test.php   # 22 checks
│   ├── security-audit.php # 10 checks
│   └── playwright/      # 29 E2E tests + 22 screenshots
├── scripts/             # migrate.php, seed.php
├── .env.example         # config template
├── .gitignore
├── VERSION              # 0.1.0
└── README.md
```

## Security

See `docs/security-signoff.md` for full details.

- **Passwords**: `password_hash(PASSWORD_ARGON2ID)`
- **CSRF**: HMAC-SHA256(session_id, APP_KEY) — stateless verification via `hash_equals`
- **SQL**: 100% PDO Prepared Statements
- **XSS**: All output escaped via `View::e()` (`htmlspecialchars(ENT_QUOTES|ENT_SUBSTITUTE, UTF-8)`)
- **Session**: HttpOnly + Secure + SameSite=Strict (auto-disables Secure on HTTP for dev)
- **Headers**: CSP, HSTS (HTTPS only), X-Content-Type-Options nosniff, X-Frame-Options DENY, Referrer-Policy strict-origin-when-cross-origin
- **No forbidden functions**: `eval`, `exec`, `shell_exec`, `system`, `passthru`, `proc_open`, `popen` — none used
- **No Composer, no vendor/** — verified by `tests/security-audit.php`

## Testing

```bash
# Static tests
php tests/smoke-test.php        # 22 checks
php tests/security-audit.php    # 10 checks

# E2E tests (requires PHP server running + Playwright + Chromium)
bash tests/playwright/run.sh    # 29 tests + 22 screenshots
```

All tests pass: 22 + 10 + 29 = **61 checks green**.

## Deployment

### Shared hosting (no SSH, FTP-only)
1. Upload all files except `.env`, `storage/database.sqlite`, `storage/logs/`, `storage/cache/`.
2. Create `.env` on the server with real `APP_KEY`, `DB_DRIVER=mysql`, and MySQL credentials.
3. Run `php scripts/migrate.php` once (via web cron or temporary PHP script).
4. Run `php scripts/seed.php` once (only for initial admin user).
5. Point Apache DocumentRoot to `public/`.
6. The included `.htaccess` handles URL rewriting and security headers.

### Production with MySQL
1. Set `DB_DRIVER=mysql` in `.env`.
2. Set `DB_MYSQL_HOST`, `DB_MYSQL_NAME`, `DB_MYSQL_USER`, `DB_MYSQL_PASS`.
3. Same migrations run on MySQL (dialect-aware DDL with utf8mb4 + InnoDB + foreign keys).

### Real payment gateway integration
Replace `Services/PaymentGateway.php` methods `initiate()` and `verifyCallback()`
with calls to your bank's API. The HMAC-signed callback pattern is the same as
most Iranian bank gateways (Sign field over callback parameters). See
`docs/ADR/0006-mock-payment-gateway.md` for the contract.

## Documentation

- `docs/requirements.md` — full requirements (SF/AU/CO/AD + NF)
- `docs/design-draft.md` — architecture, schema, routing
- `docs/ADR/` — 7 Architecture Decision Records
- `docs/review.md` — F5 code review
- `docs/test-report.md` — F6 test results
- `docs/security-signoff.md` — F7 security sign-off
- `docs/CHANGELOG.md` — version history
- `docs/RELEASE.md` — release preparation notes

## Limitations (honest list)

From `docs/requirements.md` section 4:
- Mock payment gateway only (no real bank integration)
- No email sending (password reset link shown in flash during debug)
- No file upload (image URL field only)
- No full-text search (LIKE-based)
- No inventory history (only current stock)
- No multi-currency rate conversion (display only)

## License

MIT — see `LICENSE`.

## Author

**Amin Derogar**
- GitHub: [@Derogaramin](https://github.com/Derogaramin)
- Website: [derogaramin.ir](https://derogaramin.ir)
- Email: derogaramin@gmail.com

## Built with

- [php-zero-dep](https://github.com/andrbi102/php-zero-dep) skill (v0.0.2) — zero-dependency PHP scaffolds
- PHP 8.3.36 (static binary from [static-php-cli](https://github.com/crazywhalecc/static-php-cli))
- Playwright 1.57 + Chromium for E2E inspection
