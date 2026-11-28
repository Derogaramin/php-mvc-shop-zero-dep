<?php
/** @var array $pages */
?>
<div class="flex-between mb-4">
    <h2 class="section-title" style="margin:0"><?= View::e(Lang::t('pages')) ?></h2>
    <a href="/admin/pages/new" class="btn btn-primary">+ <?= View::e(Lang::t('new_page')) ?></a>
</div>
<table class="table">
    <thead>
        <tr>
            <th><?= View::e(Lang::t('id')) ?></th>
            <th>Slug</th>
            <th><?= View::e(Lang::t('title')) ?> (FA)</th>
            <th><?= View::e(Lang::t('title')) ?> (EN)</th>
            <th><?= View::e(Lang::t('created_at')) ?></th>
            <th>URL</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($pages)): ?>
            <tr><td colspan="6" class="text-center text-muted"><?= View::e(Lang::t('no_data')) ?></td></tr>
        <?php else: foreach ($pages as $p): ?>
            <tr>
                <td><?= (int) $p['id'] ?></td>
                <td><code><?= View::e($p['slug']) ?></code></td>
                <td><?= View::e($p['title_fa']) ?></td>
                <td><?= View::e($p['title_en']) ?></td>
                <td><?= View::e($p['created_at']) ?></td>
                <td><a href="/page/<?= View::e($p['slug']) ?>" target="_blank">/page/<?= View::e($p['slug']) ?></a></td>
            </tr>
        <?php endforeach; endif; ?>
    </tbody>
</table>
