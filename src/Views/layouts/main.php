<?php
/** @var array{content:string, currentUser:?array, lang:string, langDir:string, csrfField:string, cartCount:int, cartSubtotal:int, flash:?string, flashType:string, pageTitle:string, activeNav:string} $__data */
// تعیین اینکه آیا کاربر فعلی به پنل مدیریت دسترسی دارد (staff+)
$canAccessAdmin = $currentUser !== null && \Auth::isStaff();
// تعیین اینکه آیا کاربر فعلی مشتری است (می‌تواند خرید کند)
$isCustomer = $currentUser !== null && \Auth::isCustomer();
?>
<!DOCTYPE html>
<html lang="<?= View::e($lang) ?>" dir="<?= View::e($langDir) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= View::e(\Csrf::token()) ?>">
    <title><?= View::e($pageTitle) ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
<header class="site-header">
    <div class="container header-top">
        <a href="/" class="logo">
            <span class="logo-mark">S</span>
            <?= View::e(Lang::t('store_name')) ?>
        </a>
        <form class="search-bar" action="/search" method="get" role="search">
            <input type="text" name="q" placeholder="<?= View::e(Lang::t('search_placeholder')) ?>" value="<?= View::e($_GET['q'] ?? '') ?>">
        </form>
        <div class="header-actions">
            <div class="lang-switch">
                <a href="/lang/fa" class="<?= $lang === 'fa' ? 'active' : '' ?>">فا</a>
                <a href="/lang/en" class="<?= $lang === 'en' ? 'active' : '' ?>">EN</a>
            </div>
            <?php // سبد خرید و علاقه‌مندی‌ها فقط برای مشتریان (یا کاربران لاگین‌نشده) ?>
            <?php if ($currentUser === null || $isCustomer): ?>
            <a href="/cart" class="icon-btn" title="<?= View::e(Lang::t('cart')) ?>">
                <span class="badge"><?= (int) $cartCount ?></span>
                <?= View::e(Lang::t('cart')) ?>
            </a>
            <?php if ($currentUser !== null): ?>
                <a href="/wishlist" class="icon-btn" title="<?= View::e(Lang::t('wishlist')) ?>">♥</a>
            <?php endif; ?>
            <?php endif; ?>
            <?php if ($currentUser !== null): ?>
                <a href="/account" class="icon-btn"><?= View::e($currentUser['name']) ?></a>
                <a href="/logout" class="icon-btn"><?= View::e(Lang::t('logout')) ?></a>
                <?php // دکمه پنل مدیریت برای همه نقش‌های staff+ (super_admin, admin, accountant, staff) ?>
                <?php if ($canAccessAdmin): ?>
                    <a href="/admin" class="btn btn-primary btn-sm"><?= View::e(Lang::t('admin_panel')) ?></a>
                <?php endif; ?>
            <?php else: ?>
                <a href="/login" class="icon-btn"><?= View::e(Lang::t('login')) ?></a>
                <a href="/register" class="btn btn-primary btn-sm"><?= View::e(Lang::t('register')) ?></a>
            <?php endif; ?>
        </div>
    </div>
    <nav class="nav-bar">
        <div class="container">
            <ul class="nav-list">
                <li><a href="/" class="<?= $activeNav === 'home' ? 'active' : '' ?>"><?= View::e(Lang::t('home')) ?></a></li>
                <li><a href="/products" class="<?= $activeNav === 'products' ? 'active' : '' ?>"><?= View::e(Lang::t('products')) ?></a></li>
                <?php if (!empty($categories)): ?>
                    <?php foreach (array_slice($categories, 0, 5) as $cat): ?>
                        <li><a href="/category/<?= View::e($cat['slug']) ?>"><?= View::e($cat['name_' . $lang] ?? $cat['name_fa']) ?></a></li>
                    <?php endforeach; ?>
                <?php endif; ?>
                <?php // سبد خرید در نوار ناوبری فقط برای مشتریان ?>
                <?php if ($currentUser === null || $isCustomer): ?>
                <li><a href="/cart" class="<?= $activeNav === 'cart' ? 'active' : '' ?>"><?= View::e(Lang::t('cart')) ?></a></li>
                <?php endif; ?>
                <li><a href="/track" class="<?= $activeNav === 'track' ? 'active' : '' ?>"><?= View::e(Lang::t('track_order')) ?></a></li>
                <li><a href="/contact" class="<?= $activeNav === 'contact' ? 'active' : '' ?>"><?= View::e(Lang::t('contact')) ?></a></li>
                <?php if ($currentUser !== null): ?>
                    <li><a href="/account" class="<?= $activeNav === 'account' ? 'active' : '' ?>"><?= View::e(Lang::t('account')) ?></a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
</header>

<main class="container section">
    <?php if ($flash !== null && $flash !== ''): ?>
        <div class="flash flash-<?= View::e($flashType) ?>"><?= View::e($flash) ?></div>
    <?php endif; ?>

    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <h4><?= View::e(Lang::t('store_name')) ?></h4>
                <p><?= View::e(Lang::t('tagline')) ?></p>
            </div>
            <div>
                <h4><?= View::e(Lang::t('quick_links')) ?></h4>
                <ul>
                    <li><a href="/products"><?= View::e(Lang::t('all_products')) ?></a></li>
                    <?php if ($currentUser === null || $isCustomer): ?>
                    <li><a href="/cart"><?= View::e(Lang::t('cart')) ?></a></li>
                    <li><a href="/checkout"><?= View::e(Lang::t('checkout')) ?></a></li>
                    <?php endif; ?>
                    <li><a href="/track"><?= View::e(Lang::t('track_order')) ?></a></li>
                </ul>
            </div>
            <div>
                <h4><?= View::e(Lang::t('information')) ?></h4>
                <ul>
                    <li><a href="/about"><?= View::e(Lang::t('about')) ?></a></li>
                    <li><a href="/faq"><?= View::e(Lang::t('faq')) ?></a></li>
                    <li><a href="/terms"><?= View::e(Lang::t('terms')) ?></a></li>
                    <li><a href="/privacy"><?= View::e(Lang::t('privacy')) ?></a></li>
                    <li><a href="/shipping-policy"><?= View::e(Lang::t('shipping_policy')) ?></a></li>
                    <li><a href="/returns-policy"><?= View::e(Lang::t('returns_policy')) ?></a></li>
                </ul>
            </div>
            <div>
                <h4><?= View::e(Lang::t('customer_service')) ?></h4>
                <ul>
                    <li><a href="/contact"><?= View::e(Lang::t('contact')) ?></a></li>
                    <?php if ($currentUser !== null): ?>
                    <li><a href="/account"><?= View::e(Lang::t('account')) ?></a></li>
                    <li><a href="/account/orders"><?= View::e(Lang::t('my_orders')) ?></a></li>
                    <?php if ($isCustomer): ?>
                    <li><a href="/wishlist"><?= View::e(Lang::t('wishlist')) ?></a></li>
                    <?php endif; ?>
                    <?php else: ?>
                    <li><a href="/login"><?= View::e(Lang::t('login')) ?></a></li>
                    <li><a href="/register"><?= View::e(Lang::t('register')) ?></a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            &copy; <?= date('Y') ?> <?= View::e(Lang::t('store_name')) ?> ·
            <span>Built with pure PHP MVC, zero-dependency</span>
        </div>
        <div class="footer-newsletter" style="margin-top:24px;padding-top:20px;border-top:1px solid var(--border);text-align:center">
            <h4 style="margin-bottom:4px"><?= View::e(Lang::t('newsletter')) ?></h4>
            <p style="color:var(--text-muted);font-size:13px;margin-bottom:12px"><?= View::e(Lang::t('newsletter_prompt')) ?></p>
            <form method="post" action="/newsletter/subscribe" style="display:flex;gap:8px;max-width:400px;margin:0 auto">
                <?= $csrfField ?>
                <input type="email" name="email" placeholder="<?= View::e(Lang::t('newsletter_email')) ?>" class="form-control" required>
                <button type="submit" class="btn btn-primary"><?= View::e(Lang::t('subscribe')) ?></button>
            </form>
        </div>
    </div>
</footer>

<script src="/assets/js/app.js"></script>
</body>
</html>
