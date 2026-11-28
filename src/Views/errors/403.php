<?php
use Bazarche\Core\Lang;
use Bazarche\Core\View;
?>
<div class="error-wrap">
    <div class="code">403</div>
    <h1><?= View::e(Lang::t('403_title')) ?></h1>
    <p><?= View::e(Lang::t('403_body')) ?></p>
    <a href="/" class="btn btn-primary mt-4"><?= View::e(Lang::t('back_to_home')) ?></a>
</div>
