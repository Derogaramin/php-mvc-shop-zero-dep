<?php
/** @var array{products:array, categories:array, page:int, totalPages:int, currentCat:?array} $__data */
$canShop = !\Auth::check() || \Auth::isCustomer();
?>
<section class="section">
    <?php if ($currentCat !== null): ?>
        <h2 class="section-title"><?= View::e($currentCat['name_' . Lang::current()] ?? $currentCat['name_fa']) ?></h2>
    <?php else: ?>
        <h2 class="section-title"><?= View::e(Lang::t('all_products')) ?></h2>
    <?php endif; ?>

    <div class="flex gap-4 mb-4">
        <?php foreach ($categories as $cat): ?>
            <a href="/category/<?= View::e($cat['slug']) ?>" class="btn btn-secondary btn-sm"><?= View::e($cat['name_' . Lang::current()] ?? $cat['name_fa']) ?> (<?= (int) $cat['product_count'] ?>)</a>
        <?php endforeach; ?>
    </div>

    <?php if (empty($products)): ?>
        <div class="empty-state">
            <div class="icon">📦</div>
            <p><?= View::e(Lang::t('no_products')) ?></p>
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
                        <?php if ((int) $p['stock'] > 5): ?>
                            <span class="stock-badge stock-in"><?= View::e(Lang::t('in_stock')) ?></span>
                        <?php elseif ((int) $p['stock'] > 0): ?>
                            <span class="stock-badge stock-low"><?= View::e(Lang::t('low_stock')) ?>: <?= (int) $p['stock'] ?></span>
                        <?php else: ?>
                            <span class="stock-badge stock-out"><?= View::e(Lang::t('out_of_stock')) ?></span>
                        <?php endif; ?>
                        <?php if ((int) $p['stock'] > 0 && $canShop): ?>
                            <form method="post" action="/cart/add" class="actions mt-2">
                                <?= $csrfField ?>
                                <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                                <input type="hidden" name="qty" value="1">
                                <button type="submit" class="btn btn-primary btn-block btn-sm"><?= View::e(Lang::t('add_to_cart')) ?></button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
        <nav class="pagination">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <?php $url = ($currentCat !== null ? '/category/' . View::e($currentCat['slug']) : '/products') . '?page=' . $i; ?>
                <a href="<?= View::e($url) ?>" class="<?= $i === $page ? 'current' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
