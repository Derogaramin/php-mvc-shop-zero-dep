<?php
/** @var array{addresses:array, cartItems:array, subtotal:int, couponCode:string, totals:array} $__data */
?>
<section class="section">
    <h2 class="section-title"><?= View::e(Lang::t('checkout')) ?></h2>
    <div class="cart-layout">
        <div>
            <h3><?= View::e(Lang::t('shipping_address')) ?></h3>
            <?php if (!empty($addresses)): ?>
                <table class="table mb-4">
                    <thead><tr><th>#</th><th><?= View::e(Lang::t('full_name')) ?></th><th><?= View::e(Lang::t('address_line1')) ?></th><th><?= View::e(Lang::t('city')) ?></th><th><?= View::e(Lang::t('phone')) ?></th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($addresses as $a): ?>
                            <tr>
                                <td><?= (int) $a['id'] ?></td>
                                <td><?= View::e($a['full_name']) ?></td>
                                <td><?= View::e($a['line1']) ?></td>
                                <td><?= View::e($a['city']) ?></td>
                                <td><?= View::e($a['phone']) ?></td>
                                <td>
                                    <button type="button" class="btn btn-secondary btn-sm use-saved-address"
                                        data-full-name="<?= View::e($a['full_name']) ?>"
                                        data-phone="<?= View::e($a['phone']) ?>"
                                        data-line1="<?= View::e($a['line1']) ?>"
                                        data-city="<?= View::e($a['city']) ?>"
                                        data-postal="<?= View::e($a['postal_code'] ?? '') ?>"
                                        data-id="<?= (int) $a['id'] ?>">استفاده</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <h3><?= View::e(Lang::t('shipping_address')) ?> (<?= View::e(Lang::t('new_product')) ?>)</h3>
            <?php // Single form: contains address fields + coupon + BOTH submit buttons.
                  // "Save Address" button uses formaction="/checkout/address" (default form action).
                  // "Place Order" button uses formaction="/checkout/place" to submit address + place order in one step.
                  // The Place Order button is moved INSIDE the form (with CSS to position it in the summary aside)
                  // because the form="" attribute approach had compatibility issues in some browsers. ?>
            <form method="post" action="/checkout/address" id="checkout-form">
                <?= $csrfField ?>
                <input type="hidden" name="address_id" value="0" id="address_id_field">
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
                <button type="submit" formaction="/checkout/address" class="btn btn-secondary"><?= View::e(Lang::t('apply_coupon')) ?> / <?= View::e(Lang::t('save_address')) ?></button>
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
            <?php // Place Order button: visually in summary aside, but submits the address form
                  // to /checkout/place via JavaScript (the HTML form="" attribute had compatibility issues). ?>
            <button type="button" id="place-order-btn" class="btn btn-primary btn-block btn-lg mt-4"><?= View::e(Lang::t('place_order')) ?></button>
        </aside>
    </div>
</section>

<script>
// "Use saved address" button: pre-fills the form fields with saved address data
document.querySelectorAll('.use-saved-address').forEach(function(btn) {
    btn.addEventListener('click', function() {
        document.querySelector('input[name="full_name"]').value = this.dataset.fullName;
        document.querySelector('input[name="phone"]').value = this.dataset.phone;
        document.querySelector('input[name="line1"]').value = this.dataset.line1;
        document.querySelector('input[name="city"]').value = this.dataset.city;
        document.querySelector('input[name="postal_code"]').value = this.dataset.postal;
        document.getElementById('address_id_field').value = this.dataset.id;
    });
});

// Place Order button: submit the address form to /checkout/place
document.getElementById('place-order-btn').addEventListener('click', function() {
    var form = document.getElementById('checkout-form');
    form.action = '/checkout/place';
    form.submit();
});
</script>
