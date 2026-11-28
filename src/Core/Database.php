<?php

declare(strict_types=1);

/**
 * Wrapper امن PDO با تشخیص Dialect (SQLite/MySQL/PostgreSQL).
 *
 * قواعد SPEC: همه کوئری‌ها Prepared Statement؛ هرگز الحاق رشته.
 *
 * @package Bazarche\Core
 * @version 0.1.0
 * @security-level data
 */
final class Database
{
    private PDO $pdo;
    private string $driver;

    /**
     * @param string $dsn مثال: 'sqlite:storage/database.sqlite' یا 'mysql:host=...;dbname=...;charset=utf8mb4'
     */
    public function __construct(string $dsn, string $user = '', string $pass = '', array $options = [])
    {
        $defaults = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        $this->pdo = new PDO($dsn, $user, $pass, $options + $defaults);
        $this->driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    }

    public function driver(): string { return $this->driver; }
    public function isSqlite(): bool { return $this->driver === 'sqlite'; }
    public function isMysql(): bool  { return str_contains($this->driver, 'mysql'); }
    public function isPgsql(): bool  { return $this->driver === 'pgsql'; }

    /** @return string last insert id */
    public function lastInsertId(): string
    {
        return (string) $this->pdo->lastInsertId();
    }

    /**
     * SELECT از پیش‌آماده — همیشه آرایه پارامتر، هرگز الحاق رشته.
     *
     * @param array<string|int, mixed> $params
     * @return array<int, array<string, mixed>>
     */
    public function query(string $sql, array $params = []): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** @return array<string, mixed>|null یک سطر یا null */
    public function queryOne(string $sql, array $params = []): ?array
    {
        $rows = $this->query($sql, $params);
        return $rows[0] ?? null;
    }

    /** @return mixed scalar یا null */
    public function scalar(string $sql, array $params = []): mixed
    {
        $row = $this->queryOne($sql, $params);
        if ($row === null) {
            return null;
        }
        return reset($row) ?: null;
    }

    /**
     * INSERT/UPDATE/DELETE از پیش‌آماده.
     *
     * @param array<string|int, mixed> $params
     * @return int تعداد سطرهای تغییر یافته
     */
    public function execute(string $sql, array $params = []): int
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /**
     * تراکنش با rollback خودکار روی هر Throwable.
     *
     * @template T
     * @param callable(self):T $fn
     * @return T
     */
    public function transaction(callable $fn): mixed
    {
        $this->pdo->beginTransaction();
        try {
            $result = $fn($this);
            $this->pdo->commit();
            return $result;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function pdo(): PDO { return $this->pdo; }
}
