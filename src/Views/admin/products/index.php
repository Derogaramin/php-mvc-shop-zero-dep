<?php
use Bazarche\Core\Lang;
use Bazarche\Core\View;
/** @var array $products */
?>
<div class="flex-between mb-4">
    <h2 class="section-title" style="margin:0"><?= View::e(Lang::t('products')) ?></h2>
    <a href="/admin/products/new" class="btn btn-primary">+ <?= View::e(Lang::t('new_product')) ?></a>
</div>
<table class="table">
    <thead>
        <tr>
            <th><?= View::e(Lang::t('image')) ?></th>
            <th><?= View::e(Lang::t('title')) ?></th>
            <th><?= View::e(Lang::t('category')) ?></th>
            <th><?= View::e(Lang::t('price')) ?></th>
            <th><?= View::e(Lang::t('stock')) ?></th>
            <th><?= View::e(Lang::t('actions')) ?></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($products as $p): ?>
            <tr>
                <td><img src="<?= View::e($p['image_url']) ?>" alt="" style="width:48px;height:48px;object-fit:cover;border-radius:6px"></td>
                <td><strong><?= View::e($p['title_' . Lang::current()] ?? $p['title_fa']) ?></strong></td>
                <td><?= View::e($p['category_name_fa'] ?? '—') ?></td>
                <td><?= Lang::money((int) $p['price_irr']) ?></td>
                <td><?= (int) $p['stock'] ?></td>
                <td>
                    <a href="/admin/products/<?= (int) $p['id'] ?>/edit" class="btn btn-secondary btn-sm"><?= View::e(Lang::t('edit')) ?></a>
                    <form method="post" action="/admin/products/<?= (int) $p['id'] ?>/delete" style="display:inline">
                        <?= $csrfField ?>
                        <button type="submit" class="btn btn-danger btn-sm" data-confirm="<?= View::e(Lang::t('confirm_delete')) ?>">×</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
