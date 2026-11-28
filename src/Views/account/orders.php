<?php
use Bazarche\Core\Lang;
use Bazarche\Core\View;
/** @var array $orders */
?>
<section class="section">
    <h2 class="section-title"><?= View::e(Lang::t('my_orders')) ?></h2>
    <?php if (empty($orders)): ?>
        <div class="empty-state">
            <div class="icon">📦</div>
            <p><?= View::e(Lang::t('no_orders')) ?></p>
            <a href="/products" class="btn btn-primary mt-4"><?= View::e(Lang::t('shop_now')) ?></a>
        </div>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th><?= View::e(Lang::t('order_number')) ?></th>
                    <th><?= View::e(Lang::t('order_date')) ?></th>
                    <th><?= View::e(Lang::t('order_status')) ?></th>
                    <th><?= View::e(Lang::t('order_total')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td><strong><?= View::e($o['tracking_no']) ?></strong></td>
                        <td><?= View::e($o['created_at']) ?></td>
                        <td><span class="badge-status badge-<?= View::e($o['status']) ?>"><?= View::e(Lang::t('status_' . $o['status'])) ?></span></td>
                        <td><?= Lang::money((int) $o['total']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
