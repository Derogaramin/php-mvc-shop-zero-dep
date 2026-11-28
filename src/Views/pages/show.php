<?php
/** @var array $page */
/** @var array $__data */
$lang = Lang::current();
$title = $page['title_' . $lang] ?? $page['title_fa'];
$content = $page['content_' . $lang] ?? $page['content_fa'];
?>
<section class="section">
    <div class="auth-wrap" style="max-width:760px">
        <h1 class="section-title" style="margin:0 0 16px"><?= View::e($title) ?></h1>
        <div class="cart-summary" style="position:static;padding:32px">
            <div style="line-height:1.8;white-space:pre-wrap"><?= View::e($content) ?></div>
        </div>
        <div class="mt-4">
            <a href="/" class="btn btn-secondary btn-sm"><?= View::e(Lang::t('back_to_home')) ?></a>
        </div>
    </div>
</section>
