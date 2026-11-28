<?php

declare(strict_types=1);

namespace Shop\Controllers\admin;

use BaseController;
use Database;
use Lang;
use Logger;
use View;

/**
 * کنترلر گزارش‌های فروش — نمودار ۷ و ۳۰ روز اخیر + پرفروش‌ترین محصولات.
 *
 * @package Shop\Controllers\admin
 * @version 0.2.0
 * @security-level core
 */
final class AdminReportController extends BaseController
{
    public function index(): void
    {
        // ۷ روز اخیر
        $last7 = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $row = $this->db->queryOne(
                "SELECT COALESCE(SUM(total), 0) AS revenue, COUNT(*) AS cnt
                 FROM orders
                 WHERE DATE(created_at) = ? AND status IN ('paid','shipped','delivered')",
                [$date]
            );
            $last7[] = [
                'date'    => $date,
                'label'   => date('M j', strtotime($date)),
                'revenue' => (int) ($row['revenue'] ?? 0),
                'orders'  => (int) ($row['cnt'] ?? 0),
            ];
        }

        // ۳۰ روز اخیر (خلاصه)
        $since30 = date('Y-m-d', strtotime('-30 days'));
        $summary = $this->db->queryOne(
            "SELECT COUNT(*) AS cnt, COALESCE(SUM(total), 0) AS revenue,
                    COALESCE(AVG(total), 0) AS avg_total
             FROM orders
             WHERE created_at >= ? AND status IN ('paid','shipped','delivered')",
            [$since30]
        );

        // پرفروش‌ترین محصولات (۵ محصول برتر بر اساس qty فروخته‌شده)
        $top = $this->db->query(
            "SELECT oi.product_id, oi.title_snapshot,
                    SUM(oi.qty) AS sold, SUM(oi.qty * oi.price_snapshot) AS revenue
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id
             WHERE o.status IN ('paid','shipped','delivered')
             GROUP BY oi.product_id, oi.title_snapshot
             ORDER BY sold DESC LIMIT 5"
        );

        // بزرگ‌ترین max برای نمودار میله‌ای
        $maxRevenue = 1;
        foreach ($last7 as $d) {
            if ($d['revenue'] > $maxRevenue) {
                $maxRevenue = $d['revenue'];
            }
        }

        $this->renderAdmin('admin/reports/index', [
            'last7'      => $last7,
            'maxRevenue' => $maxRevenue,
            'summary'    => $summary,
            'top'        => $top,
            'pageTitle'  => Lang::t('sales_report') . ' — ' . Lang::t('admin_panel'),
            'activeNav'  => 'reports',
        ]);
    }
}
