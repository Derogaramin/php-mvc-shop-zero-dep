<?php

declare(strict_types=1);

namespace Shop\Models;

use BaseModel;
use Database;

/**
 * مدل Newsletter — اشتراک خبرنامه.
 *
 * @package Shop\Models
 * @version 0.2.0
 * @security-level data
 */
final class Newsletter extends BaseModel
{
    protected string $table = 'newsletter_subscribers';

    public function __construct(Database $db)
    {
        parent::__construct($db);
    }

    public function findByEmail(string $email): ?array
    {
        return $this->db->queryOne(
            "SELECT * FROM newsletter_subscribers WHERE email = ? LIMIT 1",
            [$email]
        );
    }

    public function create(string $email): int
    {
        $token = bin2hex(random_bytes(16)); // توکن تأیید اشتراک (در production ایمیل می‌شود)
        $this->db->execute(
            "INSERT INTO newsletter_subscribers (email, confirm_token, is_confirmed, created_at)
             VALUES (?, ?, 1, ?)",
            [$email, $token, date('c')]
        );
        return (int) $this->db->lastInsertId();
    }

    public function subscribers(): array
    {
        return $this->db->query("SELECT * FROM newsletter_subscribers ORDER BY created_at DESC");
    }
}
