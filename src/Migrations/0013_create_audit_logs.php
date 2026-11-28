<?php

declare(strict_types=1);

/**
 * Migration 0013 — جدول audit_logs (لاگ فعالیت مدیران).
 *
 * @return array{sqlite: string, mysql: string}
 * @package Shop\Migrations
 * @version 0.2.0
 */
return [
    'sqlite' => <<<'SQL'
CREATE TABLE audit_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    actor_id INTEGER,
    actor_name TEXT NOT NULL,
    action TEXT NOT NULL,
    resource TEXT NOT NULL,
    context TEXT,
    ip TEXT,
    created_at TEXT NOT NULL
)
SQL,
    'mysql' => <<<'SQL'
CREATE TABLE audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_id BIGINT UNSIGNED NULL,
    actor_name VARCHAR(120) NOT NULL,
    action VARCHAR(60) NOT NULL,
    resource VARCHAR(120) NOT NULL,
    context JSON NULL,
    ip VARCHAR(45) NULL,
    created_at DATETIME NOT NULL,
    INDEX idx_audit_actor (actor_id),
    INDEX idx_audit_action (action),
    INDEX idx_audit_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
];
