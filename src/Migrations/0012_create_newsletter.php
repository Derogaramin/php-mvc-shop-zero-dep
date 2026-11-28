<?php

declare(strict_types=1);

/**
 * Migration 0012 — جدول newsletter_subscribers (اشتراک خبرنامه).
 *
 * @return array{sqlite: string, mysql: string}
 * @package Shop\Migrations
 * @version 0.2.0
 */
return [
    'sqlite' => <<<'SQL'
CREATE TABLE newsletter_subscribers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL UNIQUE,
    confirm_token TEXT,
    is_confirmed INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL
)
SQL,
    'mysql' => <<<'SQL'
CREATE TABLE newsletter_subscribers (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    confirm_token VARCHAR(64) NULL,
    is_confirmed TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
];
