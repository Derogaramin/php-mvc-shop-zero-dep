<?php
use Bazarche\Core\Lang;
use Bazarche\Core\View;
/** @var array $order */
/** @var string $gatewayRef */
?>
<section class="section">
    <div class="auth-wrap" style="max-width:540px">
        <div class="auth-card text-center">
            <div style="font-size:48px;margin-bottom:8px">✅</div>
            <h1 style="color:var(--accent-hover)"><?= View::e(Lang::t('payment_success')) ?></h1>
            <p class="sub"><?= View::e(Lang::t('payment_done_msg')) ?></p>
            <div style="margin:20px 0;padding:16px;background:var(--bg);border-radius:8px;font-size:14px">
                <div><?= View::e(Lang::t('order_tracking_no')) ?>: <strong><?= View::e($order['tracking_no']) ?></strong></div>
                <div>Gateway Ref: <strong><?= View::e($gatewayRef) ?></strong></div>
                <div><?= View::e(Lang::t('total')) ?>: <strong style="color:var(--accent)"><?= Lang::money((int) $order['total']) ?></strong></div>
            </div>
            <a href="/" class="btn btn-secondary"><?= View::e(Lang::t('back_to_home')) ?></a>
            <a href="/account/orders" class="btn btn-primary"><?= View::e(Lang::t('view_order')) ?></a>
        </div>
    </div>
</section>
