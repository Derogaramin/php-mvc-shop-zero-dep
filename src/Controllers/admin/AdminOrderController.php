<?php

declare(strict_types=1);

namespace Shop\Controllers\admin;

use Auth;
use Shop\Models\Order;
use Shop\Models\AuditLog;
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
 * @package Shop\Controllers\admin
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
            $user = Auth::user();
            AuditLog::record($this->db, (int) ($user['id'] ?? 0), (string) ($user['name'] ?? 'admin'), 'order.status', "order:{$id} -> {$status}", ['order_id' => $id, 'status' => $status]);
            $this->logger->info('order status changed', ['order_id' => $id, 'status' => $status]);
            $this->flash(Lang::t('order_status_updated'), 'success');
        }
        Response::redirect('/admin/orders/' . $id);
    }

    public function invoice(int $id): void
    {
        $orderModel = new Order($this->db);
        $order = $orderModel->findWithCustomer($id);
        if ($order === null) {
            Response::abort(404, 'order not found');
        }
        $items = $orderModel->items($id);
        // فاکتور مستقل از layout اصلی — یک صفحه قابل چاپ
        $html = $this->view->render('admin/orders/invoice', [
            'order'      => $order,
            'items'      => $items,
            'csrfField'  => Csrf::field(),
            'currentUser' => Auth::user(),
        ]);
        Response::html($html);
    }

    public function refund(int $id): void
    {
        $orderModel = new Order($this->db);
        $updated = $orderModel->updateStatus($id, 'cancelled');
        $user = Auth::user();
        AuditLog::record($this->db, (int) ($user['id'] ?? 0), (string) ($user['name'] ?? 'admin'), 'order.refund', "order:{$id}", ['order_id' => $id]);
        $this->logger->info('order refunded', ['order_id' => $id, 'admin' => $user['id'] ?? 0]);
        $this->flash($updated > 0 ? Lang::t('order_status_updated') : Lang::t('invalid_status'), $updated > 0 ? 'success' : 'error');
        Response::redirect('/admin/orders/' . $id);
    }
}
