<?php
use Bazarche\Core\Lang;
use Bazarche\Core\View;
/** @var string $token */
?>
<div class="auth-wrap">
    <div class="auth-card">
        <h1><?= View::e(Lang::t('reset_password')) ?></h1>
        <form method="post" action="/reset">
            <?= $csrfField ?>
            <input type="hidden" name="token" value="<?= View::e($token) ?>">
            <div class="form-group">
                <label><?= View::e(Lang::t('password')) ?></label>
                <input type="password" name="password" class="form-control" required minlength="8">
            </div>
            <div class="form-group">
                <label><?= View::e(Lang::t('password_confirm')) ?></label>
                <input type="password" name="password_confirm" class="form-control" required minlength="8">
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-block"><?= View::e(Lang::t('save')) ?></button>
            </div>
        </form>
    </div>
</div>
