<?php

declare(strict_types=1);

/**
 * Helper محصولات اخیراً مشاهده‌شده — ذخیره در session.
 * آخرین ۱۰ محصول مشاهده‌شده توسط کاربر را نگه‌می‌دارد (recent-first، بدون تکرار).
 *
 * @package Shop\Core
 * @version 0.2.0
 * @security-level core
 */
final class RecentlyViewed
{
    private const LIMIT = 10;

    public static function record(int $productId): void
    {
        SecureSession::start();
        $items = $_SESSION['recently_viewed'] ?? [];
        // حذف موارد تکراری
        $items = array_values(array_filter($items, static fn ($id): bool => (int) $id !== $productId));
        // افزودن به ابتدا
        array_unshift($items, $productId);
        // محدود کردن به LIMIT
        $_SESSION['recently_viewed'] = array_slice(array_map('intval', $items), 0, self::LIMIT);
    }

    /** @return array<int, int> product_id ها به ترتیب recent-first */
    public static function items(): array
    {
        SecureSession::start();
        return array_values(array_map('intval', $_SESSION['recently_viewed'] ?? []));
    }

    /** @param Database $db برای بارگذاری اطلاعات محصولات از DB */
    public static function products(Database $db, ?int $excludeId = null): array
    {
        $items = self::items();
        if ($excludeId !== null) {
            $items = array_values(array_filter($items, static fn ($id): bool => $id !== $excludeId));
        }
        if ($items === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($items), '?'));
        $rows = $db->query(
            "SELECT id, slug, title_fa, title_en, price_irr, image_url
             FROM products WHERE id IN ({$placeholders}) AND is_active = 1",
            $items
        );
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
