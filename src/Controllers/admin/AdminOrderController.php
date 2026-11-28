<?php

declare(strict_types=1);

namespace Bazarche\Controllers\admin;

use Bazarche\Models\Order;
use BaseController;
use Database;
use Lang;
use Logger;
use Request;
use Response;
use View;

/**
 * مدیریت سفارش‌ها: لیست + جزئیات + تغییر وضعیت.
 *
 * @package Bazarche\Controllers\admin
 * @version 0.1.0
 * @security-level security
 */
final class AdminOrderController extends BaseController
{
    public function index(): void
    {
        $statusFilter = Request::string('status', 'all');
        $orderModel = new Order($this->db);
        $orders = $orderModel->forAdmin($statusFilter);
        $this->renderAdmin('admin/orders/index', [
            'orders'   => $orders,
            'filter'   => $statusFilter,
            'pageTitle'=> Lang::t('orders') . ' — ' . Lang::t('admin_panel'),
            'activeNav'=> 'orders',
        ]);
    }

    public function show(int $id): void
    {
        $orderModel = new Order($this->db);
        $order = $orderModel->findWithCustomer($id);
        if ($order === null) {
            Response::abort(404, 'order not found');
        }
        $items = $orderModel->items($id);
        $this->renderAdmin('admin/orders/show', [
            'order'    => $order,
            'items'    => $items,
            'pageTitle'=> Lang::t('order') . ' #' . $id . ' — ' . Lang::t('admin_panel'),
            'activeNav'=> 'orders',
        ]);
    }

    public function updateStatus(int $id): void
    {
        $status = Request::string('status');
        $orderModel = new Order($this->db);
        $updated = $orderModel->updateStatus($id, $status);
        if ($updated === 0) {
            $this->flash(Lang::t('invalid_status'), 'error');
        } else {
            $this->logger->info('order status changed', ['order_id' => $id, 'status' => $status]);
            $this->flash(Lang::t('order_status_updated'), 'success');
        }
        Response::redirect('/admin/orders/' . $id);
    }
}
