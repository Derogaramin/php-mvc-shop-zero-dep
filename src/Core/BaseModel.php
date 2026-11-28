<?php

declare(strict_types=1);

/**
 * مدل پایه — کپسوله‌سازی کوئری‌های تکراری روی یک جدول.
 * مدل‌های فرعی فقط $table و $pk را تنظیم می‌کنند.
 *
 * @package Bazarche\Core
 * @version 0.1.0
 * @security-level data
 */
abstract class BaseModel
{
    protected Database $db;
    protected string $table = '';
    protected string $pk = 'id';

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function table(): string { return $this->table; }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->queryOne(
            "SELECT * FROM {$this->table} WHERE {$this->pk} = ? LIMIT 1",
            [$id]
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function all(int $limit = 100, int $offset = 0): array
    {
        return $this->db->query(
            "SELECT * FROM {$this->table} ORDER BY {$this->pk} DESC LIMIT ? OFFSET ?",
            [$limit, $offset]
        );
    }

    /** @return array<string, mixed>|null */
    public function findBy(string $column, mixed $value): ?array
    {
        return $this->db->queryOne(
            "SELECT * FROM {$this->table} WHERE {$column} = ? LIMIT 1",
            [$value]
        );
    }

    public function delete(int $id): int
    {
        return $this->db->execute(
            "DELETE FROM {$this->table} WHERE {$this->pk} = ?",
            [$id]
        );
    }

    public function count(): int
    {
        $v = $this->db->scalar("SELECT COUNT(*) AS c FROM {$this->table}");
        return (int) $v;
    }
}
