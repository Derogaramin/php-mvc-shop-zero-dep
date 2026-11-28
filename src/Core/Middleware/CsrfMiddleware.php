<?php

declare(strict_types=1);

namespace Bazarche\Core\Middleware;

use Csrf;

/**
 * Middleware اعتبارسنجی CSRF — برای POST/PUT/DELETE.
 * GET و HEAD رد می‌شوند (بدون نیاز به توکن).
 * در صورت شکست، 419 برمی‌گرداند.
 *
 * @package Bazarche\Core\Middleware
 * @version 0.1.0
 * @security-level security
 */
final class CsrfMiddleware
{
    public function __invoke(array $ctx, callable $next): void
    {
        $method = strtoupper((string) ($ctx['method'] ?? 'GET'));
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            $next($ctx);
            return;
        }
        $submitted = $_POST['_csrf'] ?? null;
        if (!Csrf::verify(is_string($submitted) ? $submitted : null)) {
            http_response_code(419);
            exit('419 CSRF token mismatch');
        }
        $next($ctx);
    }
}
