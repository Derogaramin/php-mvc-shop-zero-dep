<?php
/** @var array $last7 */
/** @var int $maxRevenue */
/** @var array $summary */
/** @var array $top */
?>
<h2 class="section-title" style="margin-top:0"><?= View::e(Lang::t('sales_report')) ?></h2>

<div class="kpi-grid">
    <div class="kpi-card">
        <div class="label"><?= View::e(Lang::t('last_30_days')) ?> — <?= View::e(Lang::t('revenue')) ?></div>
        <div class="value"><?= Lang::money((int) $summary['revenue']) ?></div>
    </div>
    <div class="kpi-card">
        <div class="label"><?= View::e(Lang::t('last_30_days')) ?> — <?= View::e(Lang::t('orders_count')) ?></div>
        <div class="value"><?= (int) $summary['cnt'] ?></div>
    </div>
    <div class="kpi-card">
        <div class="label"><?= View::e(Lang::t('avg_order')) ?></div>
        <div class="value"><?= Lang::money((int) $summary['avg_total']) ?></div>
    </div>
</div>

<h3 class="section-title" style="margin-top:24px"><?= View::e(Lang::t('last_7_days')) ?></h3>
<div class="chart-container" style="background:#fff;border-radius:12px;padding:20px;box-shadow:0 1px 2px rgba(0,0,0,.06);margin-bottom:24px">
    <div class="bar-chart" style="display:flex;align-items:flex-end;gap:12px;height:240px;padding-bottom:30px;border-bottom:1px solid var(--border)">
        <?php foreach ($last7 as $d): ?>
            <div style="flex:1;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%">
                <div style="font-size:11px;color:var(--text-muted);margin-bottom:4px"><?= Lang::money($d['revenue']) ?></div>
                <div style="width:100%;background:linear-gradient(180deg,var(--accent),var(--accent-hover));border-radius:6px 6px 0 0;height:<?= $maxRevenue > 0 ? max(2, (int) round($d['revenue'] * 200 / $maxRevenue)) : 2 ?>px;min-height:2px;transition:height 0.3s" title="<?= View::e($d['date']) ?>: <?= Lang::money($d['revenue']) ?> / <?= (int) $d['orders'] ?> orders"></div>
                <div style="font-size:11px;color:var(--text-muted);margin-top:6px"><?= View::e($d['label']) ?></div>
                <div style="font-size:10px;color:var(--text-muted)"><?= (int) $d['orders'] ?> ord</div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<h3 class="section-title"><?= View::e(Lang::t('top_products')) ?></h3>
<table class="table">
    <thead>
        <tr>
            <th>#</th>
            <th><?= View::e(Lang::t('title')) ?></th>
            <th><?= View::e(Lang::t('quantity')) ?></th>
            <th><?= View::e(Lang::t('revenue')) ?></th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($top)): ?>
            <tr><td colspan="4" class="text-center text-muted"><?= View::e(Lang::t('no_data')) ?></td></tr>
        <?php else: foreach ($top as $i => $p): ?>
            <tr>
                <td><?= (int) $i + 1 ?></td>
                <td><strong><?= View::e($p['title_snapshot']) ?></strong></td>
                <td><?= (int) $p['sold'] ?></td>
                <td><?= Lang::money((int) $p['revenue']) ?></td>
            </tr>
        <?php endforeach; endif; ?>
    </tbody>
</table>
