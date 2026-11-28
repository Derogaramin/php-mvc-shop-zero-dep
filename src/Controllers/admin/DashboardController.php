<?php

declare(strict_types=1);

namespace Bazarche\Controllers\admin;

use Bazarche\Models\Category;
use Bazarche\Models\Order;
use Bazarche\Models\Product;
use Bazarche\Models\User;
use BaseController;
use Database;
use Lang;
use Logger;
use View;

/**
 * داشبورد مدیریت — KPIها + آخرین سفارش‌ها + محصولات کم‌موجودی.
 *
 * @package Bazarche\Controllers\admin
 * @version 0.1.0
 * @security-level core
 */
final class DashboardController extends BaseController
{
    public function index(): void
    {
        $orderModel = new Order($this->db);
        $productModel = new Product($this->db);
        $categoryModel = new Category($this->db);
        $userModel = new User($this->db);

        $stats = $orderModel->statsForAdmin();
        $recentOrders = $this->db->query(
            "SELECT o.*, u.name AS customer_name
             FROM orders o JOIN users u ON u.id = o.user_id
             ORDER BY o.created_at DESC LIMIT 5"
        );
        $lowStock = $this->db->query(
            "SELECT * FROM products WHERE stock < 5 AND is_active = 1 ORDER BY stock ASC LIMIT 5"
        );

        $this->renderAdmin('admin/dashboard', [
            'stats'        => $stats,
            'recentOrders' => $recentOrders,
            'lowStock'     => $lowStock,
            'productCount' => $productModel->count(),
            'categoryCount'=> $categoryModel->count(),
            'userCount'    => $userModel->count(),
            'pageTitle'    => Lang::t('dashboard') . ' — ' . Lang::t('admin_panel'),
            'activeNav'    => 'dashboard',
        ]);
    }
}
