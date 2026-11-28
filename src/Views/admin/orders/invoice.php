<?php
/** @var array $order */
/** @var array $items */
/** @var array $__data */
?>
<!DOCTYPE html>
<html lang="<?= View::e(Lang::current()) ?>" dir="<?= View::e(Lang::dir()) ?>">
<head>
    <meta charset="UTF-8">
    <title><?= View::e(Lang::t('invoice')) ?> #<?= (int) $order['id'] ?> — <?= View::e(Lang::t('store_name')) ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        body { background: #fff; }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; }
            .invoice-card { box-shadow: none !important; border: 1px solid #ddd; }
        }
        .invoice-wrap { max-width: 800px; margin: 30px auto; padding: 0 20px; }
        .invoice-card {
            background: #fff; border-radius: 12px; padding: 40px;
            box-shadow: 0 4px 12px rgba(0,0,0,.08);
        }
        .invoice-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 2px solid #10b981; }
        .invoice-brand h1 { color: #10b981; font-size: 28px; margin: 0; }
        .invoice-meta { text-align: end; }
        .invoice-meta .inv-no { font-size: 18px; font-weight: 700; }
        .invoice-meta .date { color: #64748b; font-size: 14px; }
        .invoice-billing { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px; }
        .invoice-billing h3 { font-size: 13px; text-transform: uppercase; color: #64748b; margin-bottom: 8px; }
        .invoice-billing p { margin: 2px 0; font-size: 14px; }
        .invoice-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        .invoice-table th { background: #f8fafc; padding: 12px 14px; text-align: start; font-size: 12px; text-transform: uppercase; color: #64748b; border-bottom: 2px solid #e2e8f0; }
        .invoice-table td { padding: 12px 14px; border-bottom: 1px solid #e2e8f0; font-size: 14px; }
        .invoice-totals { margin-inline-start: auto; max-width: 300px; }
        .invoice-totals .row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px dashed #e2e8f0; font-size: 14px; }
        .invoice-totals .row.total { font-size: 18px; font-weight: 800; border-bottom: none; margin-top: 8px; color: #10b981; }
        .invoice-footer { margin-top: 40px; padding-top: 20px; border-top: 1px solid #e2e8f0; text-align: center; color: #64748b; font-size: 13px; }
    </style>
</head>
<body>
<div class="invoice-wrap">
    <div class="no-print" style="margin-bottom:16px;display:flex;gap:10px">
        <a href="/admin/orders/<?= (int) $order['id'] ?>" class="btn btn-secondary btn-sm"><?= View::e(Lang::t('back')) ?></a>
        <button onclick="window.print()" class="btn btn-primary btn-sm"><?= View::e(Lang::t('print_invoice')) ?></button>
    </div>
    <div class="invoice-card">
        <div class="invoice-header">
            <div class="invoice-brand">
                <h1><?= View::e(Lang::t('store_name')) ?></h1>
                <p style="color:#64748b;font-size:13px;margin:4px 0 0"><?= View::e(Lang::t('tagline')) ?></p>
            </div>
            <div class="invoice-meta">
                <div class="inv-no"><?= View::e(Lang::t('invoice_number')) ?> <?= View::e($order['tracking_no']) ?></div>
                <div class="date"><?= View::e($order['created_at']) ?></div>
                <div style="margin-top:8px">
                    <span class="badge-status badge-<?= View::e($order['status']) ?>"><?= View::e(Lang::t('status_' . $order['status'])) ?></span>
                </div>
            </div>
        </div>

        <div class="invoice-billing">
            <div>
                <h3><?= View::e(Lang::t('bill_to')) ?></h3>
                <p><strong><?= View::e($order['customer_name']) ?></strong></p>
                <p><?= View::e($order['customer_email']) ?></p>
                <p><?= View::e($order['customer_phone'] ?? '') ?></p>
            </div>
            <div>
                <h3><?= View::e(Lang::t('ship_to')) ?></h3>
                <p><?= View::e($order['tracking_no']) ?></p>
                <p style="color:#64748b">Tracking Number</p>
            </div>
        </div>

        <table class="invoice-table">
            <thead>
                <tr>
                    <th><?= View::e(Lang::t('title')) ?></th>
                    <th><?= View::e(Lang::t('price')) ?></th>
                    <th><?= View::e(Lang::t('quantity')) ?></th>
                    <th style="text-align:end"><?= View::e(Lang::t('total')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= View::e($item['title_snapshot']) ?></td>
                        <td><?= Lang::money((int) $item['price_snapshot']) ?></td>
                        <td><?= (int) $item['qty'] ?></td>
                        <td style="text-align:end"><?= Lang::money((int) $item['price_snapshot'] * (int) $item['qty']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="invoice-totals">
            <div class="row"><span><?= View::e(Lang::t('subtotal')) ?></span><span><?= Lang::money((int) $order['subtotal']) ?></span></div>
            <div class="row"><span><?= View::e(Lang::t('discount')) ?></span><span><?= Lang::money((int) $order['discount']) ?></span></div>
            <div class="row"><span><?= View::e(Lang::t('tax')) ?></span><span><?= Lang::money((int) $order['tax']) ?></span></div>
            <div class="row"><span><?= View::e(Lang::t('shipping')) ?></span><span><?= Lang::money((int) $order['shipping']) ?></span></div>
            <div class="row total"><span><?= View::e(Lang::t('total')) ?></span><span><?= Lang::money((int) $order['total']) ?></span></div>
        </div>

        <div class="invoice-footer">
            <?= View::e(Lang::t('thank_you_purchase')) ?> · <?= View::e(Lang::t('store_name')) ?>
        </div>
    </div>
</div>
</body>
</html>
