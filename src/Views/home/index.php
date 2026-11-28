<?php
$canShop = !\Auth::check() || \Auth::isCustomer();
/** @var array{featured:array, latest:array, categories:array} $__data */
?>
<section class="hero">
    <h1><?= View::e(Lang::t('store_name')) ?></h1>
    <p><?= View::e(Lang::t('tagline')) ?></p>
    <a href="/products" class="btn btn-primary btn-lg"><?= View::e(Lang::t('shop_now')) ?></a>
</section>

<?php if (!empty($featured)): ?>
<section class="section">
    <h2 class="section-title"><?= View::e(Lang::t('featured_products')) ?></h2>
    <div class="product-grid">
        <?php foreach ($featured as $p): ?>
            <article class="product-card">
                <a href="/product/<?= View::e($p['slug']) ?>" class="thumb">
                    <img src="<?= View::e($p['image_url']) ?>" alt="<?= View::e($p['title_' . Lang::current()] ?? $p['title_fa']) ?>" loading="lazy">
                </a>
                <div class="body">
                    <a href="/product/<?= View::e($p['slug']) ?>" class="title"><?= View::e($p['title_' . Lang::current()] ?? $p['title_fa']) ?></a>
                    <div class="price"><?= Lang::money((int) $p['price_irr']) ?></div>
                    <?php if ($canShop): ?><form method="post" action="/cart/add" class="actions">
                        <?= $csrfField ?>
                        <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                        <input type="hidden" name="qty" value="1">
                        <button type="submit" class="btn btn-primary btn-block btn-sm"><?= View::e(Lang::t('add_to_cart')) ?></button>
                    </form><?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php if (!empty($categories)): ?>
<section class="section">
    <h2 class="section-title"><?= View::e(Lang::t('browse_categories')) ?></h2>
    <div class="category-tiles">
        <?php foreach ($categories as $cat): ?>
            <a href="/category/<?= View::e($cat['slug']) ?>" class="cat-tile">
                <div style="font-size:24px;font-weight:700"><?= View::e($cat['name_' . Lang::current()] ?? $cat['name_fa']) ?></div>
                <div class="count"><?= (int) $cat['product_count'] ?> <?= View::e(Lang::t('products')) ?></div>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php if (!empty($latest)): ?>
<section class="section">
    <h2 class="section-title"><?= View::e(Lang::t('latest_products')) ?></h2>
    <div class="product-grid">
        <?php foreach ($latest as $p): ?>
            <article class="product-card">
                <a href="/product/<?= View::e($p['slug']) ?>" class="thumb">
                    <img src="<?= View::e($p['image_url']) ?>" alt="<?= View::e($p['title_' . Lang::current()] ?? $p['title_fa']) ?>" loading="lazy">
                </a>
                <div class="body">
                    <a href="/product/<?= View::e($p['slug']) ?>" class="title"><?= View::e($p['title_' . Lang::current()] ?? $p['title_fa']) ?></a>
                    <div class="price"><?= Lang::money((int) $p['price_irr']) ?></div>
                    <?php if ($canShop): ?><form method="post" action="/cart/add" class="actions">
                        <?= $csrfField ?>
                        <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                        <input type="hidden" name="qty" value="1">
                        <button type="submit" class="btn btn-primary btn-block btn-sm"><?= View::e(Lang::t('add_to_cart')) ?></button>
                    </form><?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
