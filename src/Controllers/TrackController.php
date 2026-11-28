<?php

declare(strict_types=1);

namespace Shop\Controllers;

use BaseController;
use Database;
use Lang;
use Logger;
use Request;
use Response;
use Shop\Models\Order;
use View;

/**
 * کنترلر رهگیری سفارش — صفحه عمومی برای پیگیری با tracking number.
 *
 * @package Shop\Controllers
 * @version 0.3.0
 * @security-level core
 */
final class TrackController extends BaseController
{
    public function form(): void
    {
        $this->render('track/form', [
            'pageTitle' => Lang::t('track_order') . ' — ' . Lang::t('store_name'),
            'activeNav' => 'track',
        ]);
    }

    public function search(): void
    {
        $trackingNo = Request::string('tracking_no');
        $order = null;
        $items = [];
        $error = null;

        if ($trackingNo === '') {
            $error = Lang::t('enter_tracking_no');
        } else {
            $orderModel = new Order($this->db);
            $order = $orderModel->findByTracking($trackingNo);
            if ($order === null) {
                $error = Lang::t('order_not_found');
            } else {
                $items = $orderModel->items((int) $order['id']);
            }
        }

        $this->render('track/result', [
            'trackingNo' => $trackingNo,
            'order'      => $order,
            'items'      => $items,
            'error'      => $error,
            'pageTitle'  => Lang::t('track_order') . ' — ' . Lang::t('store_name'),
            'activeNav'  => 'track',
        ]);
    }
}
