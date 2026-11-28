<?php
/** @var array{product:?array, related:array, categories:array, reviews:array, ratingSummary:array, recentlyViewed:array, inWishlist:bool, canReview:bool} $__data */
if (empty($product)) {
    echo '<div class="empty-state"><div class="icon">🔍</div><p>' . View::e(Lang::t('no_products')) . '</p></div>';
    return;
}
$lang = Lang::current();
$title = $product['title_' . $lang] ?? $product['title_fa'];
$desc  = $product['description_' . $lang] ?? $product['description_fa'];
$stock = (int) $product['stock'];
// فقط مشتریان می‌توانند خرید کنند — نقش‌های مدیریتی دکمه Add to Cart را نمی‌بینند
$canShop = !\Auth::check() || \Auth::isCustomer();
$isStaffBlocked = \Auth::check() && !\Auth::isCustomer();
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
                <?php if ($ratingSummary['count'] > 0): ?>
                    · <span title="<?= View::e(Lang::t('average_rating')) ?>">★ <?= $ratingSummary['avg'] ?> (<?= (int) $ratingSummary['count'] ?>)</span>
                <?php endif; ?>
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
            <?php if ($stock > 0 && $canShop): ?>
                <div class="flex gap-2 mb-4">
                    <form method="post" action="/cart/add" class="form-row" style="flex:1">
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
                    <form method="post" action="/wishlist/add" style="align-self:flex-end">
                        <?= $csrfField ?>
                        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                        <button type="submit" class="btn <?= $inWishlist ? 'btn-danger' : 'btn-secondary' ?> btn-lg" title="<?= View::e(Lang::t('add_to_wishlist')) ?>"><?= $inWishlist ? '♥' : '♡' ?></button>
                    </form>
                </div>
            <?php elseif ($isStaffBlocked): ?>
                <div class="flash flash-warning mb-4"><?= View::e(Lang::t('staff_cannot_shop')) ?></div>
            <?php elseif ($stock <= 0): ?>
                <div class="flash flash-warning mb-4"><?= View::e(Lang::t('out_of_stock')) ?></div>
            <?php endif; ?>

            <h3 class="section-title mt-4" style="margin-top:24px"><?= View::e(Lang::t('description')) ?></h3>
            <p><?= View::e($desc) ?></p>
        </div>
    </div>

    <?php // ----- Reviews section ----- ?>
    <h2 class="section-title" style="margin-top:32px"><?= View::e(Lang::t('reviews')) ?> (<?= (int) $ratingSummary['count'] ?>)</h2>
    <?php if ($ratingSummary['count'] > 0): ?>
        <div class="cart-summary" style="position:static;max-width:300px;margin-bottom:20px">
            <div class="summary-row"><span><?= View::e(Lang::t('average_rating')) ?></span><span>★ <?= $ratingSummary['avg'] ?> / 5</span></div>
            <div class="summary-row"><span><?= View::e(Lang::t('reviews')) ?></span><span><?= (int) $ratingSummary['count'] ?></span></div>
        </div>
    <?php endif; ?>

    <?php if ($canReview): ?>
        <details style="margin-bottom:20px">
            <summary class="btn btn-secondary btn-sm" style="cursor:pointer;display:inline-block"><?= View::e(Lang::t('write_review')) ?></summary>
            <form method="post" action="/product/<?= View::e($product['slug']) ?>/review" style="margin-top:12px">
                <?= $csrfField ?>
                <div class="form-group">
                    <label><?= View::e(Lang::t('your_rating')) ?></label>
                    <select name="rating" class="form-control" required>
                        <option value="5">★★★★★ (5)</option>
                        <option value="4">★★★★ (4)</option>
                        <option value="3">★★★ (3)</option>
                        <option value="2">★★ (2)</option>
                        <option value="1">★ (1)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label><?= View::e(Lang::t('your_review')) ?></label>
                    <textarea name="comment" class="form-control" required minlength="5" maxlength="1000"></textarea>
                </div>
                <button type="submit" class="btn btn-primary"><?= View::e(Lang::t('submit_review')) ?></button>
            </form>
        </details>
    <?php endif; ?>

    <?php if (empty($reviews)): ?>
        <p class="text-muted"><?= View::e(Lang::t('no_reviews')) ?></p>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:12px">
            <?php foreach ($reviews as $r): ?>
                <div class="cart-summary" style="position:static">
                    <div class="flex-between">
                        <strong><?= View::e($r['user_name']) ?></strong>
                        <span style="color:var(--accent)">★ <?= (int) $r['rating'] ?> / 5</span>
                    </div>
                    <p style="margin-top:8px"><?= View::e($r['comment']) ?></p>
                    <small class="text-muted"><?= View::e($r['created_at']) ?></small>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php // ----- Recently viewed ----- ?>
    <?php if (!empty($recentlyViewed)): ?>
        <h2 class="section-title" style="margin-top:32px"><?= View::e(Lang::t('recently_viewed')) ?></h2>
        <div class="product-grid">
            <?php foreach ($recentlyViewed as $p): ?>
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
