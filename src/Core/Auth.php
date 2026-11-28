<?php

declare(strict_types=1);

/**
 * Helper احراز هویت — نشست کاربر فعلی، ورود/خروج، نقش‌ها.
 *
 * @package Bazarche\Core
 * @version 0.1.0
 * @security-level security
 */
final class Auth
{
    public const ROLE_CUSTOMER = 'customer';
    public const ROLE_ADMIN = 'admin';

    /** @return array<string, mixed>|null رکورد کاربر از session یا null */
    public static function user(): ?array
    {
        SecureSession::start();
        $id = $_SESSION['user_id'] ?? null;
        if ($id === null) {
            return null;
        }
        // داده کاربر در session ذخیره می‌شود تا کوئری DB در هر request لازم نباشد.
        return $_SESSION['user'] ?? null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user !== null ? (int) ($user['id'] ?? 0) : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        $user = self::user();
        return $user !== null && ($user['role'] ?? '') === self::ROLE_ADMIN;
    }

    /** پس از تأیید رمز عبور، کاربر را وارد کن — session_regenerate_id اجباری. */
    public static function login(array $userRow): void
    {
        SecureSession::start();
        SecureSession::regenerate();
        // داده حساس هرگز در session ذخیره نمی‌شود
        unset($userRow['password_hash']);
        $_SESSION['user_id'] = (int) $userRow['id'];
        $_SESSION['user'] = $userRow;
    }

    public static function logout(): void
    {
        SecureSession::start();
        unset($_SESSION['user_id'], $_SESSION['user']);
        SecureSession::regenerate();
    }

    public static function guardAdmin(): void
    {
        if (!self::check()) {
            Response::redirect('/login?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '/'));
            exit;
        }
        if (!self::isAdmin()) {
            Response::abort(403, '403 Forbidden — admin access required');
        }
    }

    public static function guardCustomer(): void
    {
        if (!self::check()) {
            Response::redirect('/login?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '/'));
            exit;
        }
    }
}
