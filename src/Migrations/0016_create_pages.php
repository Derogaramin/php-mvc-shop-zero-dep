<?php

declare(strict_types=1);

/**
 * Migration 0016 — جدول pages (صفحات استاتیک مثل About, FAQ, Terms).
 *
 * @return array{sqlite: string, mysql: string}
 * @package Shop\Migrations
 * @version 0.3.0
 */
return [
    'sqlite' => <<<'SQL'
CREATE TABLE pages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    slug TEXT NOT NULL UNIQUE,
    title_fa TEXT NOT NULL,
    title_en TEXT NOT NULL,
    content_fa TEXT NOT NULL,
    content_en TEXT NOT NULL,
    is_published INTEGER NOT NULL DEFAULT 1,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL
)
SQL,
    'mysql' => <<<'SQL'
CREATE TABLE pages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(120) NOT NULL UNIQUE,
    title_fa VARCHAR(200) NOT NULL,
    title_en VARCHAR(200) NOT NULL,
    content_fa TEXT NOT NULL,
    content_en TEXT NOT NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
];
