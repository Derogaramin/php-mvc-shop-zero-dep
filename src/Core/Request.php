<?php

declare(strict_types=1);

/**
 * Helper برای دسترسی به داده‌های درخواست (GET/POST/COOKIE/SERVER)
 * با فیلتراسیون اولیه.
 *
 * @package Bazarche\Core
 * @version 0.1.0
 * @security-level core
 */
final class Request
{
    public static function method(): string
    {
        return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    }

    public static function path(): string
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        return '/' . trim($path, '/');
    }

    /** @return array<string, mixed> $_POST پس از trim کلیدهای رشته‌ای */
    public static function post(): array
    {
        $out = [];
        foreach ($_POST as $k => $v) {
            $out[$k] = is_string($v) ? trim($v) : $v;
        }
        return $out;
    }

    /** @return array<string, mixed> $_GET */
    public static function query(): array
    {
        return $_GET;
    }

    public static function string(string $key, string $default = ''): string
    {
        $v = $_POST[$key] ?? $_GET[$key] ?? $default;
        return is_string($v) ? trim($v) : (string) $v;
    }

    public static function int(string $key, int $default = 0): int
    {
        $v = $_POST[$key] ?? $_GET[$key] ?? $default;
        $i = filter_var($v, FILTER_VALIDATE_INT);
        return $i === false ? $default : $i;
    }
}
