<?php
/** @var array $order */
/** @var array $items */
?>
<a href="/admin/orders" class="btn btn-secondary btn-sm mb-4"><?= View::e(Lang::t('back')) ?></a>
<h2 class="section-title" style="margin-top:0"><?= View::e(Lang::t('order')) ?> #<?= (int) $order['id'] ?> — <?= View::e($order['tracking_no']) ?></h2>

<div class="row mb-4">
    <div class="col">
        <div class="cart-summary" style="position:static">
            <h3><?= View::e(Lang::t('customer')) ?></h3>
            <p><strong><?= View::e($order['customer_name']) ?></strong></p>
            <p><?= View::e($order['customer_email']) ?></p>
            <p><?= View::e($order['customer_phone'] ?? '') ?></p>
            <p class="text-muted"><?= View::e($order['created_at']) ?></p>
            <p>
                <span class="badge-status badge-<?= View::e($order['status']) ?>"><?= View::e(Lang::t('status_' . $order['status'])) ?></span>
            </p>
        </div>
    </div>
    <div class="col">
        <div class="cart-summary" style="position:static">
            <h3><?= View::e(Lang::t('order_status')) ?></h3>
            <form method="post" action="/admin/orders/<?= (int) $order['id'] ?>/status">
                <?= $csrfField ?>
                <div class="form-group">
                    <select name="status" class="form-control">
                        <?php foreach (['pending','paid','shipped','delivered','cancelled'] as $s): ?>
                            <option value="<?= View::e($s) ?>" <?= $order['status'] === $s ? 'selected' : '' ?>><?= View::e(Lang::t('status_' . $s)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary"><?= View::e(Lang::t('save')) ?></button>
            </form>
            <div class="flex gap-2 mt-4">
                <a href="/admin/orders/<?= (int) $order['id'] ?>/invoice" class="btn btn-secondary btn-sm" target="_blank"><?= View::e(Lang::t('print_invoice')) ?></a>
                <?php if ($order['status'] !== 'cancelled'): ?>
                <form method="post" action="/admin/orders/<?= (int) $order['id'] ?>/refund" style="display:inline">
                    <?= $csrfField ?>
                    <button type="submit" class="btn btn-danger btn-sm" data-confirm="<?= View::e(Lang::t('confirm_delete')) ?>"><?= View::e(Lang::t('status_cancelled')) ?></button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<table class="table">
    <thead>
        <tr>
            <th><?= View::e(Lang::t('title')) ?></th>
            <th><?= View::e(Lang::t('price')) ?></th>
            <th><?= View::e(Lang::t('quantity')) ?></th>
            <th><?= View::e(Lang::t('total')) ?></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($items as $item): ?>
            <tr>
                <td><a href="/product/<?= View::e($item['product_slug']) ?>"><?= View::e($item['title_snapshot']) ?></a></td>
                <td><?= Lang::money((int) $item['price_snapshot']) ?></td>
                <td><?= (int) $item['qty'] ?></td>
                <td><?= Lang::money((int) $item['price_snapshot'] * (int) $item['qty']) ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<div class="cart-summary" style="max-width:300px;margin-inline-start:auto">
    <div class="summary-row"><span><?= View::e(Lang::t('subtotal')) ?></span><span><?= Lang::money((int) $order['subtotal']) ?></span></div>
    <div class="summary-row"><span><?= View::e(Lang::t('discount')) ?></span><span><?= Lang::money((int) $order['discount']) ?></span></div>
    <div class="summary-row"><span><?= View::e(Lang::t('tax')) ?></span><span><?= Lang::money((int) $order['tax']) ?></span></div>
    <div class="summary-row"><span><?= View::e(Lang::t('shipping')) ?></span><span><?= Lang::money((int) $order['shipping']) ?></span></div>
    <div class="summary-row total"><span><?= View::e(Lang::t('total')) ?></span><span class="amount"><?= Lang::money((int) $order['total']) ?></span></div>
</div>
