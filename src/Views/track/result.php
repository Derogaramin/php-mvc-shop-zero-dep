<?php
/** @var string $trackingNo */
/** @var ?array $order */
/** @var array $items */
/** @var ?string $error */
?>
<section class="section">
    <div class="auth-wrap" style="max-width:760px">
        <h1 class="section-title" style="margin:0 0 16px"><?= View::e(Lang::t('track_order')) ?></h1>
        <div class="auth-card">
            <form method="post" action="/track" style="margin-bottom:20px">
                <?= $csrfField ?>
                <div class="form-row">
                    <div class="form-group" style="margin:0;flex:1">
                        <input type="text" name="tracking_no" value="<?= View::e($trackingNo) ?>" class="form-control" placeholder="BZ-YYYYMMDD-NNNNN" required>
                    </div>
                    <button type="submit" class="btn btn-primary"><?= View::e(Lang::t('track_order')) ?></button>
                </div>
            </form>

            <?php if ($error !== null): ?>
                <div class="flash flash-error"><?= View::e($error) ?></div>
            <?php elseif ($order !== null): ?>
                <div class="cart-summary" style="position:static;margin-bottom:16px">
                    <div class="summary-row"><span><?= View::e(Lang::t('order_number')) ?></span><span><strong><?= View::e($order['tracking_no']) ?></strong></span></div>
                    <div class="summary-row"><span><?= View::e(Lang::t('order_date')) ?></span><span><?= View::e($order['created_at']) ?></span></div>
                    <div class="summary-row"><span><?= View::e(Lang::t('order_status')) ?></span><span><span class="badge-status badge-<?= View::e($order['status']) ?>"><?= View::e(Lang::t('status_' . $order['status'])) ?></span></span></div>
                    <div class="summary-row"><span><?= View::e(Lang::t('total')) ?></span><span><?= Lang::money((int) $order['total']) ?></span></div>
                </div>
                <table class="table">
                    <thead>
                        <tr>
                            <th><?= View::e(Lang::t('title')) ?></th>
                            <th><?= View::e(Lang::t('quantity')) ?></th>
                            <th><?= View::e(Lang::t('price')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?= View::e($item['title_snapshot']) ?></td>
                                <td><?= (int) $item['qty'] ?></td>
                                <td><?= Lang::money((int) $item['price_snapshot']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</section>
