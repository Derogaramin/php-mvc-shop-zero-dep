<?php
/** @var array{product:?array, related:array, categories:array} $__data */
if (empty($product)) {
    echo '<div class="empty-state"><div class="icon">🔍</div><p>' . View::e(Lang::t('no_products')) . '</p></div>';
    return;
}
$lang = Lang::current();
$title = $product['title_' . $lang] ?? $product['title_fa'];
$desc  = $product['description_' . $lang] ?? $product['description_fa'];
$stock = (int) $product['stock'];
?>
<section class="section">
    <a href="/products" class="btn btn-secondary btn-sm mb-4"><?= View::e(Lang::t('back')) ?></a>
    <div class="product-detail">
        <div class="product-gallery">
            <img src="<?= View::e($product['image_url']) ?>" alt="<?= View::e($title) ?>">
        </div>
        <div class="product-info">
            <h1><?= View::e($title) ?></h1>
            <div class="meta">
                <a href="/category/<?= View::e($product['category_slug'] ?? '') ?>"><?= View::e($product['category_name_' . $lang] ?? $product['category_name_fa'] ?? '') ?></a>
            </div>
            <div class="price"><?= Lang::money((int) $product['price_irr']) ?></div>
            <div class="mb-4">
                <?php if ($stock > 5): ?>
                    <span class="stock-badge stock-in"><?= View::e(Lang::t('in_stock')) ?>: <?= View::e((string) $stock) ?></span>
                <?php elseif ($stock > 0): ?>
                    <span class="stock-badge stock-low"><?= View::e(Lang::t('low_stock')) ?>: <?= View::e((string) $stock) ?></span>
                <?php else: ?>
                    <span class="stock-badge stock-out"><?= View::e(Lang::t('out_of_stock')) ?></span>
                <?php endif; ?>
            </div>
            <?php if ($stock > 0): ?>
                <form method="post" action="/cart/add" class="form-row">
                    <?= $csrfField ?>
                    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                    <div class="form-group" style="margin:0">
                        <label><?= View::e(Lang::t('quantity')) ?></label>
                        <input type="number" name="qty" value="1" min="1" max="<?= View::e((string) $stock) ?>" class="form-control qty-input">
                    </div>
                    <div class="form-group" style="margin:0;align-self:flex-end">
                        <button type="submit" class="btn btn-primary btn-lg"><?= View::e(Lang::t('add_to_cart')) ?></button>
                    </div>
                </form>
            <?php endif; ?>

            <h3 class="section-title mt-4" style="margin-top:24px"><?= View::e(Lang::t('description')) ?></h3>
            <p><?= View::e($desc) ?></p>
        </div>
    </div>

    <?php if (!empty($related)): ?>
        <h2 class="section-title" style="margin-top:32px"><?= View::e(Lang::t('related_products')) ?></h2>
        <div class="product-grid">
            <?php foreach ($related as $p): ?>
                <article class="product-card">
                    <a href="/product/<?= View::e($p['slug']) ?>" class="thumb">
                        <img src="<?= View::e($p['image_url']) ?>" alt="<?= View::e($p['title_' . $lang] ?? $p['title_fa']) ?>" loading="lazy">
                    </a>
                    <div class="body">
                        <a href="/product/<?= View::e($p['slug']) ?>" class="title"><?= View::e($p['title_' . $lang] ?? $p['title_fa']) ?></a>
                        <div class="price"><?= Lang::money((int) $p['price_irr']) ?></div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
