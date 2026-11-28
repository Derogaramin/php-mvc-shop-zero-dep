<?php
/** @var array $coupons */
?>
<div class="flex-between mb-4">
    <h2 class="section-title" style="margin:0"><?= View::e(Lang::t('coupons')) ?></h2>
</div>

<div class="row mb-4">
    <div class="col" style="max-width:480px">
        <div class="cart-summary" style="position:static">
            <h3><?= View::e(Lang::t('new_coupon')) ?></h3>
            <form method="post" action="/admin/coupons">
                <?= $csrfField ?>
                <div class="form-row">
                    <div class="form-group">
                        <label><?= View::e(Lang::t('coupon_code')) ?></label>
                        <input type="text" name="code" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label><?= View::e(Lang::t('type')) ?></label>
                        <select name="type" class="form-control">
                            <option value="percent"><?= View::e(Lang::t('percent')) ?></option>
                            <option value="fixed"><?= View::e(Lang::t('fixed')) ?></option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><?= View::e(Lang::t('value')) ?></label>
                        <input type="number" name="value" class="form-control" required min="1">
                    </div>
                    <div class="form-group">
                        <label><?= View::e(Lang::t('min_subtotal')) ?></label>
                        <input type="number" name="min_subtotal" value="0" class="form-control" min="0">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><?= View::e(Lang::t('usage_limit')) ?></label>
                        <input type="number" name="usage_limit" value="0" class="form-control" min="0">
                    </div>
                    <div class="form-group">
                        <label><?= View::e(Lang::t('expires_at')) ?></label>
                        <input type="datetime-local" name="expires_at" class="form-control">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary"><?= View::e(Lang::t('create')) ?></button>
            </form>
        </div>
    </div>
    <div class="col">
        <table class="table">
            <thead>
                <tr>
                    <th><?= View::e(Lang::t('coupon_code')) ?></th>
                    <th><?= View::e(Lang::t('type')) ?></th>
                    <th><?= View::e(Lang::t('value')) ?></th>
                    <th><?= View::e(Lang::t('min_subtotal')) ?></th>
                    <th><?= View::e(Lang::t('used_count')) ?></th>
                    <th><?= View::e(Lang::t('actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($coupons as $c): ?>
                    <tr>
                        <td><code><?= View::e($c['code']) ?></code></td>
                        <td><?= View::e(Lang::t($c['type'])) ?></td>
                        <td><?= $c['type'] === 'percent' ? (int) $c['value'] . '%' : Lang::money((int) $c['value']) ?></td>
                        <td><?= Lang::money((int) $c['min_subtotal']) ?></td>
                        <td><?= (int) $c['used_count'] ?><?= $c['usage_limit'] !== null ? '/' . (int) $c['usage_limit'] : '' ?></td>
                        <td>
                            <form method="post" action="/admin/coupons/<?= (int) $c['id'] ?>/delete" style="display:inline">
                                <?= $csrfField ?>
                                <button type="submit" class="btn btn-danger btn-sm" data-confirm="<?= View::e(Lang::t('confirm_delete')) ?>">×</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
