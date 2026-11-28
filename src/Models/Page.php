<?php

declare(strict_types=1);

namespace Shop\Models;

use BaseModel;
use Database;

/**
 * مدل Page — صفحات استاتیک (About, FAQ, Terms, Privacy, ...).
 *
 * @package Shop\Models
 * @version 0.3.0
 * @security-level data
 */
final class Page extends BaseModel
{
    protected string $table = 'pages';

    public function __construct(Database $db)
    {
        parent::__construct($db);
    }

    public function findBySlug(string $slug): ?array
    {
        return $this->db->queryOne(
            "SELECT * FROM pages WHERE slug = ? AND is_published = 1 LIMIT 1",
            [$slug]
        );
    }

    public function allPublished(): array
    {
        return $this->db->query("SELECT * FROM pages WHERE is_published = 1 ORDER BY id");
    }

    public function create(array $data): int
    {
        $now = date('c');
        $this->db->execute(
            "INSERT INTO pages (slug, title_fa, title_en, content_fa, content_en, is_published, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $data['slug'],
                $data['title_fa'],
                $data['title_en'],
                $data['content_fa'],
                $data['content_en'],
                !empty($data['is_published']) ? 1 : 1,
                $now, $now,
            ]
        );
        return (int) $this->db->lastInsertId();
    }
}
