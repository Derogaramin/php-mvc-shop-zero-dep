<?php

declare(strict_types=1);

namespace Shop\Models;

use BaseModel;
use Database;

/**
 * مدل AuditLog — لاگ فعالیت مدیران.
 *
 * @package Shop\Models
 * @version 0.2.0
 * @security-level security
 */
final class AuditLog extends BaseModel
{
    protected string $table = 'audit_logs';

    public function __construct(Database $db)
    {
        parent::__construct($db);
    }

    /**
     * ثبت یک رویداد.
     * @param array<string, mixed> $context داده‌های اضافی (JSON ذخیره می‌شوند)
     */
    public static function record(Database $db, int $actorId, string $actorName, string $action, string $resource, array $context = []): void
    {
        $db->execute(
            "INSERT INTO audit_logs (actor_id, actor_name, action, resource, context, ip, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)",
            [
                $actorId,
                $actorName,
                $action,
                $resource,
                json_encode($context, JSON_UNESCAPED_UNICODE) ?: '{}',
                $_SERVER['REMOTE_ADDR'] ?? 'CLI',
                date('c'),
            ]
        );
    }

    /** آخرین n رویداد (جدیدترین اول). */
    public function recent(int $limit = 100): array
    {
        return $this->db->query(
            "SELECT * FROM audit_logs ORDER BY created_at DESC, id DESC LIMIT ?",
            [$limit]
        );
    }
}
