<?php

declare(strict_types=1);

namespace Bazarche\Models;

use BaseModel;
use Database;

/**
 * مدل Address — آدرس‌های ارسال کاربر.
 *
 * @package Bazarche\Models
 * @version 0.1.0
 * @security-level data
 */
final class Address extends BaseModel
{
    protected string $table = 'addresses';

    public function __construct(Database $db)
    {
        parent::__construct($db);
    }

    public function forUser(int $userId): array
    {
        return $this->db->query(
            "SELECT * FROM addresses WHERE user_id = ? ORDER BY id DESC",
            [$userId]
        );
    }

    public function create(int $userId, string $fullName, string $phone, string $line1, string $city, ?string $postalCode): int
    {
        $this->db->execute(
            "INSERT INTO addresses (user_id, full_name, phone, line1, city, postal_code, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)",
            [$userId, $fullName, $phone, $line1, $city, $postalCode, date('c')]
        );
        return (int) $this->db->lastInsertId();
    }
}
