<?php

declare(strict_types=1);

/**
 * Helper سبد خرید — ذخیره در session با کلید product_id => qty.
 * subtotal از DB خوانده می‌شود تا قیمت همیشه به‌روز باشد.
 *
 * @package Bazarche\Core
 * @version 0.1.0
 * @security-level core
 */
final class Cart
{
    /** @return array<int, array{product_id:int, qty:int}> */
    public static function items(): array
    {
        SecureSession::start();
        $raw = $_SESSION['cart'] ?? [];
        $out = [];
        foreach ($raw as $pid => $qty) {
            $out[] = ['product_id' => (int) $pid, 'qty' => (int) $qty];
        }
        return $out;
    }

    public static function add(int $productId, int $qty = 1): void
    {
        SecureSession::start();
        $current = $_SESSION['cart'][$productId] ?? 0;
        $_SESSION['cart'][$productId] = $current + $qty;
    }

    public static function update(int $productId, int $qty): void
    {
        SecureSession::start();
        if ($qty <= 0) {
            unset($_SESSION['cart'][$productId]);
            return;
        }
        $_SESSION['cart'][$productId] = $qty;
    }

    public static function remove(int $productId): void
    {
        SecureSession::start();
        unset($_SESSION['cart'][$productId]);
    }

    public static function clear(): void
    {
        SecureSession::start();
        unset($_SESSION['cart']);
    }

    public static function count(): int
    {
        $sum = 0;
        foreach (self::items() as $item) {
            $sum += $item['qty'];
        }
        return $sum;
    }

    /** جمع کل تعداد اقلام متمایز (نه مجموع qty). */
    public static function distinctCount(): int
    {
        return count(self::items());
    }

    /** @param Database $db برای خواندن قیمت واقعی محصولات */
    public static function subtotalIrr(Database $db): int
    {
        $items = self::items();
        if ($items === []) {
            return 0;
        }
        $ids = array_column($items, 'product_id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $rows = $db->query(
            "SELECT id, price_irr FROM products WHERE id IN ({$placeholders})",
            $ids
        );
        $priceById = [];
        foreach ($rows as $row) {
            $priceById[(int) $row['id']] = (int) $row['price_irr'];
        }
        $subtotal = 0;
        foreach ($items as $item) {
            $price = $priceById[$item['product_id']] ?? 0;
            $subtotal += $price * $item['qty'];
        }
        return $subtotal;
    }
}
