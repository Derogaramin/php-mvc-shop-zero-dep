<?php

declare(strict_types=1);

namespace Shop\Models;

use BaseModel;
use Database;

/**
 * مدل Review — نظرات و امتیاز محصولات.
 * تنها مشتریانی که محصول را خریده‌اند می‌توانند نظر ثبت کنند.
 *
 * @package Shop\Models
 * @version 0.2.0
 * @security-level data
 */
final class Review extends BaseModel
{
    protected string $table = 'reviews';

    public function __construct(Database $db)
    {
        parent::__construct($db);
    }

    /** نظرات تأییدشده برای یک محصول (جدیدترین اول). */
    public function forProduct(int $productId): array
    {
        return $this->db->query(
            "SELECT r.*, u.name AS user_name
             FROM reviews r
             JOIN users u ON u.id = r.user_id
             WHERE r.product_id = ? AND r.is_approved = 1
             ORDER BY r.created_at DESC",
            [$productId]
        );
    }

    /** میانگین امتیاز محصول + تعداد نظرات. */
    public function ratingSummary(int $productId): array
    {
        $row = $this->db->queryOne(
            "SELECT COALESCE(AVG(rating), 0) AS avg_rating, COUNT(*) AS count
             FROM reviews WHERE product_id = ? AND is_approved = 1",
            [$productId]
        );
        return [
            'avg'   => round((float) ($row['avg_rating'] ?? 0), 1),
            'count' => (int) ($row['count'] ?? 0),
        ];
    }

    public function findUserReview(int $productId, int $userId): ?array
    {
        return $this->db->queryOne(
            "SELECT * FROM reviews WHERE product_id = ? AND user_id = ? LIMIT 1",
            [$productId, $userId]
        );
    }

    /** آیا کاربر این محصول را (در سفارش پرداخت‌شده) خریده است؟ */
    public function userPurchasedProduct(int $userId, int $productId): bool
    {
        $row = $this->db->queryOne(
            "SELECT COUNT(*) AS cnt
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id
             WHERE o.user_id = ? AND oi.product_id = ?
               AND o.status IN ('paid','shipped','delivered')",
            [$userId, $productId]
        );
        return ((int) ($row['cnt'] ?? 0)) > 0;
    }

    public function create(int $productId, int $userId, int $rating, string $comment): int
    {
        $this->db->execute(
            "INSERT INTO reviews (product_id, user_id, rating, comment, is_approved, created_at)
             VALUES (?, ?, ?, ?, 1, ?)",
            [$productId, $userId, $rating, $comment, date('c')]
        );
        return (int) $this->db->lastInsertId();
    }
}
