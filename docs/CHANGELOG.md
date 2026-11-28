# Changelog — Shop
#
# Author: Amin Derogar (https://github.com/Derogaramin)
# Repository: https://github.com/Derogaramin/php-mvc-shop-zero-dep

# Changelog — Shop

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.3.0] — 2026-11-28

### Fixed — Checkout bug
- **Critical fix**: When customer fills the address form on /checkout and
  clicks 'Place Order & Pay' (ثبت سفارش و پرداخت), the page showed flash
  error 'لطفا آدرس ارسال را وارد کنید' even though the form was filled.
  Root cause: two separate forms (address form + place order form) —
  clicking Place Order only submitted the second form (CSRF only), so
  address fields were never sent. Fix: merged into single form with
  JavaScript submit handler; place() now reads address fields from POST
  and saves them before placing the order.

### Added — RBAC with 5 roles
- **super_admin** (مدیرکل): full access including user management
- **admin** (مدیر فروشگاه): products, categories, orders, coupons, pages, contact
- **accountant** (حسابدار): dashboard, orders, reports, audit
- **staff** (کارمند): dashboard, orders, contact
- **customer** (کاربر): storefront + account (default)

New RoleMiddleware(allowedRoles) for fine-grained per-route access control.
Admin sidebar filters menu items by role. Role badge in admin header.
super_admin implicitly has all permissions.

### Added — 7 new public pages
- /about — About Us
- /faq — FAQ
- /terms — Terms & Conditions
- /privacy — Privacy Policy
- /shipping-policy — Shipping Policy
- /returns-policy — Returns Policy
- /contact — Contact form (submissions stored in DB)
- /track — Order tracking by tracking number (public)

### Added — 2 new admin sections
- /admin/contact — Contact messages inbox with read/unread status
- /admin/pages — Static pages CRUD (list + create form)

### Added — Database
- 3 new migrations:
  - 0014: extends users.role (super_admin/admin/accountant/staff/customer)
  - 0015: contact_messages table
  - 0016: pages table (static content)

### Added — i18n
- 30+ new keys per dictionary (role labels, contact, track, static pages).
  Total ~254 keys per language.

### Added — Tests
- 18 new E2E tests (pages.spec.js + admin.spec.js role tests).
- Total E2E: 61 tests (was 43), all green in 53.6 seconds.
- Combined: 22 smoke + 10 security-audit + 61 E2E = **93 total checks green**.

### Added — Seed
- 5 users (one per role): super@shop.local, admin@shop.local,
  accountant@shop.local, staff@shop.local, customer@shop.local
- 6 static pages: about, faq, terms, privacy, shipping-policy, returns-policy

## [0.2.0] — 2026-11-28

### Changed — Project rename
- **Renamed entire project from "Bazarche" to "Shop"** across all namespaces,
  folder names, brand text, emails, env vars, and documentation.
- Namespace: `Bazarche\` → `Shop\` in all 91 PHP files
- Folder: `/home/z/my-project/bazarche` → `/home/z/my-project/shop`
- @package tags: `Bazarche\Core` → `Shop\Core` etc.
- Autoloader prefix: `Bazarche\\` → `Shop\\`
- env vars: `SESSION_NAME=shop_sess`, `DB_MYSQL_NAME=shop`, `DB_MYSQL_USER=shop`
- Demo emails: `admin@shop.local`, `customer@shop.local`
- Brand text (Persian): `بازارچه` → `فروشگاه`
- Brand text (English): `Bazarche` → `Shop`
- ZIP archive: `bazarche-v0.1.0.zip` → `shop-v0.2.0.zip`
- Playwright env vars: `BAZARCHE_URL` → `SHOP_URL`

### Added — 10 new production features
1. **Wishlist** (session-based) — customers can save products to wishlist;
   heart button on product detail page; dedicated /wishlist page with
   add-to-cart and remove actions.
2. **Recently Viewed Products** (session-based) — tracks last 10 viewed
   products per session; section renders on product detail page
   (recent-first, no duplicates).
3. **Product Reviews & Ratings** (DB-backed) — reviews table with
   rating 1-5 + comment; only customers who purchased the product AND
   haven't reviewed yet can submit; average rating display on product
   detail; UNIQUE(user_id, product_id) prevents duplicate reviews.
4. **Newsletter Subscription** (DB-backed) — newsletter_subscribers
   table with email UNIQUE constraint; subscribe form in footer of
   every storefront page; duplicate detection.
5. **Sitemap.xml** (dynamic XML) — `/sitemap.xml` route outputs all
   products + categories + static pages with lastmod/changefreq/priority;
   content-type `application/xml`.
6. **robots.txt** — `/robots.txt` route outputs crawl rules:
   `User-agent: *`, `Allow: /`, `Disallow: /admin /account /cart
   /checkout /payment /wishlist`, references sitemap URL.
7. **Admin Audit Log** (DB-backed) — audit_logs table records every
   admin action (actor_id, actor_name, action, resource, context JSON,
   IP, created_at); AdminAuditController renders /admin/audit with last
   100 entries; order.status and order.refund actions auto-logged.
8. **Sales Reports / Analytics** — AdminReportController renders
   /admin/reports with:
   - 30-day summary KPIs (revenue, orders count, avg order)
   - 7-day bar chart (pure HTML/CSS bars, no JS library, height
     proportional to revenue)
   - Top 5 products table (by qty sold + revenue)
9. **Maintenance Mode** — MaintenanceMiddleware short-circuits to 503
   page if `storage/maintenance.flag` exists; admin panel + assets
   still accessible during maintenance; toggle via CLI commands
   `maintenance-on` / `maintenance-off` or manual flag file creation.
10. **Order Invoice View** — printable HTML invoice at
    `/admin/orders/{id}/invoice` with brand header, bill-to/ship-to,
    items table, totals, print button. Self-contained HTML (no shared
    layout) with @media print CSS for clean printing.
11. **CLI Tools** — `scripts/cli.php` with 9 subcommands:
    - `create-admin <name> <email> <password>` — Argon2id admin user
    - `create-customer <name> <email> <password>` — Argon2id customer
    - `list-orders [--status=X]` — paginated orders table
    - `list-products` — all products with stock + category
    - `list-users` — all users with role + created date
    - `stats` — 9 store metrics (users, products, orders, revenue, etc.)
    - `maintenance-on` / `maintenance-off` — toggle maintenance mode
    - `help` — usage

### Added — Database
- 3 new migrations:
  - 0011 reviews (product_id, user_id, rating, comment, is_approved,
    UNIQUE(user_id, product_id))
  - 0012 newsletter_subscribers (email UNIQUE, confirm_token,
    is_confirmed)
  - 0013 audit_logs (actor_id, actor_name, action, resource, context
    JSON, ip, created_at; indexes on actor/action/created)

### Added — i18n
- 46 new translation keys per dictionary (fa + en), bringing total
  from 178 to 224 keys per language. Covers: wishlist, recently viewed,
  reviews, newsletter, invoice, audit, sales report, maintenance mode.

### Added — Tests
- 14 new Playwright E2E tests in `tests/playwright/e2e/features.spec.js`
  covering all 10 new features (sitemap XML, robots.txt, newsletter
  form, product reviews section, wishlist heart button, wishlist page,
  recently viewed section, admin sidebar, sales report KPIs+chart,
  audit log table, invoice+refund buttons, audit log creation on
  status change).
- Total E2E: 43 tests (was 29), all green in 42.7 seconds.
- Combined with smoke (22) + security-audit (10) = **75 total checks
  green**.

### Added — Screenshots
- 30 Chromium screenshots captured (was 22) covering all key pages
  including new ones: wishlist, product detail with reviews,
  admin reports, admin audit, admin order detail, admin order invoice,
  sitemap.xml preview, robots.txt.

### Security
- All new admin actions (order.status, order.refund) recorded to
  audit_logs with actor identity + IP + JSON context.
- MaintenanceMiddleware returns HTTP 503 with Retry-After header
  (proper service-unavailable semantics).
- Newsletter subscribe validates email with FILTER_VALIDATE_EMAIL
  before DB insert; duplicate emails rejected.
- Review submission requires purchase verification (JOIN order_items +
  orders WHERE status IN paid/shipped/delivered).
- Sitemap.xml escapes all URLs with htmlspecialchars to prevent XML
  injection via product slugs.

### Documentation
- Updated CHANGELOG.md with v0.2.0 entry (this section).
- All existing docs (requirements, design-draft, ADRs, review,
  test-report, security-signoff, README) reflect "Shop" brand
  throughout after the v0.2.0 rename commit.

## [0.1.0] — 2026-11-28

### Added — Architecture
- Pure MVC architecture with zero external dependencies (no Composer, no vendor/)
- Hand-written autoloader (PSR-4-like, no Composer)
- Hand-written Router with segment-by-segment matching (no regex), middleware pipeline
- Hand-written DI container for 4 wired singletons
- 7 Architecture Decision Records (ADR-0001..0007)
- Profile `full` (all 10 phases F1–F10 of php-zero-dep skill)

### Added — Storefront
- Home page with featured products, latest products, category tiles
- Product list with pagination (12 per page) and category filter
- Product detail page with gallery, price, stock badge, add-to-cart
- Search products by title/description (fa + en, LIKE with ESCAPE)
- Category browsing `/category/{slug}`
- Cart add / update quantity / remove (session-based with DB-priced subtotal)
- Bilingual fa/en with RTL/LTR layout switch persisted in session
- Currency display: IRR (Toman) for fa, USD for en (1 USD = 60,000 IRR display rate)

### Added — Authentication
- Register with Argon2id password hashing
- Login with rate limit (5 attempts per 10 minutes, session counter)
- Session regenerated on login (prevents session fixation)
- Logout destroys session
- Forgot password → one-time HMAC-signed token (32-byte random, sha256 hashed, 15-min TTL, single-use)
- Reset password with token verification via hash_equals
- No email enumeration in forgot-password endpoint

### Added — Checkout & payment
- Multi-step checkout: shipping address → review → place order
- Address form (full_name, phone, line1, city, postal_code) with validation
- Tax 9% on subtotal-after-discount (configurable via STORE_TAX_RATE)
- Flat shipping 45,000 IRR (configurable via STORE_SHIPPING_FLAT)
- Coupon codes (percent or fixed, min_subtotal, usage_limit, expires_at)
- Order placement is transactional (atomic stock decrement, coupon usage log)
- Tracking number format: BZ-YYYYMMDD-NNNNN
- Mock payment gateway with HMAC-SHA256 signed redirect + callback
- Idempotent payment callback (second hit returns same success result)
- Payment signature tamper detection (verified by E2E test)

### Added — Admin panel
- Dashboard with 6 KPI cards (orders today, revenue today, pending orders, total revenue, products, users)
- Recent 5 orders table + low-stock products table
- Products CRUD (title fa/en, slug, price_irr, stock, image_url, description fa/en, featured)
- Categories CRUD (slug, name fa/en, sort_order, parent_id)
- Orders list with status filter (all/pending/paid/shipped/delivered/cancelled)
- Order detail view with items + totals + status update form
- Users list with inline role change (customer/admin)
- Coupons CRUD (code, type percent/fixed, value, min_subtotal, expires_at, usage_limit)

### Added — Security
- Argon2id for all password hashing (PASSWORD_ARGON2ID)
- CSRF tokens: HMAC-SHA256(session_id, APP_KEY), verified via hash_equals
- 100% PDO Prepared Statements (no string concatenation in SQL)
- All view output escaped via View::e() (htmlspecialchars ENT_QUOTES|ENT_SUBSTITUTE UTF-8)
- Session cookies: HttpOnly + Secure (auto-disabled on HTTP for dev) + SameSite=Strict
- Security headers middleware: CSP, HSTS (HTTPS only), X-Content-Type-Options nosniff, X-Frame-Options DENY, Referrer-Policy strict-origin-when-cross-origin
- No forbidden functions (eval, exec, shell_exec, system, passthru, proc_open, popen) — verified by security-audit
- Logger redacts password/token/secret/key/api_key in context
- AuthMiddleware redirects unauthenticated users to /login?next=...
- AdminMiddleware returns 403 for non-admin users

### Added — Database
- 10 dialect-aware migrations (SQLite + MySQL DDL, same code path)
  - users, categories, products, addresses, orders, order_items, coupons,
    coupon_usages, payments, password_resets, migrations (meta table)
- Migration runner tracks applied versions in `migrations` table
- Seed script creates admin + customer (Argon2id), 5 categories, 20 products, 2 coupons

### Added — Testing
- Smoke test (22 checks): DB, schema, Argon2id, autoloader, models, CSRF, view, logger, payment HMAC, tax compute, i18n
- Security audit (10 checks): zero-composer, .env gitignored, strict_types, forbidden functions, SQL interpolation, view escaping, Argon2id, session cookie, CSRF HMAC, security headers
- Playwright E2E tests (29 tests across 4 spec files):
  - storefront.spec.js (10): home, products, product detail, cart, search, category, language switch, 404, CSRF token, security headers
  - auth.spec.js (6): login, add to cart, anonymous checkout redirect, checkout form, register validation, logout
  - admin.spec.js (10): dashboard, products list, product form, create product, categories, orders, users, coupons, non-admin 403, anonymous redirect
  - checkout.spec.js (3): full purchase flow, idempotent callback, bad signature rejection
- 22 Chromium screenshots covering all key pages (fa + en, customer + admin)

### Added — Documentation
- requirements.md (atomic SF/AU/CO/AD tasks + NF-01..14)
- design-draft.md (architecture, schema, security model, routing table)
- design-approved.md (council sign-off)
- 7 ADRs (Pure MVC, Zero-dep, SQLite+MySQL, Argon2id, HMAC CSRF, Mock gateway, Bilingual i18n)
- review.md (F5 code review)
- test-report.md (F6 test results)
- security-signoff.md (F7 OWASP Top 10 mapping)
- README.md (product README)
- RELEASE.md (release preparation)
- CHANGELOG.md (this file)

### Fixed
- AdminProductController::create() — added `use Auth;` import (class is in global namespace)
- CheckoutController::index() — added missing `discountForCoupon()` private method
- CheckoutController::address() — fixed validator field name mismatch (compact() created camelCase keys but validator was called with snake_case)
- SecurityHeadersMiddleware — fixed CSP header construction (was missing `Content-Security-Policy:` prefix)
- PaymentController::redirect() — renamed to `showMock()` to avoid signature clash with BaseController::redirect(string $path)
- products/show.php — wrapped 3 unescaped `$stock` outputs with `View::e((string) $stock)`
- Migrations 0005/0006 — split compound CREATE statements into separate migrations 0009/0010 (SQLite only runs first CREATE per execute() call)

### Security
- All 14 php-zero-dep skill hard-constraints enforced (see security-signoff.md)
- All 10 OWASP Top 10 risks mitigated
- 7 specific security test categories pass (authentication, authorization, CSRF, SQL injection, XSS, payment integrity, password reset)

### Limitations (explicitly documented)
- Mock payment gateway only (no real bank integration)
- No email sending (password reset link shown in flash during debug mode)
- No file upload (image URL field only)
- No full-text search (LIKE-based)
- No inventory history (only current stock)
- No multi-currency rate conversion (display only, 1 USD = 60,000 IRR hardcoded)

### Atomic commits
22 atomic commits from project scaffold to release tag. Each commit is one logical change
with descriptive message following Conventional Commits style.
