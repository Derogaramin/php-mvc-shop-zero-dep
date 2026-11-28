<?php
use Bazarche\Core\Lang;
use Bazarche\Core\View;
/** @var array{q:string, products:array, categories:array} $__data */
?>
<section class="section">
    <h2 class="section-title"><?= View::e(Lang::t('search_results_for', ['q' => $q])) ?></h2>
    <?php if (empty($products)): ?>
        <div class="empty-state">
            <div class="icon">🔍</div>
            <p><?= View::e(Lang::t('no_results', ['q' => $q])) ?></p>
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
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
