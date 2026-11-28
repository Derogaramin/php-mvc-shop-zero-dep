<?php

declare(strict_types=1);

namespace Shop\Models;

use BaseModel;
use Database;

/**
 * مدل ContactMessage — پیام‌های فرم تماس.
 *
 * @package Shop\Models
 * @version 0.3.0
 * @security-level data
 */
final class ContactMessage extends BaseModel
{
    protected string $table = 'contact_messages';

    public function __construct(Database $db)
    {
        parent::__construct($db);
    }

    public function create(string $name, string $email, string $subject, string $message): int
    {
        $this->db->execute(
            "INSERT INTO contact_messages (name, email, subject, message, is_read, created_at)
             VALUES (?, ?, ?, ?, 0, ?)",
            [$name, $email, $subject, $message, date('c')]
        );
        return (int) $this->db->lastInsertId();
    }

    public function allRecent(int $limit = 50): array
    {
        return $this->db->query(
            "SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT ?",
            [$limit]
        );
    }

    public function markRead(int $id): int
    {
        return $this->db->execute(
            "UPDATE contact_messages SET is_read = 1 WHERE id = ?",
            [$id]
        );
    }

    public function unreadCount(): int
    {
        return (int) $this->db->scalar("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0");
    }
}
