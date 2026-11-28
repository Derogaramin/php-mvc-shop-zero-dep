<?php
use Bazarche\Core\Lang;
use Bazarche\Core\View;
?>
<div class="auth-wrap">
    <div class="auth-card">
        <h1><?= View::e(Lang::t('register')) ?></h1>
        <p class="sub"><?= View::e(Lang::t('store_name')) ?></p>
        <form method="post" action="/register">
            <?= $csrfField ?>
            <div class="form-group">
                <label><?= View::e(Lang::t('name')) ?></label>
                <input type="text" name="name" class="form-control" required autofocus>
            </div>
            <div class="form-group">
                <label><?= View::e(Lang::t('email')) ?></label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="form-group">
                <label><?= View::e(Lang::t('phone')) ?></label>
                <input type="text" name="phone" class="form-control">
            </div>
            <div class="form-group">
                <label><?= View::e(Lang::t('password')) ?></label>
                <input type="password" name="password" class="form-control" required minlength="8">
            </div>
            <div class="form-group">
                <label><?= View::e(Lang::t('password_confirm')) ?></label>
                <input type="password" name="password_confirm" class="form-control" required minlength="8">
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-block"><?= View::e(Lang::t('register')) ?></button>
            </div>
        </form>
        <div class="auth-links">
            <a href="/login"><?= View::e(Lang::t('login')) ?></a>
        </div>
    </div>
</div>
