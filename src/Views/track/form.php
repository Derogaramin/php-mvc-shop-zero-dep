<?php
/** @var array $__data */
?>
<section class="section">
    <div class="auth-wrap" style="max-width:600px">
        <h1 class="section-title" style="margin:0 0 16px"><?= View::e(Lang::t('track_order')) ?></h1>
        <div class="auth-card">
            <p class="sub" style="margin-bottom:16px"><?= View::e(Lang::t('enter_tracking_no')) ?></p>
            <form method="post" action="/track">
                <?= $csrfField ?>
                <div class="form-group">
                    <input type="text" name="tracking_no" class="form-control" placeholder="BZ-YYYYMMDD-NNNNN" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block"><?= View::e(Lang::t('track_order')) ?></button>
            </form>
        </div>
    </div>
</section>
