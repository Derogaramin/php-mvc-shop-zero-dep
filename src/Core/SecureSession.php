<?php

declare(strict_types=1);

/**
 * نشست امن — کوکی با HttpOnly + Secure + SameSite=Strict.
 * در محیط توسعه (HTTP) پرچم Secure به‌صورت پویا خاموش می‌شود
 * تا کوکی نشست روی localhost کار کند؛ در production (HTTPS) اجباری است.
 *
 * @package Bazarche\Core
 * @version 0.1.0
 * @security-level security
 */
final class SecureSession
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') === '443');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        $name = getenv('SESSION_NAME') ?: 'bazarche_sess';
        session_name($name);
        session_start();
    }

    /** پس از login اجباری — جلوگیری از Session Fixation. */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    /** پیام یک‌بارمصرف بین دو request. */
    public static function flash(string $key, ?string $message = null): ?string
    {
        self::start();
        if ($message !== null) {
            $_SESSION['_flash'][$key] = $message;
            return null;
        }
        $value = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);
        return $value;
    }

    public static function destroy(): void
    {
        self::start();
        $_SESSION = [];
        session_destroy();
    }

    /** @return mixed|null */
    public static function get(string $key, mixed $default = null): mixed
    {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }
}
