<?php

declare(strict_types=1);

namespace Bazarche\Models;

use BaseModel;
use Database;

/**
 * مدل PasswordReset — توکن‌های یک‌بارمصرف بازیابی رمز.
 *
 * @package Bazarche\Models
 * @version 0.1.0
 * @security-level security
 */
final class PasswordReset extends BaseModel
{
    protected string $table = 'password_resets';

    public function __construct(Database $db)
    {
        parent::__construct($db);
    }

    /** تولید توکن + ذخیره hash آن (sha256). توکن خام به کاربر نمایش داده می‌شود. */
    public function issue(int $userId): string
    {
        // توکن خام 32 بایت هگز
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $expires = date('c', time() + 900); // 15 دقیقه
        $this->db->execute(
            "INSERT INTO password_resets (user_id, token_hash, expires_at, created_at)
             VALUES (?, ?, ?, ?)",
            [$userId, $hash, $expires, date('c')]
        );
        return $token;
    }

    /** @return array{ok: bool, user_id: int|null} */
    public function consume(string $token): array
    {
        $hash = hash('sha256', $token);
        $row = $this->db->queryOne(
            "SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL LIMIT 1",
            [$hash]
        );
        if ($row === null) {
            return ['ok' => false, 'user_id' => null];
        }
        if (strtotime((string) $row['expires_at']) < time()) {
            return ['ok' => false, 'user_id' => null];
        }
        $this->db->execute(
            "UPDATE password_resets SET used_at = ? WHERE id = ?",
            [date('c'), (int) $row['id']]
        );
        return ['ok' => true, 'user_id' => (int) $row['user_id']];
    }
}
