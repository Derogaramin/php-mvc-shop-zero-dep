<?php
use Bazarche\Core\Lang;
use Bazarche\Core\View;
/** @var string $reason */
?>
<section class="section">
    <div class="auth-wrap" style="max-width:540px">
        <div class="auth-card text-center">
            <div style="font-size:48px;margin-bottom:8px">❌</div>
            <h1 style="color:var(--danger)"><?= View::e(Lang::t('payment_failed')) ?></h1>
            <p class="sub"><?= View::e($reason) ?></p>
            <a href="/" class="btn btn-secondary mt-4"><?= View::e(Lang::t('back_to_home')) ?></a>
        </div>
    </div>
</section>
