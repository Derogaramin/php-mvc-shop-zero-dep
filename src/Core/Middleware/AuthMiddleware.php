<?php

declare(strict_types=1);

namespace Bazarche\Core\Middleware;

use Auth;

/**
 * Middleware احراز هویت کاربر — اگر login نکرده، redirect به /login.
 * URL بعدی در query param next نگه‌داری می‌شود.
 *
 * @package Bazarche\Core\Middleware
 * @version 0.1.0
 * @security-level security
 */
final class AuthMiddleware
{
    public function __invoke(array $ctx, callable $next): void
    {
        Auth::guardCustomer();
        $next($ctx);
    }
}
