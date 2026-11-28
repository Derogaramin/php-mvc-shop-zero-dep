<?php

declare(strict_types=1);

/**
 * Helper احراز هویت — نشست کاربر فعلی، ورود/خروج، نقش‌ها.
 *
 * @package Shop\Core
 * @version 0.1.0
 * @security-level security
 */
final class Auth
{
    public const ROLE_CUSTOMER = 'customer';
    public const ROLE_STAFF = 'staff';
    public const ROLE_ACCOUNTANT = 'accountant';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_SUPER_ADMIN = 'super_admin';

    /** تمام نقش‌های شناخته‌شده به ترتیب صعودی دسترسی. */
    public const ALL_ROLES = [
        self::ROLE_CUSTOMER,
        self::ROLE_STAFF,
        self::ROLE_ACCOUNTANT,
        self::ROLE_ADMIN,
        self::ROLE_SUPER_ADMIN,
    ];

    /** نقش‌هایی که به پنل مدیریت دسترسی دارند (با سطح‌های متفاوت). */
    public const STAFF_ROLES = [
        self::ROLE_STAFF,
        self::ROLE_ACCOUNTANT,
        self::ROLE_ADMIN,
        self::ROLE_SUPER_ADMIN,
    ];

    /** @return array<string, mixed>|null رکورد کاربر از session یا null */
    public static function user(): ?array
    {
        SecureSession::start();
        $id = $_SESSION['user_id'] ?? null;
        if ($id === null) {
            return null;
        }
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

    public static function role(): string
    {
        $user = self::user();
        return $user !== null ? (string) ($user['role'] ?? self::ROLE_CUSTOMER) : self::ROLE_CUSTOMER;
    }

    public static function isAdmin(): bool
    {
        return in_array(self::role(), [self::ROLE_ADMIN, self::ROLE_SUPER_ADMIN], true);
    }

    public static function isSuperAdmin(): bool
    {
        return self::role() === self::ROLE_SUPER_ADMIN;
    }

    /** آیا کاربر یکی از نقش‌های مدیریت (staff+) دارد؟ */
    public static function isStaff(): bool
    {
        return in_array(self::role(), self::STAFF_ROLES, true);
    }

    /**
     * آیا کاربر نقش مشتری دارد؟ (بدون bypass برای super_admin)
     * این متد برای جلوگیری از خرید توسط نقش‌های مدیریتی استفاده می‌شود —
     * مدیران، حسابدار و کارمند نباید بتوانند سفارش ثبت کنند.
     */
    public static function isCustomer(): bool
    {
        return self::role() === self::ROLE_CUSTOMER;
    }

    /** آیا کاربر نقش مشخص‌شده را دارد (یا super_admin که همه دسترسی‌ها را دارد)؟ */
    public static function hasRole(string $role): bool
    {
        $current = self::role();
        if ($current === self::ROLE_SUPER_ADMIN) {
            return true; // super_admin همه دسترسی‌ها را دارد
        }
        return $current === $role;
    }

    /** آیا کاربر یکی از نقش‌های مشخص‌شده را دارد؟ */
    public static function hasAnyRole(array $roles): bool
    {
        $current = self::role();
        if ($current === self::ROLE_SUPER_ADMIN) {
            return true;
        }
        return in_array($current, $roles, true);
    }

    /** پس از تأیید رمز عبور، کاربر را وارد کن — session_regenerate_id اجباری. */
    public static function login(array $userRow): void
    {
        SecureSession::start();
        SecureSession::regenerate();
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

    /** guard: فقط کاربر واردشده. */
    public static function guardCustomer(): void
    {
        if (!self::check()) {
            Response::redirect('/login?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '/'));
            exit;
        }
    }

    /** guard: فقط نقش‌های staff+ (هر کاربری که به پنل مدیریت دسترسی دارد). */
    public static function guardStaff(): void
    {
        self::guardCustomer();
        if (!self::isStaff()) {
            Response::abort(403, '403 Forbidden — staff access required');
        }
    }

    /** guard: فقط admin یا super_admin. */
    public static function guardAdmin(): void
    {
        self::guardCustomer();
        if (!self::isAdmin()) {
            Response::abort(403, '403 Forbidden — admin access required');
        }
    }

    /** guard: فقط super_admin. */
    public static function guardSuperAdmin(): void
    {
        self::guardCustomer();
        if (!self::isSuperAdmin()) {
            Response::abort(403, '403 Forbidden — super admin access required');
        }
    }

    /** guard: فقط نقش‌های مشخص‌شده (یا super_admin). */
    public static function guardRoles(array $roles): void
    {
        self::guardCustomer();
        if (!self::hasAnyRole($roles)) {
            Response::abort(403, '403 Forbidden — insufficient permissions');
        }
    }
}
