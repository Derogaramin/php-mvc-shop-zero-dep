<?php
use Bazarche\Core\Lang;
use Bazarche\Core\View;
/** @var array{next:string} $__data */
?>
<div class="auth-wrap">
    <div class="auth-card">
        <h1><?= View::e(Lang::t('login')) ?></h1>
        <p class="sub"><?= View::e(Lang::t('store_name')) ?></p>
        <form method="post" action="/login">
            <?= $csrfField ?>
            <input type="hidden" name="next" value="<?= View::e($next) ?>">
            <div class="form-group">
                <label><?= View::e(Lang::t('email')) ?></label>
                <input type="email" name="email" class="form-control" required autofocus>
            </div>
            <div class="form-group">
                <label><?= View::e(Lang::t('password')) ?></label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-block"><?= View::e(Lang::t('login')) ?></button>
            </div>
        </form>
        <div class="auth-links">
            <a href="/forgot"><?= View::e(Lang::t('forgot_password')) ?></a> ·
            <a href="/register"><?= View::e(Lang::t('register')) ?></a>
        </div>
    </div>
</div>
