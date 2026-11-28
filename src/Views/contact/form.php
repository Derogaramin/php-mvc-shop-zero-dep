<?php
/** @var array $__data */
?>
<section class="section">
    <div class="auth-wrap" style="max-width:600px">
        <h1 class="section-title" style="margin:0 0 16px"><?= View::e(Lang::t('contact')) ?></h1>
        <div class="auth-card">
            <form method="post" action="/contact">
                <?= $csrfField ?>
                <div class="form-group">
                    <label><?= View::e(Lang::t('name')) ?></label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label><?= View::e(Lang::t('email')) ?></label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label><?= View::e(Lang::t('subject')) ?></label>
                    <input type="text" name="subject" class="form-control" required>
                </div>
                <div class="form-group">
                    <label><?= View::e(Lang::t('message')) ?></label>
                    <textarea name="message" class="form-control" required rows="6" minlength="10"></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-block"><?= View::e(Lang::t('send_message')) ?></button>
            </form>
        </div>
    </div>
</section>
