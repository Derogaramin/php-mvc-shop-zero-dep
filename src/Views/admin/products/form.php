<?php
use Bazarche\Core\Lang;
use Bazarche\Core\View;
/** @var array|null $product */
/** @var array $categories */
$isEdit = $product !== null;
?>
<h2 class="section-title" style="margin-top:0"><?= $isEdit ? View::e(Lang::t('edit_product')) : View::e(Lang::t('new_product')) ?></h2>
<form method="post" action="<?= $isEdit ? '/admin/products/' . (int) $product['id'] : '/admin/products' ?>">
    <?= $csrfField ?>
    <div class="form-row">
        <div class="form-group">
            <label><?= View::e(Lang::t('title')) ?> (FA)</label>
            <input type="text" name="title_fa" value="<?= View::e($product['title_fa'] ?? '') ?>" class="form-control" required>
        </div>
        <div class="form-group">
            <label><?= View::e(Lang::t('title')) ?> (EN)</label>
            <input type="text" name="title_en" value="<?= View::e($product['title_en'] ?? '') ?>" class="form-control" required>
        </div>
    </div>
    <div class="form-row">
        <div class="form-group">
            <label>Slug</label>
            <input type="text" name="slug" value="<?= View::e($product['slug'] ?? '') ?>" class="form-control" required>
        </div>
        <div class="form-group">
            <label><?= View::e(Lang::t('category')) ?></label>
            <select name="category_id" class="form-control" required>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= ($product !== null && (int) $product['category_id'] === (int) $c['id']) ? 'selected' : '' ?>>
                        <?= View::e($c['name_' . Lang::current()] ?? $c['name_fa']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="form-row">
        <div class="form-group">
            <label><?= View::e(Lang::t('price')) ?> (IRR)</label>
            <input type="number" name="price_irr" value="<?= View::e($product['price_irr'] ?? '0') ?>" class="form-control" required min="100">
        </div>
        <div class="form-group">
            <label><?= View::e(Lang::t('stock')) ?></label>
            <input type="number" name="stock" value="<?= View::e($product['stock'] ?? '0') ?>" class="form-control" min="0">
        </div>
    </div>
    <div class="form-group">
        <label>Image URL</label>
        <input type="url" name="image_url" value="<?= View::e($product['image_url'] ?? '') ?>" class="form-control">
    </div>
    <div class="form-row">
        <div class="form-group">
            <label><?= View::e(Lang::t('description')) ?> (FA)</label>
            <textarea name="description_fa" class="form-control"><?= View::e($product['description_fa'] ?? '') ?></textarea>
        </div>
        <div class="form-group">
            <label><?= View::e(Lang::t('description')) ?> (EN)</label>
            <textarea name="description_en" class="form-control"><?= View::e($product['description_en'] ?? '') ?></textarea>
        </div>
    </div>
    <div class="form-group">
        <label>
            <input type="checkbox" name="featured" value="1" <?= ($product !== null && (int) $product['featured'] === 1) ? 'checked' : '' ?>>
            <?= View::e(Lang::t('featured')) ?>
        </label>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= View::e(Lang::t('save')) ?></button>
        <a href="/admin/products" class="btn btn-secondary"><?= View::e(Lang::t('cancel')) ?></a>
    </div>
</form>
