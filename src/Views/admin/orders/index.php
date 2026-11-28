<?php
use Bazarche\Core\Lang;
use Bazarche\Core\View;
/** @var array $orders */
/** @var string $filter */
?>
<div class="flex-between mb-4">
    <h2 class="section-title" style="margin:0"><?= View::e(Lang::t('orders')) ?></h2>
    <div class="flex gap-2">
        <a href="/admin/orders" class="btn btn-secondary btn-sm <?= $filter === 'all' ? 'active' : '' ?>"><?= View::e(Lang::t('all')) ?></a>
        <a href="/admin/orders?status=pending" class="btn btn-secondary btn-sm <?= $filter === 'pending' ? 'active' : '' ?>"><?= View::e(Lang::t('status_pending')) ?></a>
        <a href="/admin/orders?status=paid" class="btn btn-secondary btn-sm <?= $filter === 'paid' ? 'active' : '' ?>"><?= View::e(Lang::t('status_paid')) ?></a>
        <a href="/admin/orders?status=shipped" class="btn btn-secondary btn-sm <?= $filter === 'shipped' ? 'active' : '' ?>"><?= View::e(Lang::t('status_shipped')) ?></a>
    </div>
</div>
<table class="table">
    <thead>
        <tr>
            <th><?= View::e(Lang::t('order_number')) ?></th>
            <th><?= View::e(Lang::t('customer')) ?></th>
            <th><?= View::e(Lang::t('order_status')) ?></th>
            <th><?= View::e(Lang::t('total')) ?></th>
            <th><?= View::e(Lang::t('created_at')) ?></th>
            <th><?= View::e(Lang::t('actions')) ?></th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($orders)): ?>
            <tr><td colspan="6" class="text-center text-muted"><?= View::e(Lang::t('no_data')) ?></td></tr>
        <?php else: foreach ($orders as $o): ?>
            <tr>
                <td><strong><?= View::e($o['tracking_no']) ?></strong></td>
                <td><?= View::e($o['customer_name']) ?><br><small class="text-muted"><?= View::e($o['customer_email']) ?></small></td>
                <td><span class="badge-status badge-<?= View::e($o['status']) ?>"><?= View::e(Lang::t('status_' . $o['status'])) ?></span></td>
                <td><?= Lang::money((int) $o['total']) ?></td>
                <td><?= View::e($o['created_at']) ?></td>
                <td><a href="/admin/orders/<?= (int) $o['id'] ?>" class="btn btn-secondary btn-sm"><?= View::e(Lang::t('view_order')) ?></a></td>
            </tr>
        <?php endforeach; endif; ?>
    </tbody>
</table>
