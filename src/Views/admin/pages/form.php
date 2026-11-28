<?php
/** @var ?array $page */
?>
<h2 class="section-title" style="margin-top:0"><?= View::e(Lang::t('new_page')) ?></h2>
<form method="post" action="/admin/pages">
    <?= $csrfField ?>
    <div class="form-row">
        <div class="form-group">
            <label><?= View::e(Lang::t('title')) ?> (FA)</label>
            <input type="text" name="title_fa" class="form-control" required>
        </div>
        <div class="form-group">
            <label><?= View::e(Lang::t('title')) ?> (EN)</label>
            <input type="text" name="title_en" class="form-control" required>
        </div>
    </div>
    <div class="form-group">
        <label>Slug</label>
        <input type="text" name="slug" class="form-control" required placeholder="about, faq, terms, ...">
    </div>
    <div class="form-row">
        <div class="form-group">
            <label><?= View::e(Lang::t('description')) ?> (FA)</label>
            <textarea name="content_fa" class="form-control" rows="8" required></textarea>
        </div>
        <div class="form-group">
            <label><?= View::e(Lang::t('description')) ?> (EN)</label>
            <textarea name="content_en" class="form-control" rows="8" required></textarea>
        </div>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= View::e(Lang::t('save')) ?></button>
        <a href="/admin/pages" class="btn btn-secondary"><?= View::e(Lang::t('cancel')) ?></a>
    </div>
</form>
