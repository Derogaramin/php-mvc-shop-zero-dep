<?php

declare(strict_types=1);

namespace Shop\Core\Middleware;

use Auth;

/**
 * Middleware کنترل دسترسی مبتنی بر نقش — بررسی اینکه کاربر یکی از نقش‌های
 * مجاز را دارد (super_admin همیشه عبور می‌کند).
 *
 * @package Shop\Core\Middleware
 * @version 0.3.0
 * @security-level security
 */
final class RoleMiddleware
{
    /** @param array<int, string> $allowedRoles نقش‌های مجاز برای این route */
    public function __construct(private array $allowedRoles = [])
    {
    }

    public function __invoke(array $ctx, callable $next): void
    {
        // ابتدا بررسی login
        Auth::guardCustomer();
        // سپس بررسی نقش
        if (!Auth::hasAnyRole($this->allowedRoles)) {
            http_response_code(403);
            echo '403 Forbidden — شما دسترسی به این بخش را ندارید.';
            exit;
        }
        $next($ctx);
    }
}
