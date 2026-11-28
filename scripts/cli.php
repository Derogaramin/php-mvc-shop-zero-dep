#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * CLI ابزار Shop — فرمان‌های مدیریتی رایج.
 *
 * استفاده:
 *   php scripts/cli.php <command> [args]
 *
 * فرمان‌ها:
 *   create-admin <name> <email> <password>   ساخت کاربر admin
 *   create-customer <name> <email> <password> ساخت کاربر customer
 *   list-orders [--status=<s>]               لیست سفارش‌ها
 *   list-products                            لیست محصولات
 *   list-users                               لیست کاربران
 *   stats                                    آمار سریع فروشگاه
 *   migrate                                  اجرای migrations
 *   seed                                     اجرای seed
 *   help                                     نمایش راهنما
 *
 * @package Shop\Scripts
 * @version 0.2.0
 * @security-level core
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This script can only be run from CLI.\n");
    exit(1);
}

$dispatch = false;
require __DIR__ . '/../config/bootstrap.php';

/** @var Database $db */
global $db;

$argv = $_SERVER['argv'] ?? [];
$command = $argv[1] ?? 'help';
$args = array_slice($argv, 2);

function usage(): void
{
    echo "Shop CLI — admin commands\n\n";
    echo "Usage: php scripts/cli.php <command> [args]\n\n";
    echo "Commands:\n";
    echo "  create-admin <name> <email> <password>      Create an admin user (Argon2id)\n";
    echo "  create-customer <name> <email> <password>  Create a customer user\n";
    echo "  list-orders [--status=pending|paid|...]    List orders with optional status filter\n";
    echo "  list-products                              List all products\n";
    echo "  list-users                                 List all users\n";
    echo "  stats                                      Show store statistics\n";
    echo "  maintenance-on                             Enable maintenance mode (write storage/maintenance.flag)\n";
    echo "  maintenance-off                            Disable maintenance mode\n";
    echo "  help                                       Show this help\n";
}

switch ($command) {
    case 'create-admin':
    case 'create-customer':
        if (count($args) < 3) {
            fwrite(STDERR, "Usage: cli.php {$command} <name> <email> <password>\n");
            exit(1);
        }
        [$name, $email, $password] = $args;
        $role = $command === 'create-admin' ? 'admin' : 'customer';
        $existing = $db->queryOne('SELECT id FROM users WHERE email = ?', [$email]);
        if ($existing !== null) {
            fwrite(STDERR, "Error: email {$email} already exists\n");
            exit(1);
        }
        $hash = password_hash($password, PASSWORD_ARGON2ID);
        $now = date('c');
        $db->execute(
            "INSERT INTO users (name, email, password_hash, role, is_active, created_at, updated_at)
             VALUES (?, ?, ?, ?, 1, ?, ?)",
            [$name, $email, $hash, $role, $now, $now]
        );
        $id = (int) $db->lastInsertId();
        echo "Created {$role} user: {$email} (#{$id})\n";
        break;

    case 'list-orders':
        $statusFilter = null;
        foreach ($args as $a) {
            if (str_starts_with($a, '--status=')) {
                $statusFilter = substr($a, 9);
            }
        }
        if ($statusFilter !== null) {
            $orders = $db->query(
                "SELECT o.id, o.tracking_no, o.status, o.total, o.created_at, u.email AS customer_email
                 FROM orders o JOIN users u ON u.id = o.user_id
                 WHERE o.status = ? ORDER BY o.created_at DESC LIMIT 50",
                [$statusFilter]
            );
        } else {
            $orders = $db->query(
                "SELECT o.id, o.tracking_no, o.status, o.total, o.created_at, u.email AS customer_email
                 FROM orders o JOIN users u ON u.id = o.user_id
                 ORDER BY o.created_at DESC LIMIT 50"
            );
        }
        if ($orders === []) {
            echo "No orders found.\n";
            break;
        }
        printf("%-5s %-22s %-10s %-12s %-25s %s\n", 'ID', 'Tracking', 'Status', 'Total (Toman)', 'Created', 'Customer');
        foreach ($orders as $o) {
            printf("%-5d %-22s %-10s %-12s %-25s %s\n",
                (int) $o['id'],
                $o['tracking_no'],
                $o['status'],
                number_format((int) $o['total'] / 10, 0, '.', ','),
                $o['created_at'],
                $o['customer_email']
            );
        }
        break;

    case 'list-products':
        $products = $db->query(
            "SELECT p.id, p.slug, p.title_fa, p.price_irr, p.stock, c.slug AS category_slug
             FROM products p LEFT JOIN categories c ON c.id = p.category_id
             ORDER BY p.id DESC LIMIT 100"
        );
        if ($products === []) {
            echo "No products found.\n";
            break;
        }
        printf("%-3s %-30s %-40s %-12s %-5s %s\n", 'ID', 'Slug', 'Title (fa)', 'Price (Toman)', 'Stock', 'Category');
        foreach ($products as $p) {
            printf("%-3d %-30s %-40s %-12s %-5d %s\n",
                (int) $p['id'],
                $p['slug'],
                mb_substr((string) $p['title_fa'], 0, 38),
                number_format((int) $p['price_irr'] / 10, 0, '.', ','),
                (int) $p['stock'],
                $p['category_slug'] ?? '-'
            );
        }
        break;

    case 'list-users':
        $users = $db->query("SELECT id, name, email, role, created_at FROM users ORDER BY id DESC LIMIT 100");
        if ($users === []) {
            echo "No users found.\n";
            break;
        }
        printf("%-3s %-25s %-30s %-10s %s\n", 'ID', 'Name', 'Email', 'Role', 'Created');
        foreach ($users as $u) {
            printf("%-3d %-25s %-30s %-10s %s\n",
                (int) $u['id'],
                mb_substr((string) $u['name'], 0, 23),
                $u['email'],
                $u['role'],
                $u['created_at']
            );
        }
        break;

    case 'stats':
        $userCount = (int) $db->scalar("SELECT COUNT(*) FROM users");
        $productCount = (int) $db->scalar("SELECT COUNT(*) FROM products WHERE is_active = 1");
        $orderCount = (int) $db->scalar("SELECT COUNT(*) FROM orders");
        $paidRevenue = (int) $db->scalar("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status IN ('paid','shipped','delivered')");
        $pendingCount = (int) $db->scalar("SELECT COUNT(*) FROM orders WHERE status = 'pending'");
        $couponCount = (int) $db->scalar("SELECT COUNT(*) FROM coupons WHERE is_active = 1");
        $reviewCount = (int) $db->scalar("SELECT COUNT(*) FROM reviews WHERE is_approved = 1");
        $newsCount = (int) $db->scalar("SELECT COUNT(*) FROM newsletter_subscribers");
        echo "=== Shop Statistics ===\n";
        echo "  Users:                  {$userCount}\n";
        echo "  Active products:        {$productCount}\n";
        echo "  Total orders:           {$orderCount}\n";
        echo "  Pending orders:         {$pendingCount}\n";
        echo "  Revenue (paid+shipped): " . number_format($paidRevenue / 10, 0, '.', ',') . " Toman\n";
        echo "  Active coupons:         {$couponCount}\n";
        echo "  Approved reviews:       {$reviewCount}\n";
        echo "  Newsletter subscribers: {$newsCount}\n";
        break;

    case 'maintenance-on':
        $flagFile = dirname(__DIR__) . '/storage/maintenance.flag';
        file_put_contents($flagFile, date('c'));
        echo "Maintenance mode ENABLED. Storefront will show maintenance page.\n";
        echo "Disable with: php scripts/cli.php maintenance-off\n";
        break;

    case 'maintenance-off':
        $flagFile = dirname(__DIR__) . '/storage/maintenance.flag';
        if (is_file($flagFile)) {
            unlink($flagFile);
            echo "Maintenance mode DISABLED. Store is live.\n";
        } else {
            echo "Maintenance mode was not enabled.\n";
        }
        break;

    case 'help':
    case '--help':
    case '-h':
    default:
        usage();
        break;
}

exit(0);
