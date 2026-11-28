<?php
/** @var array{content:string, currentUser:?array, csrfField:string, flash:?string, flashType:string, pageTitle:string, activeNav:string} $__data */
$role = \Auth::role();
$roleFa = Lang::t('role_' . $role);
// تعریف دسترسی هر نقش به آیتم‌های منو
// super_admin: همه
// admin: همه به جز users (فقط super_admin users را مدیریت می‌کند)
// accountant: dashboard, orders, reports, audit
// staff: dashboard, orders, contact
$menuAccess = [
    'dashboard'  => ['super_admin', 'admin', 'accountant', 'staff'],
    'products'   => ['super_admin', 'admin'],
    'categories' => ['super_admin', 'admin'],
    'orders'     => ['super_admin', 'admin', 'accountant', 'staff'],
    'users'      => ['super_admin'], // فقط مدیرکل
    'coupons'    => ['super_admin', 'admin'],
    'reports'    => ['super_admin', 'admin', 'accountant'],
    'audit'      => ['super_admin', 'admin', 'accountant'],
    'contact'    => ['super_admin', 'admin', 'staff'],
    'pages'      => ['super_admin', 'admin'],
];
function canSee(string $item, string $role, array $access): bool
{
    return in_array($role, $access[$item] ?? [], true);
}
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
        <span class="badge-status badge-paid" style="padding:6px 12px"><?= View::e($roleFa) ?></span>
        <a href="/" class="btn btn-secondary btn-sm"><?= View::e(Lang::t('back_to_home')) ?></a>
        <a href="/logout" class="btn btn-danger btn-sm"><?= View::e(Lang::t('logout')) ?></a>
    </div>
</header>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <h3><?= View::e(Lang::t('admin_panel')) ?></h3>
        <ul class="admin-nav">
            <?php if (canSee('dashboard', $role, $menuAccess)): ?>
            <li><a href="/admin" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>"><?= View::e(Lang::t('dashboard')) ?></a></li>
            <?php endif; ?>
            <?php if (canSee('products', $role, $menuAccess)): ?>
            <li><a href="/admin/products" class="<?= $activeNav === 'products' ? 'active' : '' ?>"><?= View::e(Lang::t('products')) ?></a></li>
            <?php endif; ?>
            <?php if (canSee('categories', $role, $menuAccess)): ?>
            <li><a href="/admin/categories" class="<?= $activeNav === 'categories' ? 'active' : '' ?>"><?= View::e(Lang::t('categories')) ?></a></li>
            <?php endif; ?>
            <?php if (canSee('orders', $role, $menuAccess)): ?>
            <li><a href="/admin/orders" class="<?= $activeNav === 'orders' ? 'active' : '' ?>"><?= View::e(Lang::t('orders')) ?></a></li>
            <?php endif; ?>
            <?php if (canSee('users', $role, $menuAccess)): ?>
            <li><a href="/admin/users" class="<?= $activeNav === 'users' ? 'active' : '' ?>"><?= View::e(Lang::t('users')) ?></a></li>
            <?php endif; ?>
            <?php if (canSee('coupons', $role, $menuAccess)): ?>
            <li><a href="/admin/coupons" class="<?= $activeNav === 'coupons' ? 'active' : '' ?>"><?= View::e(Lang::t('coupons')) ?></a></li>
            <?php endif; ?>
            <?php if (canSee('reports', $role, $menuAccess)): ?>
            <li><a href="/admin/reports" class="<?= $activeNav === 'reports' ? 'active' : '' ?>"><?= View::e(Lang::t('sales_report')) ?></a></li>
            <?php endif; ?>
            <?php if (canSee('contact', $role, $menuAccess)): ?>
            <li><a href="/admin/contact" class="<?= $activeNav === 'contact' ? 'active' : '' ?>"><?= View::e(Lang::t('contact_messages')) ?></a></li>
            <?php endif; ?>
            <?php if (canSee('pages', $role, $menuAccess)): ?>
            <li><a href="/admin/pages" class="<?= $activeNav === 'pages' ? 'active' : '' ?>"><?= View::e(Lang::t('pages')) ?></a></li>
            <?php endif; ?>
            <?php if (canSee('audit', $role, $menuAccess)): ?>
            <li><a href="/admin/audit" class="<?= $activeNav === 'audit' ? 'active' : '' ?>"><?= View::e(Lang::t('audit_log')) ?></a></li>
            <?php endif; ?>
        </ul>
        <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--border);font-size:12px;color:var(--text-muted)">
            <div>کاربر: <?= View::e($currentUser['name'] ?? '') ?></div>
            <div>نقش: <?= View::e($roleFa) ?></div>
        </div>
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
