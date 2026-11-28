<?php

declare(strict_types=1);

namespace Bazarche\Core\Middleware;

use Auth;

/**
 * Middleware نقش admin — 403 اگر کاربر admin نباشد.
 *
 * @package Bazarche\Core\Middleware
 * @version 0.1.0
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
