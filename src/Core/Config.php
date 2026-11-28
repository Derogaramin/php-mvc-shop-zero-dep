<?php

declare(strict_types=1);

/**
 * Loader تنظیمات محیطی از فایل .env (پارسر ساده، بدون کتابخانه).
 *
 * @package Bazarche\Core
 * @version 0.1.0
 * @security-level core
 */
final class Config
{
    private static array $cache = [];

    public static function load(string $envFile): void
    {
        if (!is_file($envFile)) {
            return;
        }
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (!str_contains($line, '=')) {
                continue;
            }
            [$k, $v] = explode('=', $line, 2);
            $k = trim($k);
            $v = trim($v);
            // حذف کوتیشن‌های اطراف مقدار
            if (strlen($v) >= 2 && ($v[0] === '"' || $v[0] === "'") && $v[strlen($v) - 1] === $v[0]) {
                $v = substr($v, 1, -1);
            }
            putenv("{$k}={$v}");
            $_ENV[$k] = $v;
            self::$cache[$k] = $v;
        }
    }

    public static function get(string $key, string $default = ''): string
    {
        $v = getenv($key);
        return ($v === false || $v === '') ? $default : $v;
    }

    public static function getInt(string $key, int $default = 0): int
    {
        $v = getenv($key);
        if ($v === false || $v === '') {
            return $default;
        }
        $i = filter_var($v, FILTER_VALIDATE_INT);
        return $i === false ? $default : $i;
    }
}
