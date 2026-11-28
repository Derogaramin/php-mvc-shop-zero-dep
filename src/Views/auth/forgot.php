<?php
use Bazarche\Core\Lang;
use Bazarche\Core\View;
?>
<div class="auth-wrap">
    <div class="auth-card">
        <h1><?= View::e(Lang::t('forgot_password')) ?></h1>
        <p class="sub"><?= View::e(Lang::t('store_name')) ?></p>
        <form method="post" action="/forgot">
            <?= $csrfField ?>
            <div class="form-group">
                <label><?= View::e(Lang::t('email')) ?></label>
                <input type="email" name="email" class="form-control" required autofocus>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-block"><?= View::e(Lang::t('reset_password')) ?></button>
            </div>
        </form>
        <div class="auth-links">
            <a href="/login"><?= View::e(Lang::t('login')) ?></a>
        </div>
    </div>
</div>
