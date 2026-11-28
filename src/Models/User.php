<?php

declare(strict_types=1);

namespace Shop\Models;

use BaseModel;
use Database;

/**
 * مدل User — احراز هویت، نقش‌ها، پروفایل.
 *
 * @package Shop\Models
 * @version 0.1.0
 * @security-level security
 */
final class User extends BaseModel
{
    protected string $table = 'users';

    public function __construct(Database $db)
    {
        parent::__construct($db);
    }

    public function findByEmail(string $email): ?array
    {
        return $this->db->queryOne(
            "SELECT * FROM users WHERE email = ? LIMIT 1",
            [$email]
        );
    }

    public function create(string $name, string $email, string $passwordPlain, string $role = 'customer', ?string $phone = null): int
    {
        $hash = password_hash($passwordPlain, PASSWORD_ARGON2ID);
        $now = date('c');
        $this->db->execute(
            "INSERT INTO users (name, email, password_hash, role, phone, is_active, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, 1, ?, ?)",
            [$name, $email, $hash, $role, $phone, $now, $now]
        );
        return (int) $this->db->lastInsertId();
    }

    public function verifyPassword(string $email, string $passwordPlain): ?array
    {
        $user = $this->findByEmail($email);
        if ($user === null) {
            return null;
        }
        if (!password_verify($passwordPlain, (string) $user['password_hash'])) {
            return null;
        }
        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_ARGON2ID)) {
            $this->updatePassword((int) $user['id'], $passwordPlain);
        }
        return $user;
    }

    public function updatePassword(int $id, string $passwordPlain): int
    {
        $hash = password_hash($passwordPlain, PASSWORD_ARGON2ID);
        return $this->db->execute(
            "UPDATE users SET password_hash = ?, updated_at = ? WHERE id = ?",
            [$hash, date('c'), $id]
        );
    }

    public function updateProfile(int $id, string $name, ?string $phone): int
    {
        return $this->db->execute(
            "UPDATE users SET name = ?, phone = ?, updated_at = ? WHERE id = ?",
            [$name, $phone, date('c'), $id]
        );
    }

    public function updateRole(int $id, string $role): int
    {
        if (!in_array($role, ['customer', 'staff', 'accountant', 'admin', 'super_admin'], true)) {
            return 0;
        }
        return $this->db->execute(
            "UPDATE users SET role = ?, updated_at = ? WHERE id = ?",
            [$role, date('c'), $id]
        );
    }

    public function admins(): array
    {
        return $this->db->query(
            "SELECT id, name, email, role FROM users WHERE role IN ('admin', 'super_admin') ORDER BY id"
        );
    }

    public function customers(): array
    {
        return $this->db->query(
            "SELECT id, name, email, role, created_at FROM users WHERE role = 'customer' ORDER BY id DESC"
        );
    }

    /** همه کاربران با نقش‌های مدیریتی (staff+). */
    public function staffMembers(): array
    {
        return $this->db->query(
            "SELECT id, name, email, role, phone, created_at FROM users
             WHERE role IN ('staff', 'accountant', 'admin', 'super_admin')
             ORDER BY FIELD(role, 'super_admin', 'admin', 'accountant', 'staff'), id"
        );
    }
}
