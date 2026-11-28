<?php

declare(strict_types=1);

/**
 * مسیردهی برنامه — همه‌ی routeها در یک فایل متمرکز.
 * کنترلرها در namespace Shop\Controllers (و Shop\Controllers\admin).
 *
 * @package Shop\Config
 * @version 0.1.0
 * @security-level core
 */

use Shop\Controllers\AccountController;
use Shop\Controllers\AuthController;
use Shop\Controllers\CartController;
use Shop\Controllers\CheckoutController;
use Shop\Controllers\HomeController;
use Shop\Controllers\LanguageController;
use Shop\Controllers\NewsletterController;
use Shop\Controllers\PaymentController;
use Shop\Controllers\ProductController;
use Shop\Controllers\ReviewController;
use Shop\Controllers\SeoController;
use Shop\Controllers\WishlistController;
use Shop\Controllers\admin\AdminAuditController;
use Shop\Controllers\admin\AdminCategoryController;
use Shop\Controllers\admin\AdminCouponController;
use Shop\Controllers\admin\AdminOrderController;
use Shop\Controllers\admin\AdminProductController;
use Shop\Controllers\admin\AdminReportController;
use Shop\Controllers\admin\AdminUserController;
use Shop\Controllers\admin\DashboardController;
use Shop\Core\Middleware\AdminMiddleware;
use Shop\Core\Middleware\AuthMiddleware;
use Shop\Core\Middleware\CsrfMiddleware;
use Shop\Core\Middleware\SecurityHeadersMiddleware;

/** @param array{db: Database, view: View, logger: Logger} $deps */
return static function (Router $r, array $deps): void {
    $db = $deps['db'];
    $view = $deps['view'];
    $logger = $deps['logger'];

    // --- Wire controllers ---
    $home       = new HomeController($db, $view, $logger);
    $product    = new ProductController($db, $view, $logger);
    $cart       = new CartController($db, $view, $logger);
    $auth       = new AuthController($db, $view, $logger);
    $account    = new AccountController($db, $view, $logger);
    $checkout   = new CheckoutController($db, $view, $logger);
    $payment    = new PaymentController($db, $view, $logger);
    $lang       = new LanguageController($db, $view, $logger);
    $wishlist   = new WishlistController($db, $view, $logger);
    $review     = new ReviewController($db, $view, $logger);
    $newsletter = new NewsletterController($db, $view, $logger);
    $seo        = new SeoController($db, $view, $logger);

    // Admin
    $adminDash  = new DashboardController($db, $view, $logger);
    $adminProd  = new AdminProductController($db, $view, $logger);
    $adminCat   = new AdminCategoryController($db, $view, $logger);
    $adminOrd   = new AdminOrderController($db, $view, $logger);
    $adminUsr   = new AdminUserController($db, $view, $logger);
    $adminCoup  = new AdminCouponController($db, $view, $logger);
    $adminReport = new AdminReportController($db, $view, $logger);
    $adminAudit  = new AdminAuditController($db, $view, $logger);

    // --- Middleware instances ---
    $sec = new SecurityHeadersMiddleware();
    $csrf = new CsrfMiddleware();
    $authMw = new AuthMiddleware();
    $adminMw = new AdminMiddleware();

    // تمام routeها هدر امنیتی می‌گیرند.
    // POSTها CSRF می‌گیرند.
    // نقشه کامل در docs/design-draft.md بخش 8.

    // ----- Storefront -----
    $r->get('/',        fn() => $sec($_GET, fn() => $home->index()));
    $r->get('/products', fn() => $sec($_GET, fn() => $product->index()));
    $r->get('/product/{slug}', fn(array $ctx) => $sec($ctx, fn() => $product->show($ctx['params']['slug'])));
    $r->get('/category/{slug}', fn(array $ctx) => $sec($ctx, fn() => $product->category($ctx['params']['slug'])));
    $r->get('/search', fn() => $sec($_GET, fn() => $product->search()));

    $r->get('/cart',  fn() => $sec($_GET, fn() => $cart->index()));
    $r->post('/cart/add',         fn() => $csrf($_GET, fn() => $sec($_GET, fn() => $cart->add())));
    $r->post('/cart/update/{id}', fn(array $ctx) => $csrf($ctx, fn() => $sec($ctx, fn() => $cart->update((int) $ctx['params']['id']))));
    $r->post('/cart/remove/{id}', fn(array $ctx) => $csrf($ctx, fn() => $sec($ctx, fn() => $cart->remove((int) $ctx['params']['id']))));

    // ----- Auth -----
    $r->get('/login',    fn() => $sec($_GET, fn() => $auth->loginForm()));
    $r->post('/login',   fn() => $csrf($_GET, fn() => $sec($_GET, fn() => $auth->loginSubmit())));
    $r->get('/register', fn() => $sec($_GET, fn() => $auth->registerForm()));
    $r->post('/register', fn() => $csrf($_GET, fn() => $sec($_GET, fn() => $auth->registerSubmit())));
    $r->get('/logout',   fn() => $sec($_GET, fn() => $auth->logout()));
    $r->get('/forgot',   fn() => $sec($_GET, fn() => $auth->forgotForm()));
    $r->post('/forgot',  fn() => $csrf($_GET, fn() => $sec($_GET, fn() => $auth->forgotSubmit())));
    $r->get('/reset',    fn() => $sec($_GET, fn() => $auth->resetForm()));
    $r->post('/reset',   fn() => $csrf($_GET, fn() => $sec($_GET, fn() => $auth->resetSubmit())));

    // ----- Account -----
    $r->get('/account',        fn(array $ctx) => $authMw($ctx, fn() => $sec($ctx, fn() => $account->index())));
    $r->post('/account',       fn(array $ctx) => $authMw($ctx, fn() => $csrf($ctx, fn() => $sec($ctx, fn() => $account->update()))));
    $r->get('/account/orders', fn(array $ctx) => $authMw($ctx, fn() => $sec($ctx, fn() => $account->orders())));

    // ----- Checkout + Payment -----
    $r->get('/checkout',         fn(array $ctx) => $authMw($ctx, fn() => $sec($ctx, fn() => $checkout->index())));
    $r->post('/checkout/address', fn(array $ctx) => $authMw($ctx, fn() => $csrf($ctx, fn() => $sec($ctx, fn() => $checkout->address()))));
    $r->post('/checkout/place',  fn(array $ctx) => $authMw($ctx, fn() => $csrf($ctx, fn() => $sec($ctx, fn() => $checkout->place()))));

    $r->get('/payment/mock-redirect', fn(array $ctx) => $authMw($ctx, fn() => $sec($ctx, fn() => $payment->showMock())));
    $r->post('/payment/mock-pay',     fn(array $ctx) => $csrf($ctx, fn() => $sec($ctx, fn() => $payment->mockPay())));
    $r->get('/payment/callback',      fn() => $sec($_GET, fn() => $payment->callback()));

    // ----- Language switch -----
    $r->get('/lang/{lang}', fn(array $ctx) => $sec($ctx, fn() => $lang->switch($ctx['params']['lang'])));

    // ----- Wishlist -----
    $r->get('/wishlist',          fn() => $sec($_GET, fn() => $wishlist->index()));
    $r->post('/wishlist/add',     fn() => $csrf($_GET, fn() => $sec($_GET, fn() => $wishlist->add())));
    $r->post('/wishlist/remove/{id}', fn(array $ctx) => $csrf($ctx, fn() => $sec($ctx, fn() => $wishlist->remove((int) $ctx['params']['id']))));

    // ----- Newsletter -----
    $r->post('/newsletter/subscribe', fn() => $csrf($_GET, fn() => $sec($_GET, fn() => $newsletter->subscribe())));

    // ----- Product reviews -----
    $r->post('/product/{slug}/review', fn(array $ctx) => $csrf($ctx, fn() => $authMw($ctx, fn() => $sec($ctx, fn() => $review->store($ctx['params']['slug'])))));

    // ----- SEO -----
    $r->get('/sitemap.xml', fn() => $sec($_GET, fn() => $seo->sitemap()));
    $r->get('/robots.txt',   fn() => $sec($_GET, fn() => $seo->robots()));

    // ----- Admin -----
    $r->get('/admin',          fn(array $ctx) => $adminMw($ctx, fn() => $sec($ctx, fn() => $adminDash->index())));

    // Admin reports + audit
    $r->get('/admin/reports', fn(array $ctx) => $adminMw($ctx, fn() => $sec($ctx, fn() => $adminReport->index())));
    $r->get('/admin/audit',   fn(array $ctx) => $adminMw($ctx, fn() => $sec($ctx, fn() => $adminAudit->index())));

    // Products
    $r->get('/admin/products',          fn(array $ctx) => $adminMw($ctx, fn() => $sec($ctx, fn() => $adminProd->index())));
    $r->get('/admin/products/new',      fn(array $ctx) => $adminMw($ctx, fn() => $sec($ctx, fn() => $adminProd->createForm())));
    $r->post('/admin/products',         fn(array $ctx) => $adminMw($ctx, fn() => $csrf($ctx, fn() => $sec($ctx, fn() => $adminProd->create()))));
    $r->get('/admin/products/{id}/edit',fn(array $ctx) => $adminMw($ctx, fn() => $sec($ctx, fn() => $adminProd->editForm((int) $ctx['params']['id']))));
    $r->post('/admin/products/{id}',    fn(array $ctx) => $adminMw($ctx, fn() => $csrf($ctx, fn() => $sec($ctx, fn() => $adminProd->update((int) $ctx['params']['id'])))));
    $r->post('/admin/products/{id}/delete', fn(array $ctx) => $adminMw($ctx, fn() => $csrf($ctx, fn() => $sec($ctx, fn() => $adminProd->delete((int) $ctx['params']['id'])))));

    // Categories
    $r->get('/admin/categories',       fn(array $ctx) => $adminMw($ctx, fn() => $sec($ctx, fn() => $adminCat->index())));
    $r->post('/admin/categories',      fn(array $ctx) => $adminMw($ctx, fn() => $csrf($ctx, fn() => $sec($ctx, fn() => $adminCat->create()))));
    $r->post('/admin/categories/{id}/delete', fn(array $ctx) => $adminMw($ctx, fn() => $csrf($ctx, fn() => $sec($ctx, fn() => $adminCat->delete((int) $ctx['params']['id'])))));

    // Orders
    $r->get('/admin/orders',          fn(array $ctx) => $adminMw($ctx, fn() => $sec($ctx, fn() => $adminOrd->index())));
    $r->get('/admin/orders/{id}',     fn(array $ctx) => $adminMw($ctx, fn() => $sec($ctx, fn() => $adminOrd->show((int) $ctx['params']['id']))));
    $r->post('/admin/orders/{id}/status', fn(array $ctx) => $adminMw($ctx, fn() => $csrf($ctx, fn() => $sec($ctx, fn() => $adminOrd->updateStatus((int) $ctx['params']['id'])))));
    $r->get('/admin/orders/{id}/invoice', fn(array $ctx) => $adminMw($ctx, fn() => $sec($ctx, fn() => $adminOrd->invoice((int) $ctx['params']['id']))));
    $r->post('/admin/orders/{id}/refund', fn(array $ctx) => $adminMw($ctx, fn() => $csrf($ctx, fn() => $sec($ctx, fn() => $adminOrd->refund((int) $ctx['params']['id'])))));

    // Users
    $r->get('/admin/users',           fn(array $ctx) => $adminMw($ctx, fn() => $sec($ctx, fn() => $adminUsr->index())));
    $r->post('/admin/users/{id}/role', fn(array $ctx) => $adminMw($ctx, fn() => $csrf($ctx, fn() => $sec($ctx, fn() => $adminUsr->updateRole((int) $ctx['params']['id'])))));

    // Coupons
    $r->get('/admin/coupons',         fn(array $ctx) => $adminMw($ctx, fn() => $sec($ctx, fn() => $adminCoup->index())));
    $r->post('/admin/coupons',        fn(array $ctx) => $adminMw($ctx, fn() => $csrf($ctx, fn() => $sec($ctx, fn() => $adminCoup->create()))));
    $r->post('/admin/coupons/{id}/delete', fn(array $ctx) => $adminMw($ctx, fn() => $csrf($ctx, fn() => $sec($ctx, fn() => $adminCoup->delete((int) $ctx['params']['id'])))));
};
