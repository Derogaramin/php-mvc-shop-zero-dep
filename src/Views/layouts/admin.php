<?php /** @var array{content:string, currentUser:?array, csrfField:string, flash:?string, flashType:string, pageTitle:string, activeNav:string} $__data */
?>
<!DOCTYPE html>
<html lang="<?= View::e(Lang::current()) ?>" dir="<?= View::e(Lang::dir()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= View::e($pageTitle) ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
<header class="admin-header">
    <h1><?= View::e(Lang::t('admin_panel')) ?> — <?= View::e(Lang::t('store_name')) ?></h1>
    <div class="flex gap-2">
        <a href="/" class="btn btn-secondary btn-sm"><?= View::e(Lang::t('back_to_home')) ?></a>
        <a href="/logout" class="btn btn-danger btn-sm"><?= View::e(Lang::t('logout')) ?></a>
    </div>
</header>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <h3><?= View::e(Lang::t('admin_panel')) ?></h3>
        <ul class="admin-nav">
            <li><a href="/admin" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>"><?= View::e(Lang::t('dashboard')) ?></a></li>
            <li><a href="/admin/products" class="<?= $activeNav === 'products' ? 'active' : '' ?>"><?= View::e(Lang::t('products')) ?></a></li>
            <li><a href="/admin/categories" class="<?= $activeNav === 'categories' ? 'active' : '' ?>"><?= View::e(Lang::t('categories')) ?></a></li>
            <li><a href="/admin/orders" class="<?= $activeNav === 'orders' ? 'active' : '' ?>"><?= View::e(Lang::t('orders')) ?></a></li>
            <li><a href="/admin/users" class="<?= $activeNav === 'users' ? 'active' : '' ?>"><?= View::e(Lang::t('users')) ?></a></li>
            <li><a href="/admin/coupons" class="<?= $activeNav === 'coupons' ? 'active' : '' ?>"><?= View::e(Lang::t('coupons')) ?></a></li>
            <li><a href="/admin/reports" class="<?= $activeNav === 'reports' ? 'active' : '' ?>"><?= View::e(Lang::t('sales_report')) ?></a></li>
            <li><a href="/admin/audit" class="<?= $activeNav === 'audit' ? 'active' : '' ?>"><?= View::e(Lang::t('audit_log')) ?></a></li>
        </ul>
    </aside>
    <main class="admin-content">
        <?php if ($flash !== null && $flash !== ''): ?>
            <div class="flash flash-<?= View::e($flashType) ?>"><?= View::e($flash) ?></div>
        <?php endif; ?>
        <?= $content ?>
    </main>
</div>
<script src="/assets/js/app.js"></script>
</body>
</html>
