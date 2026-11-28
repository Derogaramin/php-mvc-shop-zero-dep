# F6 — Test Report (Bazarche)

> Test execution report. Test Writer (T-077) ran all test suites.
> Date: 2026-11-28.

## 1. Static tests

### 1.1 Smoke test (`tests/smoke-test.php`)

**Result: 22/22 PASS, exit 0**

| Check | Result |
| --- | --- |
| Database query | PASS |
| Table users (2 rows) | PASS |
| Table categories (5 rows) | PASS |
| Table products (20 rows) | PASS |
| Table addresses | PASS |
| Table orders | PASS |
| Table order_items | PASS |
| Table coupons (2 rows) | PASS |
| Table coupon_usages | PASS |
| Table payments | PASS |
| Table password_resets | PASS |
| Table migrations (8 rows) | PASS |
| Argon2id hash + verify | PASS |
| HomeController loaded | PASS |
| Product model (20 products) | PASS |
| CSRF token (64 hex chars) | PASS |
| View renders 404 | PASS |
| Logger writes file | PASS |
| PaymentGateway HMAC sign + verifyCallback | PASS |
| TaxService compute (1,000,000 - 100,000 = 927,900 total) | PASS |
| i18n fa dictionary (178 keys) | PASS |
| i18n en dictionary (178 keys) | PASS |

### 1.2 Security audit (`tests/security-audit.php`)

**Result: 10/10 PASS, exit 0**

| Check | Result |
| --- | --- |
| Zero-Composer (no composer.json/vendor) | PASS |
| .env gitignored (only .env.example tracked) | PASS |
| strict_types in all 91 PHP files (views exempt) | PASS |
| No forbidden functions (eval/exec/shell_exec/system/passthru/proc_open/popen) | PASS |
| No SQL string interpolation | PASS |
| View output escaping (no unescaped short-echo tags) | PASS |
| Argon2id for passwords (no md5/sha1) | PASS |
| Session cookie secure (HttpOnly + SameSite=Strict) | PASS |
| CSRF uses hash_hmac + hash_equals | PASS |
| Security headers middleware (CSP + HSTS + nosniff + DENY + Referrer) | PASS |

## 2. E2E tests (`tests/playwright/`)

**Result: 29/29 PASS in 32 seconds**

### 2.1 Storefront — public pages (10/10)
- ✓ home page renders brand, hero, featured products
- ✓ products list shows products with pagination
- ✓ product detail page renders title, price, add-to-cart form
- ✓ cart page renders empty state when no items
- ✓ search page returns results for known product
- ✓ category page shows products in category
- ✓ language switch to English changes UI labels (dir=rtl→ltr)
- ✓ 404 page renders for unknown product slug
- ✓ CSRF token is embedded in add-to-cart form (64 hex chars)
- ✓ security headers are set on every response (CSP+nosniff+DENY+Referrer)

### 2.2 Customer auth + cart + checkout flow (6/6)
- ✓ customer can login, add to cart, see cart updated
- ✓ can add product to cart and see it in cart page
- ✓ checkout flow redirects anonymous user to login
- ✓ checkout page shows address form + order summary for authed customer with cart
- ✓ register form rejects mismatched passwords
- ✓ logout destroys session and redirects to home

### 2.3 Admin panel (10/10)
- ✓ admin dashboard shows KPIs and recent orders section
- ✓ admin products list shows all 20 seeded products
- ✓ admin product create form renders all required fields
- ✓ admin can create a new product (redirects to /admin/products with flash)
- ✓ admin categories list shows all 5 seeded categories
- ✓ admin orders list shows orders (empty or with data)
- ✓ admin users list shows all 2 seeded users
- ✓ admin coupons list shows the 2 seeded coupons (WELCOME10, FREESHIP)
- ✓ non-admin user cannot access admin panel (403)
- ✓ anonymous user cannot access admin panel (redirect to /login)

### 2.4 Full purchase → payment flow (3/3)
- ✓ customer can place an order and complete mock payment
  - Login → add to cart → checkout → fill address → place order →
    redirect to mock gateway → click Pay → callback → success page
    with BZ-YYYYMMDD-NNNNN tracking number and MCK-XXXXXXXXXXXX gateway ref
- ✓ payment callback is idempotent on second hit
  - Second GET to callback URL returns same success page without
    creating a duplicate payment record
- ✓ payment callback with bad signature is rejected
  - GET /payment/callback?order_id=1&amount=100&sig=tamperedbad signature
    renders payment failure page

## 3. Visual inspection (Chromium screenshots)

**Result: 22/22 screenshots captured successfully**

Screenshots are saved in `tests/playwright/screenshots/`:

| # | Page | URL | Auth |
| --- | --- | --- | --- |
| 01 | Home (fa) | / | anonymous |
| 02 | Products list | /products | anonymous |
| 03 | Product detail | /product/wireless-headphones | anonymous |
| 04 | Cart (empty) | /cart | anonymous |
| 05 | Search results | /search?q=headphone | anonymous |
| 06 | Category | /category/electronics | anonymous |
| 07 | Login | /login | anonymous |
| 08 | Register | /register | anonymous |
| 09 | Forgot password | /forgot | anonymous |
| 10 | 404 page | /product/non-existent-xyz | anonymous |
| 11 | Home (en) | / (after /lang/en) | anonymous |
| 12 | Cart with item | /cart | customer |
| 13 | Account | /account | customer |
| 14 | Account orders | /account/orders | customer |
| 15 | Checkout | /checkout | customer |
| 16 | Admin dashboard | /admin | admin |
| 17 | Admin products | /admin/products | admin |
| 18 | Admin product new | /admin/products/new | admin |
| 19 | Admin categories | /admin/categories | admin |
| 20 | Admin orders | /admin/orders | admin |
| 21 | Admin users | /admin/users | admin |
| 22 | Admin coupons | /admin/coupons | admin |

All screenshots rendered with proper Persian text, RTL layout for fa
(default), LTR layout for en, Vazirmatn font from Google Fonts, emerald
accent color (#10b981) per design spec.

## 4. Bugs found and fixed during testing

1. `AdminProductController::create()` referenced `Auth::id()` but
   `Auth` class is in global namespace — added `use Auth;` import.
2. `CheckoutController::index()` called `discountForCoupon()` method
   that didn't exist — added private helper.
3. `CheckoutController::address()` used `compact('fullName', ...)`
   which creates camelCase keys but validator was called with
   snake_case field names — fixed by passing explicit snake_case
   array to Validator.
4. `SecurityHeadersMiddleware` called `header($csp, $reportOnly)`
   with raw CSP value (no `Content-Security-Policy:` prefix) —
   fixed to construct full header string.
5. `PaymentController::redirect()` clashed with
   `BaseController::redirect(string $path)` signature — renamed
   to `showMock()`.
6. Three unescaped `$stock` outputs in `products/show.php` —
   wrapped with `View::e((string) $stock)`.
7. Migration runner: compound `CREATE TABLE` statements in a single
   migration file did not run the second CREATE in SQLite — split
   migrations 0005/0006 into separate migrations 0009/0010 for
   `order_items` and `coupon_usages`.

## 5. Verdict

**APPROVED for F7 security sign-off.** All static tests, E2E tests,
and visual inspection pass. Bugs found during testing were fixed and
re-tested.
