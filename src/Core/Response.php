<?php

declare(strict_types=1);

/**
 * Helperهای پاسخ HTTP — redirect، JSON، متن خام.
 *
 * @package Bazarche\Core
 * @version 0.1.0
 * @security-level core
 */
final class Response
{
    public static function html(string $body, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');
        echo $body;
    }

    public static function redirect(string $path, int $status = 302): void
    {
        http_response_code($status);
        header('Location: ' . $path);
        exit;
    }

    public static function json(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function abort(int $status, string $message = ''): void
    {
        http_response_code($status);
        echo $message;
        exit;
    }
}
