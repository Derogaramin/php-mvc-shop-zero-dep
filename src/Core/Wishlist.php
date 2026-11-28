<?php

declare(strict_types=1);

/**
 * Helper لیست علاقه‌مندی‌ها — ذخیره در session با کلید product_id.
 * علاقه‌مندی‌ها مختص کاربر واردشده هستند؛ اگر کاربر logout کند، پاک می‌شوند.
 *
 * @package Shop\Core
 * @version 0.2.0
 * @security-level core
 */
final class Wishlist
{
    /** @return array<int, int> لیست product_id ها به ترتیب recent-first */
    public static function items(): array
    {
        SecureSession::start();
        $items = $_SESSION['wishlist'] ?? [];
        return array_values(array_reverse(array_map('intval', $items)));
    }

    public static function has(int $productId): bool
    {
        SecureSession::start();
        return in_array($productId, $_SESSION['wishlist'] ?? [], true);
    }

    public static function add(int $productId): void
    {
        SecureSession::start();
        if (!isset($_SESSION['wishlist'])) {
            $_SESSION['wishlist'] = [];
        }
        if (!in_array($productId, $_SESSION['wishlist'], true)) {
            $_SESSION['wishlist'][] = $productId;
        }
    }

    public static function remove(int $productId): void
    {
        SecureSession::start();
        $_SESSION['wishlist'] = array_values(
            array_filter($_SESSION['wishlist'] ?? [], static fn ($id): bool => (int) $id !== $productId)
        );
    }

    public static function count(): int
    {
        return count(self::items());
    }

    public static function clear(): void
    {
        SecureSession::start();
        unset($_SESSION['wishlist']);
    }

    /** @param Database $db برای بارگذاری اطلاعات محصولات از DB */
    public static function products(Database $db): array
    {
        $items = self::items();
        if ($items === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($items), '?'));
        $rows = $db->query(
            "SELECT id, slug, title_fa, title_en, price_irr, stock, image_url, is_active
             FROM products WHERE id IN ({$placeholders}) AND is_active = 1",
            $items
        );
        // مرتب‌سازی بر اساس ترتیب wishlist
        $byId = [];
        foreach ($rows as $r) {
            $byId[(int) $r['id']] = $r;
        }
        $out = [];
        foreach ($items as $id) {
            if (isset($byId[$id])) {
                $out[] = $byId[$id];
            }
        }
        return $out;
    }
}
