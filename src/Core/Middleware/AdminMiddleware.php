<?php

declare(strict_types=1);

namespace Shop\Core\Middleware;

use Auth;

/**
 * Middleware نقش admin — 403 اگر کاربر admin یا super_admin نباشد.
 * برای دسترسی fine-grained از RoleMiddleware با پارامتر allowed roles استفاده کنید.
 *
 * @package Shop\Core\Middleware
 * @version 0.3.0
 * @security-level security
 */
final class AdminMiddleware
{
    public function __invoke(array $ctx, callable $next): void
    {
        Auth::guardAdmin();
        $next($ctx);
    }
}
