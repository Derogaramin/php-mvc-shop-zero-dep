<?php

declare(strict_types=1);

/**
 * Migration 0003 — جدول products.
 *
 * @return array{sqlite: string, mysql: string}
 * @package Bazarche\Migrations
 * @version 0.1.0
 */
return [
    'sqlite' => <<<'SQL'
CREATE TABLE products (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL,
    slug TEXT NOT NULL UNIQUE,
    title_fa TEXT NOT NULL,
    title_en TEXT NOT NULL,
    description_fa TEXT,
    description_en TEXT,
    price_irr INTEGER NOT NULL,
    stock INTEGER NOT NULL DEFAULT 0,
    image_url TEXT,
    featured INTEGER NOT NULL DEFAULT 0,
    is_active INTEGER NOT NULL DEFAULT 1,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
)
SQL,
    'mysql' => <<<'SQL'
CREATE TABLE products (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id BIGINT UNSIGNED NOT NULL,
    slug VARCHAR(160) NOT NULL UNIQUE,
    title_fa VARCHAR(200) NOT NULL,
    title_en VARCHAR(200) NOT NULL,
    description_fa TEXT NULL,
    description_en TEXT NULL,
    price_irr BIGINT NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    image_url VARCHAR(500) NULL,
    featured TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    INDEX idx_products_category (category_id),
    INDEX idx_products_featured (featured),
    INDEX idx_products_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
];
