# F1 — Requirements (Bazarche e-commerce store)

> Source of truth for scope. Every feature here maps to atomic tasks in F4.
> Profile: `full` (php-zero-dep skill). PHP 8.3+, pure MVC, zero-dependency.

## 1. Stakeholders

| Role | Who |
| --- | --- |
| Customer | End-user browsing storefront, adding to cart, checking out |
| Admin | Store operator managing catalog, orders, users, coupons |
| System | Background: payment callback verifier, tax/shipping calculator |

## 2. Functional requirements (atomic)

### 2.1 Storefront (customer-facing)

| ID | Requirement |
| --- | --- |
| SF-01 | Home page with featured products, latest products, category tiles |
| SF-02 | Product list with pagination (12 per page) and category filter |
| SF-03 | Product detail page (gallery, price, stock, description, add-to-cart) |
| SF-04 | Search products by title/description (case-insensitive) |
| SF-05 | Category browsing: /category/{slug} |
| SF-06 | Cart add / update quantity / remove (stored in session) |
| SF-07 | Cart summary: subtotal, discount, tax, shipping, total |
| SF-08 | Language switch fa ↔ en persisted in session (default fa, RTL) |
| SF-09 | Currency displayed in IRR (Toman) for fa, USD for en |
| SF-10 | 404 + 405 + 500 error pages with friendly UI |

### 2.2 Authentication & account

| ID | Requirement |
| --- | --- |
| AU-01 | Register with name, email, password (Argon2id) |
| AU-02 | Login with email + password; `session_regenerate_id(true)` after |
| AU-03 | Logout destroys session |
| AU-04 | Password length 8–72; email format validated |
| AU-05 | Account page: order history with status badges |
| AU-06 | Account page: edit profile (name, phone) |
| AU-07 | Password reset request generates one-time token (HMAC-signed, 15 min TTL) |
| AU-08 | Password reset execute verifies token via `hash_equals` |

### 2.3 Checkout & payment

| ID | Requirement |
| --- | --- |
| CO-01 | Checkout requires authenticated user (redirect to login + back) |
| CO-02 | Checkout step 1: shipping address (saved to `addresses`) |
| CO-03 | Checkout step 2: review order + apply coupon |
| CO-04 | Checkout step 3: redirect to mock payment gateway |
| CO-05 | Payment callback verifies HMAC signature + order id |
| CO-06 | On success: order status `paid`, stock decremented, cart cleared — all in one DB transaction |
| CO-07 | Order tracking number generated: `BZ-YYYYMMDD-NNNNN` |
| CO-08 | Tax 9% on subtotal-after-discount; flat shipping 45,000 IRR |
| CO-09 | Coupon: percent or fixed; min-subtotal guard; single-use per order |
| CO-10 | Idempotent payment callback: second hit returns same result |

### 2.4 Admin panel

| ID | Requirement |
| --- | --- |
| AD-01 | Admin requires `role = admin` (403 otherwise) |
| AD-02 | Dashboard: KPIs (orders today, revenue today, products, users) |
| AD-03 | Products CRUD: title, slug, price, stock, category, description, image URL |
| AD-04 | Categories CRUD: name, slug, parent (1-level nesting) |
| AD-05 | Orders: list + detail view + status update (pending/paid/shipped/delivered/cancelled) |
| AD-06 | Users: list, edit role, deactivate |
| AD-07 | Coupons CRUD: code, type (percent/fixed), value, min_subtotal, expires_at, usage_limit |

## 3. Non-functional requirements

| ID | Requirement | Verification |
| --- | --- | --- |
| NF-01 | Zero Composer, zero `vendor/` | `php tests/security-audit.php` exit 0 |
| NF-02 | Every PHP file has `declare(strict_types=1);` + 3-field PHPDoc | `php tests/security-audit.php` |
| NF-03 | Every DB query is PDO Prepared | code review F5 |
| NF-04 | Every HTML output escaped via `View::e()` | code review F5 |
| NF-05 | Every form has HMAC-signed CSRF token | `php tests/security-audit.php` |
| NF-06 | Passwords hashed with `PASSWORD_ARGON2ID` | code review F5 |
| NF-07 | Session cookie: HttpOnly + Secure + SameSite=Strict | scaffold |
| NF-08 | Security headers: CSP, HSTS, X-Content-Type-Options, X-Frame-Options, Referrer-Policy | middleware |
| NF-09 | No forbidden functions (`eval`, `exec`, `shell_exec`, `system`, `passthru`, `proc_open`, `popen`) | `php tests/security-audit.php` |
| NF-10 | SQLite demo + MySQL production schema (same migrations, dialect-aware) | `php scripts/migrate.php` |
| NF-11 | Bilingual fa/en with RTL/LTR switching | UI test |
| NF-12 | No silent failures — all errors logged with context | `Logger` |
| NF-13 | Atomic git commits — one logical change per commit | git log |
| NF-14 | Playwright + Chromium E2E inspection of all key pages | test-report.md |

## 4. Out of scope (explicit limitations)

- Real payment gateway integration (only mock; documented bridge in `Services/PaymentGateway.php`)
- Email sending (password reset token is shown in flash message in dev mode)
- File upload (image URL field only — `filter_var(FILTER_VALIDATE_URL)`)
- Search indexing (simple `LIKE` query; no full-text)
- Inventory history (only current stock decrement)
- Multi-currency rate conversion (display only; prices stored in IRR)

## 5. Database tables (high-level — full schema in migrations)

`users`, `categories`, `products`, `addresses`, `orders`, `order_items`,
`coupons`, `coupon_usages`, `payments`, `password_resets`.

## 6. Acceptance criteria

This requirements file is "done" when:
- [x] Every atomic task has a stable ID
- [x] Non-functional requirements have a verification method
- [x] Out-of-scope is explicit (skill rule: honest limitations)
- [x] Database tables enumerated
