<?php
use Bazarche\Core\Lang;
use Bazarche\Core\View;
/** @var array{cartItems:array, subtotal:int} $__data */
?>
<section class="section">
    <h2 class="section-title"><?= View::e(Lang::t('cart')) ?></h2>
    <?php if (empty($cartItems)): ?>
        <div class="empty-state">
            <div class="icon">🛒</div>
            <p><?= View::e(Lang::t('empty_cart')) ?></p>
            <a href="/products" class="btn btn-primary mt-4"><?= View::e(Lang::t('continue_shopping')) ?></a>
        </div>
    <?php else: ?>
        <div class="cart-layout">
            <div class="cart-items">
                <?php foreach ($cartItems as $item): ?>
                    <div class="cart-item">
                        <img src="<?= View::e($item['image_url']) ?>" alt="<?= View::e($item['title']) ?>">
                        <div>
                            <a href="/product/<?= View::e($item['slug']) ?>" class="name"><?= View::e($item['title']) ?></a>
                            <div class="unit-price"><?= Lang::money($item['price_irr']) ?></div>
                        </div>
                        <form method="post" action="/cart/update/<?= (int) $item['product_id'] ?>">
                            <?= $csrfField ?>
                            <input type="number" name="qty" value="<?= (int) $item['qty'] ?>" min="0" max="100" class="qty-input" data-product-id="<?= (int) $item['product_id'] ?>">
                        </form>
                        <div class="line-total"><?= Lang::money($item['line_total']) ?></div>
                        <form method="post" action="/cart/remove/<?= (int) $item['product_id'] ?>">
                            <?= $csrfField ?>
                            <button type="submit" class="btn btn-danger btn-sm" data-confirm="<?= View::e(Lang::t('confirm_delete')) ?>">×</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
            <aside class="cart-summary">
                <div class="summary-row">
                    <span><?= View::e(Lang::t('subtotal')) ?></span>
                    <span><?= Lang::money($subtotal) ?></span>
                </div>
                <div class="summary-row total">
                    <span><?= View::e(Lang::t('total')) ?></span>
                    <span class="amount"><?= Lang::money($subtotal) ?></span>
                </div>
                <a href="/checkout" class="btn btn-primary btn-block btn-lg mt-4"><?= View::e(Lang::t('proceed_checkout')) ?></a>
                <a href="/products" class="btn btn-secondary btn-block mt-2"><?= View::e(Lang::t('continue_shopping')) ?></a>
            </aside>
        </div>
    <?php endif; ?>
</section>
