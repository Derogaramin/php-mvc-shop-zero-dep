<?php

declare(strict_types=1);

/**
 * Migration 0014 — گسترش نقش‌های کاربری.
 * SQLite: فقط بررسی وجود ستون role (TEXT قبلا همه مقادیر را می‌پذیرد).
 * MySQL: تغییر enum به شامل super_admin/admin/accountant/staff/customer.
 *
 * @return array{sqlite: string, mysql: string}
 * @package Shop\Migrations
 * @version 0.3.0
 */
return [
    'sqlite' => <<<'SQL'
-- SQLite: ستون role از نوع TEXT است و همه مقادیر را می‌پذیرد. نیازی به تغییر نیست.
-- این migration فقط برای ثبت در جدول migrations است.
CREATE TABLE IF NOT EXISTS role_migration_marker (id INTEGER PRIMARY KEY, applied_at TEXT)
SQL,
    'mysql' => <<<'SQL'
ALTER TABLE users
  MODIFY COLUMN role ENUM('super_admin','admin','accountant','staff','customer') NOT NULL DEFAULT 'customer'
SQL,
];
