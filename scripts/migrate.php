<?php

declare(strict_types=1);

/**
 * Migration runner — فایل‌های src/Migrations/*.php به ترتیب نام اجرا می‌کند.
 * هر کلاس یک متد up با کلیدهای 'sqlite' و 'mysql' دارد.
 *
 * @package Bazarche\Scripts
 * @version 0.1.0
 * @security-level data
 */

$dispatch = false;
require __DIR__ . '/../config/bootstrap.php';

$migrationFiles = glob(__DIR__ . '/../src/Migrations/*.php');
sort($migrationFiles);

// جدول\Migrations برای پیگیری نسخه اجرا شده
$migrationsTable = match (true) {
    $db->isSqlite() => 'CREATE TABLE IF NOT EXISTS migrations (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL UNIQUE,
        executed_at TEXT NOT NULL
    )',
    $db->isMysql()  => 'CREATE TABLE IF NOT EXISTS migrations (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL UNIQUE,
        executed_at VARCHAR(40) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
    default         => 'CREATE TABLE IF NOT EXISTS migrations (
        id SERIAL PRIMARY KEY,
        name TEXT NOT NULL UNIQUE,
        executed_at TEXT NOT NULL
    )',
};
$db->execute($migrationsTable);

$count = 0;
foreach ($migrationFiles as $file) {
    $name = basename($file, '.php');
    $already = $db->queryOne('SELECT name FROM migrations WHERE name = ?', [$name]);
    if ($already !== null) {
        continue;
    }

    /** @var array{sqlite:string, mysql:string} $sql */
    $sql = require $file;

    $stmt = $db->isMysql() ? $sql['mysql'] : $sql['sqlite'];
    $db->execute($stmt);
    $db->execute('INSERT INTO migrations (name, executed_at) VALUES (?, ?)', [$name, date('c')]);
    echo "  - applied: {$name}\n";
    $count++;
}

if ($count === 0) {
    echo "No new migrations — schema up to date.\n";
} else {
    echo "Applied {$count} migration(s).\n";
}

echo "Driver: " . $db->driver() . "\n";
