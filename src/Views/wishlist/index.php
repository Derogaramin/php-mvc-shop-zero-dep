<?php
/** @var array $products */
/** @var array $__data */
?>
<section class="section">
    <h2 class="section-title"><?= View::e(Lang::t('wishlist')) ?></h2>
    <?php if (empty($products)): ?>
        <div class="empty-state">
            <div class="icon">❤️</div>
            <p><?= View::e(Lang::t('empty_wishlist')) ?></p>
            <a href="/products" class="btn btn-primary mt-4"><?= View::e(Lang::t('browse_products')) ?></a>
        </div>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($products as $p): ?>
                <article class="product-card">
                    <a href="/product/<?= View::e($p['slug']) ?>" class="thumb">
                        <img src="<?= View::e($p['image_url']) ?>" alt="<?= View::e($p['title_' . Lang::current()] ?? $p['title_fa']) ?>" loading="lazy">
                    </a>
                    <div class="body">
                        <a href="/product/<?= View::e($p['slug']) ?>" class="title"><?= View::e($p['title_' . Lang::current()] ?? $p['title_fa']) ?></a>
                        <div class="price"><?= Lang::money((int) $p['price_irr']) ?></div>
                        <div class="flex gap-2 mt-2">
                            <form method="post" action="/cart/add" style="flex:1">
                                <?= $csrfField ?>
                                <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                                <input type="hidden" name="qty" value="1">
                                <button type="submit" class="btn btn-primary btn-sm btn-block"><?= View::e(Lang::t('add_to_cart')) ?></button>
                            </form>
                            <form method="post" action="/wishlist/remove/<?= (int) $p['id'] ?>">
                                <?= $csrfField ?>
                                <button type="submit" class="btn btn-danger btn-sm" data-confirm="<?= View::e(Lang::t('confirm_delete')) ?>">×</button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
