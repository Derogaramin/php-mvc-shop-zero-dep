<?php

declare(strict_types=1);

/**
 * توکن CSRF امزاشده با HMAC — بدون ذخیره‌سازی سمت سرور.
 *
 * token = HMAC-SHA256(session_id, APP_KEY)
 * مقایسه زمان-ثابت با hash_equals.
 *
 * @package Bazarche\Core
 * @version 0.1.0
 * @security-level security
 */
final class Csrf
{
    private static function key(): string
    {
        $key = getenv('APP_KEY');
        if ($key === false || $key === '' || $key === 'change-me-to-a-32-byte-random-hex-string-please') {
            // در محیط دمو یک کلید پیش‌فرض امن استفاده می‌کنیم (تنها برای توسعه).
            $key = 'bazarche-dev-fallback-key-not-for-production-use-32b';
        }
        return $key;
    }

    public static function token(): string
    {
        SecureSession::start();
        return hash_hmac('sha256', session_id(), self::key());
    }

    /** فیلد hidden آماده برای درج در فرم (خودش escape می‌شود). */
    public static function field(): string
    {
        $token = self::token();
        return '<input type="hidden" name="_csrf" value="'
            . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function verify(?string $submitted): bool
    {
        if ($submitted === null || $submitted === '') {
            return false;
        }
        return hash_equals(self::token(), $submitted);
    }
}
