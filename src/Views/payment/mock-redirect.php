<?php
use Bazarche\Core\Lang;
use Bazarche\Core\View;
/** @var array{orderId:int, amount:int, sig:string} $__data */
?>
<section class="section">
    <div class="auth-wrap" style="max-width:540px">
        <div class="auth-card text-center">
            <h1>🏦 <?= View::e(Lang::t('payment_gateway')) ?></h1>
            <p class="sub">Mock Bank Gateway — Bazarche Demo</p>
            <div style="margin:24px 0;font-size:14px;color:var(--text-muted)">
                <div><?= View::e(Lang::t('order_number')) ?>: <strong>#<?= (int) $orderId ?></strong></div>
                <div><?= View::e(Lang::t('total')) ?>: <strong style="color:var(--accent)"><?= Lang::money($amount) ?></strong></div>
            </div>
            <form method="post" action="/payment/mock-pay">
                <?= $csrfField ?>
                <input type="hidden" name="order_id" value="<?= (int) $orderId ?>">
                <input type="hidden" name="amount" value="<?= (int) $amount ?>">
                <input type="hidden" name="sig" value="<?= View::e($sig) ?>">
                <button type="submit" class="btn btn-primary btn-block btn-lg"><?= View::e(Lang::t('pay_now')) ?> →</button>
            </form>
            <p class="text-muted mt-4" style="font-size:12px">
                This is a mock gateway. No real payment will be processed.
            </p>
        </div>
    </div>
</section>
