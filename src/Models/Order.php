<?php

declare(strict_types=1);

namespace Bazarche\Models;

use BaseModel;
use Database;

/**
 * مدل Order — سفارش با آیتم‌ها، تسویه، کوپن.
 *
 * @package Bazarche\Models
 * @version 0.1.0
 * @security-level data
 */
final class Order extends BaseModel
{
    protected string $table = 'orders';

    public function __construct(Database $db)
    {
        parent::__construct($db);
    }

    public function findByTracking(string $trackingNo): ?array
    {
        return $this->db->queryOne(
            "SELECT * FROM orders WHERE tracking_no = ? LIMIT 1",
            [$trackingNo]
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function items(int $orderId): array
    {
        return $this->db->query(
            "SELECT oi.*, p.slug AS product_slug
             FROM order_items oi
             JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id = ?
             ORDER BY oi.id",
            [$orderId]
        );
    }

    public function forUser(int $userId): array
    {
        return $this->db->query(
            "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC",
            [$userId]
        );
    }

    public function forAdmin(string $statusFilter = ''): array
    {
        if ($statusFilter === '' || $statusFilter === 'all') {
            return $this->db->query(
                "SELECT o.*, u.name AS customer_name, u.email AS customer_email
                 FROM orders o JOIN users u ON u.id = o.user_id
                 ORDER BY o.created_at DESC"
            );
        }
        return $this->db->query(
            "SELECT o.*, u.name AS customer_name, u.email AS customer_email
             FROM orders o JOIN users u ON u.id = o.user_id
             WHERE o.status = ?
             ORDER BY o.created_at DESC",
            [$statusFilter]
        );
    }

    public function findWithCustomer(int $id): ?array
    {
        return $this->db->queryOne(
            "SELECT o.*, u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone
             FROM orders o JOIN users u ON u.id = o.user_id
             WHERE o.id = ? LIMIT 1",
            [$id]
        );
    }

    /**
     * ثبت سفارش اتمیک در تراکنش — تمام آیتم‌ها، تخفیف، مالیات، حمل، موجودی.
     *
     * @param array<int, array{product_id:int, qty:int, title:string, price_irr:int}> $items
     * @param array{subtotal:int, discount:int, tax:int, shipping:int, total:int} $totals
     */
    public function place(int $userId, ?int $addressId, ?int $couponId, array $items, array $totals): int
    {
        return $this->db->transaction(function (Database $db) use ($userId, $addressId, $couponId, $items, $totals): int {
            $tracking = $this->generateTrackingNo($db);
            $now = date('c');
            $db->execute(
                "INSERT INTO orders
                  (user_id, tracking_no, status, subtotal, discount, tax, shipping, total,
                   address_id, coupon_id, created_at, updated_at)
                 VALUES (?, ?, 'pending', ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $userId, $tracking,
                    $totals['subtotal'], $totals['discount'], $totals['tax'], $totals['shipping'], $totals['total'],
                    $addressId, $couponId, $now, $now,
                ]
            );
            $orderId = (int) $db->lastInsertId();

            foreach ($items as $item) {
                $db->execute(
                    "INSERT INTO order_items (order_id, product_id, title_snapshot, price_snapshot, qty)
                     VALUES (?, ?, ?, ?, ?)",
                    [
                        $orderId,
                        $item['product_id'],
                        $item['title'],
                        $item['price_irr'],
                        $item['qty'],
                    ]
                );
                // کاهش موجودی اتمیک
                $ok = $db->execute(
                    "UPDATE products SET stock = stock - ?, updated_at = ? WHERE id = ? AND stock >= ?",
                    [$item['qty'], $now, $item['product_id'], $item['qty']]
                );
                if ($ok === 0) {
                    throw new RuntimeException("Insufficient stock for product #{$item['product_id']}");
                }
            }

            // اگر کوپن استفاده شده، ثبت یک‌بارمصرف
            if ($couponId !== null) {
                $db->execute(
                    "INSERT INTO coupon_usages (coupon_id, order_id, used_at) VALUES (?, ?, ?)",
                    [$couponId, $orderId, $now]
                );
                $db->execute(
                    "UPDATE coupons SET used_count = used_count + 1 WHERE id = ?",
                    [$couponId]
                );
            }

            return $orderId;
        });
    }

    public function markPaid(int $orderId, string $gatewayRef, int $amount): void
    {
        $this->db->transaction(function (Database $db) use ($orderId, $gatewayRef, $amount): void {
            $now = date('c');
            // سفارش را به paid ببر (تنها اگر pending بود — idempotent)
            $db->execute(
                "UPDATE orders SET status = 'paid', updated_at = ? WHERE id = ? AND status = 'pending'",
                [$now, $orderId]
            );
            // رکورد پرداخت اضافه کن یا به‌روزرسانی کن (idempotent)
            $existing = $db->queryOne("SELECT id FROM payments WHERE order_id = ?", [$orderId]);
            if ($existing === null) {
                $db->execute(
                    "INSERT INTO payments (order_id, gateway_ref, amount, status, callback_verified_at, created_at)
                     VALUES (?, ?, ?, 'paid', ?, ?)",
                    [$orderId, $gatewayRef, $amount, $now, $now]
                );
            } else {
                $db->execute(
                    "UPDATE payments SET status = 'paid', callback_verified_at = ? WHERE order_id = ?",
                    [$now, $orderId]
                );
            }
        });
    }

    public function updateStatus(int $orderId, string $status): int
    {
        if (!in_array($status, ['pending', 'paid', 'shipped', 'delivered', 'cancelled'], true)) {
            return 0;
        }
        return $this->db->execute(
            "UPDATE orders SET status = ?, updated_at = ? WHERE id = ?",
            [$status, date('c'), $orderId]
        );
    }

    public function statsForAdmin(): array
    {
        $today = date('Y-m-d');
        $ordersToday = (int) $this->db->scalar(
            "SELECT COUNT(*) FROM orders WHERE DATE(created_at) = ?",
            [$today]
        );
        $revenueToday = (int) $this->db->scalar(
            "SELECT COALESCE(SUM(total), 0) FROM orders WHERE status IN ('paid','shipped','delivered') AND DATE(created_at) = ?",
            [$today]
        );
        $pendingOrders = (int) $this->db->scalar(
            "SELECT COUNT(*) FROM orders WHERE status = 'pending'"
        );
        $totalRevenue = (int) $this->db->scalar(
            "SELECT COALESCE(SUM(total), 0) FROM orders WHERE status IN ('paid','shipped','delivered')"
        );
        return [
            'orders_today'   => $ordersToday,
            'revenue_today'  => $revenueToday,
            'pending_orders' => $pendingOrders,
            'total_revenue'  => $totalRevenue,
        ];
    }

    private function generateTrackingNo(Database $db): string
    {
        $prefix = 'BZ-' . date('Ymd') . '-';
        $count = (int) $db->scalar("SELECT COUNT(*) FROM orders WHERE tracking_no LIKE ?", [$prefix . '%']);
        return $prefix . str_pad((string) ($count + 1), 5, '0', STR_PAD_LEFT);
    }
}
