<?php
use Bazarche\Core\Lang;
use Bazarche\Core\View;
use Bazarche\Core\Auth;
/** @var array $user */
?>
<section class="section">
    <h2 class="section-title"><?= View::e(Lang::t('account')) ?></h2>
    <div class="row">
        <div class="col" style="max-width:420px">
            <div class="cart-summary" style="position:static">
                <h3><?= View::e(Lang::t('profile')) ?></h3>
                <form method="post" action="/account">
                    <?= $csrfField ?>
                    <div class="form-group">
                        <label><?= View::e(Lang::t('name')) ?></label>
                        <input type="text" name="name" value="<?= View::e($user['name']) ?>" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label><?= View::e(Lang::t('email')) ?></label>
                        <input type="email" value="<?= View::e($user['email']) ?>" class="form-control" disabled>
                    </div>
                    <div class="form-group">
                        <label><?= View::e(Lang::t('phone')) ?></label>
                        <input type="text" name="phone" value="<?= View::e($user['phone'] ?? '') ?>" class="form-control">
                    </div>
                    <div class="form-group">
                        <label><?= View::e(Lang::t('role')) ?></label>
                        <input type="text" value="<?= View::e(Lang::t($user['role'])) ?>" class="form-control" disabled>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block"><?= View::e(Lang::t('save')) ?></button>
                </form>
            </div>
        </div>
        <div class="col">
            <h3><?= View::e(Lang::t('my_orders')) ?></h3>
            <a href="/account/orders" class="btn btn-secondary"><?= View::e(Lang::t('my_orders')) ?> →</a>
        </div>
    </div>
</section>
