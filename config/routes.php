<?php

declare(strict_types=1);

/**
 * مسیردهی برنامه — همه‌ی routeها در یک فایل متمرکز.
 * کنترلرها در namespace Bazarche\Controllers (و Bazarche\Controllers\admin).
 *
 * @package Bazarche\Config
 * @version 0.1.0
 * @security-level core
 */

use Bazarche\Controllers\AccountController;
use Bazarche\Controllers\AuthController;
use Bazarche\Controllers\CartController;
use Bazarche\Controllers\CheckoutController;
use Bazarche\Controllers\HomeController;
use Bazarche\Controllers\LanguageController;
use Bazarche\Controllers\PaymentController;
use Bazarche\Controllers\ProductController;
use Bazarche\Controllers\admin\AdminCategoryController;
use Bazarche\Controllers\admin\AdminCouponController;
use Bazarche\Controllers\admin\AdminOrderController;
use Bazarche\Controllers\admin\AdminProductController;
use Bazarche\Controllers\admin\AdminUserController;
use Bazarche\Controllers\admin\DashboardController;
use Bazarche\Core\Middleware\AdminMiddleware;
use Bazarche\Core\Middleware\AuthMiddleware;
use Bazarche\Core\Middleware\CsrfMiddleware;
use Bazarche\Core\Middleware\SecurityHeadersMiddleware;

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

    // Admin
    $adminDash  = new DashboardController($db, $view, $logger);
    $adminProd  = new AdminProductController($db, $view, $logger);
    $adminCat   = new AdminCategoryController($db, $view, $logger);
    $adminOrd   = new AdminOrderController($db, $view, $logger);
    $adminUsr   = new AdminUserController($db, $view, $logger);
    $adminCoup  = new AdminCouponController($db, $view, $logger);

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

    // ----- Admin -----
    $r->get('/admin',          fn(array $ctx) => $adminMw($ctx, fn() => $sec($ctx, fn() => $adminDash->index())));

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

    // Users
    $r->get('/admin/users',           fn(array $ctx) => $adminMw($ctx, fn() => $sec($ctx, fn() => $adminUsr->index())));
    $r->post('/admin/users/{id}/role', fn(array $ctx) => $adminMw($ctx, fn() => $csrf($ctx, fn() => $sec($ctx, fn() => $adminUsr->updateRole((int) $ctx['params']['id'])))));

    // Coupons
    $r->get('/admin/coupons',         fn(array $ctx) => $adminMw($ctx, fn() => $sec($ctx, fn() => $adminCoup->index())));
    $r->post('/admin/coupons',        fn(array $ctx) => $adminMw($ctx, fn() => $csrf($ctx, fn() => $sec($ctx, fn() => $adminCoup->create()))));
    $r->post('/admin/coupons/{id}/delete', fn(array $ctx) => $adminMw($ctx, fn() => $csrf($ctx, fn() => $sec($ctx, fn() => $adminCoup->delete((int) $ctx['params']['id'])))));
};
