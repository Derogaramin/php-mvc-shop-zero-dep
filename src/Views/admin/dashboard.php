<?php
use Bazarche\Core\Lang;
use Bazarche\Core\View;
/** @var array{stats:array, recentOrders:array, lowStock:array, productCount:int, categoryCount:int, userCount:int} $__data */
?>
<h2 class="section-title" style="margin-top:0"><?= View::e(Lang::t('dashboard')) ?></h2>

<div class="kpi-grid">
    <div class="kpi-card">
        <div class="label"><?= View::e(Lang::t('stats_orders_today')) ?></div>
        <div class="value"><?= (int) $stats['orders_today'] ?></div>
    </div>
    <div class="kpi-card">
        <div class="label"><?= View::e(Lang::t('stats_revenue_today')) ?></div>
        <div class="value"><?= Lang::money((int) $stats['revenue_today']) ?></div>
    </div>
    <div class="kpi-card">
        <div class="label"><?= View::e(Lang::t('stats_pending')) ?></div>
        <div class="value"><?= (int) $stats['pending_orders'] ?></div>
    </div>
    <div class="kpi-card">
        <div class="label"><?= View::e(Lang::t('stats_total_revenue')) ?></div>
        <div class="value"><?= Lang::money((int) $stats['total_revenue']) ?></div>
    </div>
    <div class="kpi-card">
        <div class="label"><?= View::e(Lang::t('products')) ?></div>
        <div class="value"><?= (int) $productCount ?></div>
    </div>
    <div class="kpi-card">
        <div class="label"><?= View::e(Lang::t('users')) ?></div>
        <div class="value"><?= (int) $userCount ?></div>
    </div>
</div>

<div class="row">
    <div class="col">
        <h3 class="section-title" style="margin-top:0"><?= View::e(Lang::t('recent_orders')) ?></h3>
        <?php if (empty($recentOrders)): ?>
            <p class="text-muted"><?= View::e(Lang::t('no_data')) ?></p>
        <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th><?= View::e(Lang::t('order_number')) ?></th>
                    <th><?= View::e(Lang::t('customer')) ?></th>
                    <th><?= View::e(Lang::t('order_status')) ?></th>
                    <th><?= View::e(Lang::t('total')) ?></th>
                    <th><?= View::e(Lang::t('created_at')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentOrders as $o): ?>
                    <tr>
                        <td><a href="/admin/orders/<?= (int) $o['id'] ?>"><strong><?= View::e($o['tracking_no']) ?></strong></a></td>
                        <td><?= View::e($o['customer_name']) ?></td>
                        <td><span class="badge-status badge-<?= View::e($o['status']) ?>"><?= View::e(Lang::t('status_' . $o['status'])) ?></span></td>
                        <td><?= Lang::money((int) $o['total']) ?></td>
                        <td><?= View::e($o['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <div class="col" style="max-width:380px">
        <h3 class="section-title" style="margin-top:0"><?= View::e(Lang::t('low_stock_products')) ?></h3>
        <?php if (empty($lowStock)): ?>
            <p class="text-muted"><?= View::e(Lang::t('no_data')) ?></p>
        <?php else: ?>
        <table class="table">
            <thead><tr><th><?= View::e(Lang::t('title')) ?></th><th><?= View::e(Lang::t('stock')) ?></th></tr></thead>
            <tbody>
                <?php foreach ($lowStock as $p): ?>
                    <tr>
                        <td><?= View::e($p['title_' . Lang::current()] ?? $p['title_fa']) ?></td>
                        <td><span class="stock-badge stock-low"><?= (int) $p['stock'] ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
