# F2 — Design Draft (Bazarche)

> Architecture document for the production e-commerce store.
> Profile `full`. Every architectural choice has a matching ADR.

## 1. Architecture overview

Pure MVC, single-app (no HMVC modules), one Router dispatching to Controllers
that orchestrate Models and render Views through a single templating helper
(`View::e()` for XSS escaping).

```
HTTP request
   │
   ▼
public/index.php  ── bootstrap: autoload, env, session, logger
   │
   ▼
Router (segment-match, no regex)
   │   ── middleware pipeline (SecurityHeaders → CsrfPost → Auth → Admin)
   ▼
Controller        ── validates input via Validator
   │              ── calls Models (PDO Prepared Statements only)
   │              ── calls Services (PaymentGateway, TaxService)
   ▼
View::render()    ── escapes every variable via View::e()
   │
   ▼
HTTP response (HTML)
```

## 2. Layer responsibilities

| Layer | Allowed to | Not allowed to |
| --- | --- | --- |
| Controller | Parse request, call Model/Service, choose View | SQL, direct `$_SESSION` mutation, echo HTML |
| Model | SQL via Database wrapper, business invariants | HTML, request parsing |
| View | Render data passed in, escape via `View::e()` | SQL, request parsing, mutate state |
| Service | Pure business logic (tax, payment) | SQL, HTML |
| Middleware | Cross-cutting (headers, auth, csrf) | SQL, business logic |

## 3. Folder layout

```
bazarche/
├── public/              # web root — only entry exposed
│   ├── index.php
│   ├── .htaccess
│   └── assets/          # static: css, js, img, fonts
├── config/              # config loader, routes
├── src/
│   ├── Core/            # scaffolds (autoloader, router, db, view, ...)
│   │   └── Middleware/
│   ├── Controllers/
│   │   └── admin/
│   ├── Models/
│   ├── Views/
│   │   └── layouts/, partials/
│   ├── i18n/            # fa.php, en.php
│   ├── Migrations/
│   └── Services/
├── storage/             # sqlite db, logs, cache, uploads (gitignored)
├── docs/                # this file + ADR/ + product README
├── tests/
│   ├── smoke-test.php
│   ├── security-audit.php
│   └── playwright/e2e/
└── scripts/             # migrate.php, seed.php
```

## 4. Database schema (10 tables — see migrations for full DDL)

| Table | Purpose | Key fields |
| --- | --- | --- |
| `users` | customers + admins | id, name, email, password_hash, role, phone, created_at |
| `categories` | product taxonomy | id, parent_id, slug, name_fa, name_en |
| `products` | catalog | id, category_id, slug, title_fa, title_en, price_irr, stock, image_url, description_fa, description_en, featured, created_at |
| `addresses` | shipping addresses | id, user_id, full_name, phone, line1, city, postal_code |
| `orders` | checkout result | id, user_id, tracking_no, status, subtotal, discount, tax, shipping, total, address_id, coupon_id, created_at |
| `order_items` | order lines | id, order_id, product_id, title_snapshot, price_snapshot, qty |
| `coupons` | discount codes | id, code, type, value, min_subtotal, expires_at, usage_limit |
| `coupon_usages` | one-use-per-order audit | id, coupon_id, order_id |
| `payments` | payment records | id, order_id, gateway_ref, status, amount, callback_verified_at |
| `password_resets` | one-time tokens | id, user_id, token_hash, expires_at |

## 5. Security model

- **Auth**: Argon2id password hash; session regenerated on login; logout destroys.
- **AuthZ**: `role` column on users; middleware `AdminMiddleware` enforces `role=admin`.
- **CSRF**: HMAC-signed token bound to `session_id()` + `APP_KEY`; every POST verified via `Csrf::verify()`.
- **SQL injection**: 100% PDO Prepared Statements; `Database::query()`/`execute()` refuse string concatenation.
- **XSS**: All output goes through `View::e()` — `htmlspecialchars(ENT_QUOTES | ENT_SUBSTITUTE, UTF-8)`.
- **Security headers middleware**: CSP (no inline scripts except nonce), HSTS (31536000), X-Content-Type-Options nosniff, X-Frame-Options DENY, Referrer-Policy strict-origin-when-cross-origin.
- **Rate limit**: login route 5 attempts / 10 minutes via session counter (simple, no Redis needed).

## 6. i18n model

- Two arrays: `fa.php`, `en.php` returning `['key' => 'value']`.
- `Lang::t(string $key, array $vars = []): string` interpolates `{var}` placeholders.
- Default lang = `fa` (RTL); user choice persisted in `$_SESSION['lang']`.
- View layouts read `dir="rtl"` / `dir="ltr"` from current lang.

## 7. Payment gateway (mock)

- `PaymentGateway::initiate(orderId, amount)` returns a redirect URL with HMAC-signed `?order_id=&amount=&sig=`.
- `PaymentGateway::verifyCallback($_GET)` checks signature via `hash_equals`, marks order `paid`.
- Bridge to real gateway: implement `initiate`/`verifyCallback` with the bank's API — same interface.

## 8. Routing conventions

| Route pattern | Controller@method | Middleware |
| --- | --- | --- |
| `GET /` | HomeController@index | SecurityHeaders |
| `GET /products` | ProductController@index | SecurityHeaders |
| `GET /product/{slug}` | ProductController@show | SecurityHeaders |
| `GET /category/{slug}` | ProductController@category | SecurityHeaders |
| `GET /search` | ProductController@search | SecurityHeaders |
| `GET /cart` | CartController@index | SecurityHeaders |
| `POST /cart/add` | CartController@add | SecurityHeaders, Csrf |
| `POST /cart/update/{id}` | CartController@update | SecurityHeaders, Csrf |
| `POST /cart/remove/{id}` | CartController@remove | SecurityHeaders, Csrf |
| `GET|POST /login` | AuthController@login | SecurityHeaders, Csrf |
| `GET|POST /register` | AuthController@register | SecurityHeaders, Csrf |
| `GET /logout` | AuthController@logout | SecurityHeaders |
| `GET|POST /account` | AccountController@index | SecurityHeaders, Auth, Csrf |
| `GET /account/orders` | AccountController@orders | SecurityHeaders, Auth |
| `GET /checkout` | CheckoutController@index | SecurityHeaders, Auth |
| `POST /checkout/address` | CheckoutController@address | SecurityHeaders, Auth, Csrf |
| `POST /checkout/place` | CheckoutController@place | SecurityHeaders, Auth, Csrf |
| `GET /payment/mock-redirect` | PaymentController@redirect | SecurityHeaders, Auth |
| `GET /payment/callback` | PaymentController@callback | SecurityHeaders |
| `GET /lang/{lang}` | LanguageController@switch | SecurityHeaders |
| `GET /admin` | admin\DashboardController@index | SecurityHeaders, Auth, Admin |
| `GET|POST /admin/products` | admin\AdminProductController@... | SecurityHeaders, Auth, Admin, Csrf |
| `GET|POST /admin/categories` | admin\AdminCategoryController@... | SecurityHeaders, Auth, Admin, Csrf |
| `GET|POST /admin/orders` | admin\AdminOrderController@... | SecurityHeaders, Auth, Admin, Csrf |
| `GET|POST /admin/users` | admin\AdminUserController@... | SecurityHeaders, Auth, Admin, Csrf |
| `GET|POST /admin/coupons` | admin\AdminCouponController@... | SecurityHeaders, Auth, Admin, Csrf |

## 9. ADRs (decisions logged in `docs/ADR/`)

- ADR-0001 — Pure MVC (no HMVC, no service bus)
- ADR-0002 — Zero-dependency enforcement
- ADR-0003 — SQLite for demo, MySQL schema for production
- ADR-0004 — Argon2id for passwords
- ADR-0005 — HMAC-signed CSRF tokens (stateless verification)
- ADR-0006 — Mock payment gateway with HMAC callback
- ADR-0007 — Bilingual i18n via array dictionaries

## 10. Acceptance criteria for this design

- [x] Layer responsibilities explicit
- [x] All 10 tables enumerated
- [x] Security model maps to SPEC hard constraints (NF-01..12)
- [x] Routing table covers all SF/AU/CO/AD atomic tasks
- [x] Every architectural decision has an ADR
