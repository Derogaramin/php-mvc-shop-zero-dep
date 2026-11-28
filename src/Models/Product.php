<?php

declare(strict_types=1);

namespace Bazarche\Models;

use BaseModel;
use Database;

/**
 * مدل Product — کوئری‌های کاتالوگ.
 *
 * @package Bazarche\Models
 * @version 0.1.0
 * @security-level data
 */
final class Product extends BaseModel
{
    protected string $table = 'products';

    public function __construct(Database $db)
    {
        parent::__construct($db);
    }

    /** محصولات ویترین (featured + active) — محدود به count. */
    public function featured(int $limit = 8): array
    {
        return $this->db->query(
            "SELECT * FROM products WHERE featured = 1 AND is_active = 1
             ORDER BY created_at DESC LIMIT ?",
            [$limit]
        );
    }

    /** آخرین محصولات فعال. */
    public function latest(int $limit = 12): array
    {
        return $this->db->query(
            "SELECT * FROM products WHERE is_active = 1
             ORDER BY created_at DESC LIMIT ?",
            [$limit]
        );
    }

    /** لیست صفحه‌بندی‌شده با فیلتر دسته اختیاری. */
    public function paginate(int $page = 1, int $perPage = 12, ?int $categoryId = null): array
    {
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;
        if ($categoryId === null) {
            return $this->db->query(
                "SELECT * FROM products WHERE is_active = 1
                 ORDER BY created_at DESC LIMIT ? OFFSET ?",
                [$perPage, $offset]
            );
        }
        return $this->db->query(
            "SELECT * FROM products WHERE is_active = 1 AND category_id = ?
             ORDER BY created_at DESC LIMIT ? OFFSET ?",
            [$categoryId, $perPage, $offset]
        );
    }

    public function countActive(?int $categoryId = null): int
    {
        if ($categoryId === null) {
            return (int) $this->db->scalar("SELECT COUNT(*) FROM products WHERE is_active = 1");
        }
        return (int) $this->db->scalar(
            "SELECT COUNT(*) FROM products WHERE is_active = 1 AND category_id = ?",
            [$categoryId]
        );
    }

    public function findBySlug(string $slug): ?array
    {
        return $this->db->queryOne(
            "SELECT p.*, c.slug AS category_slug, c.name_fa AS category_name_fa, c.name_en AS category_name_en
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE p.slug = ? LIMIT 1",
            [$slug]
        );
    }

    /** جستجوی ساده LIKE روی title/description (هر دو زبان). */
    public function search(string $q, int $limit = 30): array
    {
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
        return $this->db->query(
            "SELECT * FROM products
             WHERE is_active = 1
               AND (title_fa LIKE ? ESCAPE '\\' OR title_en LIKE ? ESCAPE '\\'
                    OR description_fa LIKE ? ESCAPE '\\' OR description_en LIKE ? ESCAPE '\\')
             ORDER BY created_at DESC LIMIT ?",
            [$like, $like, $like, $like, $limit]
        );
    }

    /** کاهش موجودی به‌صورت اتمیک — فقط اگر موجودی کافی باشد. */
    public function decrementStock(int $productId, int $qty): bool
    {
        $affected = $this->db->execute(
            "UPDATE products SET stock = stock - ?, updated_at = ?
             WHERE id = ? AND stock >= ?",
            [$qty, date('c'), $productId, $qty]
        );
        return $affected > 0;
    }

    public function create(array $data): int
    {
        $now = date('c');
        $this->db->execute(
            "INSERT INTO products
              (category_id, slug, title_fa, title_en, description_fa, description_en,
               price_irr, stock, image_url, featured, is_active, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                (int) $data['category_id'],
                $data['slug'],
                $data['title_fa'],
                $data['title_en'],
                $data['description_fa'] ?? '',
                $data['description_en'] ?? '',
                (int) $data['price_irr'],
                (int) ($data['stock'] ?? 0),
                $data['image_url'] ?? '',
                !empty($data['featured']) ? 1 : 0,
                1,
                $now, $now,
            ]
        );
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): int
    {
        return $this->db->execute(
            "UPDATE products SET
              category_id = ?, slug = ?, title_fa = ?, title_en = ?,
              description_fa = ?, description_en = ?,
              price_irr = ?, stock = ?, image_url = ?, featured = ?, updated_at = ?
             WHERE id = ?",
            [
                (int) $data['category_id'],
                $data['slug'],
                $data['title_fa'],
                $data['title_en'],
                $data['description_fa'] ?? '',
                $data['description_en'] ?? '',
                (int) $data['price_irr'],
                (int) $data['stock'],
                $data['image_url'] ?? '',
                !empty($data['featured']) ? 1 : 0,
                date('c'),
                $id,
            ]
        );
    }
}
