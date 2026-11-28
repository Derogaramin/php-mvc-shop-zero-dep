<?php
use Bazarche\Core\Lang;
use Bazarche\Core\View;
/** @var array{addresses:array, cartItems:array, subtotal:int, couponCode:string, totals:array} $__data */
?>
<section class="section">
    <h2 class="section-title"><?= View::e(Lang::t('checkout')) ?></h2>
    <div class="cart-layout">
        <div>
            <h3><?= View::e(Lang::t('shipping_address')) ?></h3>
            <?php if (!empty($addresses)): ?>
                <table class="table mb-4">
                    <thead><tr><th>#</th><th><?= View::e(Lang::t('full_name')) ?></th><th><?= View::e(Lang::t('address_line1')) ?></th><th><?= View::e(Lang::t('city')) ?></th><th><?= View::e(Lang::t('phone')) ?></th></tr></thead>
                    <tbody>
                        <?php foreach ($addresses as $a): ?>
                            <tr>
                                <td><?= (int) $a['id'] ?></td>
                                <td><?= View::e($a['full_name']) ?></td>
                                <td><?= View::e($a['line1']) ?></td>
                                <td><?= View::e($a['city']) ?></td>
                                <td><?= View::e($a['phone']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <h3><?= View::e(Lang::t('shipping_address')) ?> (<?= View::e(Lang::t('new_product')) ?>)</h3>
            <form method="post" action="/checkout/address">
                <?= $csrfField ?>
                <input type="hidden" name="address_id" value="0">
                <div class="form-row">
                    <div class="form-group">
                        <label><?= View::e(Lang::t('full_name')) ?></label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label><?= View::e(Lang::t('phone')) ?></label>
                        <input type="text" name="phone" class="form-control" required>
                    </div>
                </div>
                <div class="form-group">
                    <label><?= View::e(Lang::t('address_line1')) ?></label>
                    <input type="text" name="line1" class="form-control" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><?= View::e(Lang::t('city')) ?></label>
                        <input type="text" name="city" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label><?= View::e(Lang::t('postal_code')) ?></label>
                        <input type="text" name="postal_code" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label><?= View::e(Lang::t('coupon_code')) ?></label>
                    <input type="text" name="coupon_code" value="<?= View::e($couponCode) ?>" class="form-control">
                </div>
                <button type="submit" class="btn btn-secondary"><?= View::e(Lang::t('apply_coupon')) ?> / <?= View::e(Lang::t('save_address')) ?></button>
            </form>
        </div>

        <aside class="cart-summary">
            <h3><?= View::e(Lang::t('order_summary')) ?></h3>
            <div class="summary-row">
                <span><?= View::e(Lang::t('subtotal')) ?></span>
                <span><?= Lang::money($totals['subtotal']) ?></span>
            </div>
            <div class="summary-row">
                <span><?= View::e(Lang::t('discount')) ?></span>
                <span><?= Lang::money($totals['discount']) ?></span>
            </div>
            <div class="summary-row">
                <span><?= View::e(Lang::t('tax')) ?></span>
                <span><?= Lang::money($totals['tax']) ?></span>
            </div>
            <div class="summary-row">
                <span><?= View::e(Lang::t('shipping')) ?></span>
                <span><?= Lang::money($totals['shipping']) ?></span>
            </div>
            <div class="summary-row total">
                <span><?= View::e(Lang::t('total')) ?></span>
                <span class="amount"><?= Lang::money($totals['total']) ?></span>
            </div>
            <form method="post" action="/checkout/place">
                <?= $csrfField ?>
                <button type="submit" class="btn btn-primary btn-block btn-lg mt-4"><?= View::e(Lang::t('place_order')) ?></button>
            </form>
        </aside>
    </div>
</section>
