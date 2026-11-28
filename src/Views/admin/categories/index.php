<?php
use Bazarche\Core\Lang;
use Bazarche\Core\View;
/** @var array $categories */
?>
<h2 class="section-title" style="margin-top:0"><?= View::e(Lang::t('categories')) ?></h2>

<div class="row mb-4">
    <div class="col" style="max-width:480px">
        <div class="cart-summary" style="position:static">
            <h3><?= View::e(Lang::t('new_category')) ?></h3>
            <form method="post" action="/admin/categories">
                <?= $csrfField ?>
                <div class="form-row">
                    <div class="form-group">
                        <label>Name (FA)</label>
                        <input type="text" name="name_fa" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Name (EN)</label>
                        <input type="text" name="name_en" class="form-control" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Slug</label>
                        <input type="text" name="slug" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label><?= View::e(Lang::t('sort_order')) ?></label>
                        <input type="number" name="sort_order" value="0" class="form-control" min="0">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary"><?= View::e(Lang::t('create')) ?></button>
            </form>
        </div>
    </div>
    <div class="col">
        <table class="table">
            <thead>
                <tr>
                    <th><?= View::e(Lang::t('id')) ?></th>
                    <th><?= View::e(Lang::t('title')) ?></th>
                    <th>Slug</th>
                    <th><?= View::e(Lang::t('products')) ?></th>
                    <th><?= View::e(Lang::t('actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $c): ?>
                    <tr>
                        <td><?= (int) $c['id'] ?></td>
                        <td><?= View::e($c['name_' . Lang::current()] ?? $c['name_fa']) ?></td>
                        <td><code><?= View::e($c['slug']) ?></code></td>
                        <td><?= (int) $c['product_count'] ?></td>
                        <td>
                            <form method="post" action="/admin/categories/<?= (int) $c['id'] ?>/delete" style="display:inline">
                                <?= $csrfField ?>
                                <button type="submit" class="btn btn-danger btn-sm" data-confirm="<?= View::e(Lang::t('confirm_delete')) ?>">×</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
