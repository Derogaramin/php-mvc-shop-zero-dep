<?php

declare(strict_types=1);

namespace Bazarche\Models;

use BaseModel;
use Database;

/**
 * مدل Category.
 *
 * @package Bazarche\Models
 * @version 0.1.0
 * @security-level data
 */
final class Category extends BaseModel
{
    protected string $table = 'categories';

    public function __construct(Database $db)
    {
        parent::__construct($db);
    }

    public function allWithCounts(): array
    {
        return $this->db->query(
            "SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.is_active = 1) AS product_count
             FROM categories c ORDER BY c.sort_order ASC, c.id ASC"
        );
    }

    public function findBySlug(string $slug): ?array
    {
        return $this->db->queryOne(
            "SELECT * FROM categories WHERE slug = ? LIMIT 1",
            [$slug]
        );
    }

    public function create(string $slug, string $nameFa, string $nameEn, ?int $parentId = null, int $sort = 0): int
    {
        $this->db->execute(
            "INSERT INTO categories (parent_id, slug, name_fa, name_en, sort_order, created_at)
             VALUES (?, ?, ?, ?, ?, ?)",
            [$parentId, $slug, $nameFa, $nameEn, $sort, date('c')]
        );
        return (int) $this->db->lastInsertId();
    }
}
