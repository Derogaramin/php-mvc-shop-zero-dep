<?php

declare(strict_types=1);

namespace Bazarche\Core\Middleware;

/**
 * Middleware هدرهای امنیتی: CSP، HSTS، X-Content-Type-Options،
 * X-Frame-Options، Referrer-Policy.
 *
 * @package Bazarche\Core\Middleware
 * @version 0.1.0
 * @security-level security
 */
final class SecurityHeadersMiddleware
{
    public function __invoke(array $ctx, callable $next): void
    {
        $reportOnly = getenv('SEC_CSP_REPORT_ONLY') === 'true';
        $cspValue = implode('; ', [
            "default-src 'self'",
            "img-src 'self' data: https:",
            "style-src 'self' 'unsafe-inline'",
            "script-src 'self' 'unsafe-inline'",
            "font-src 'self' data:",
            "connect-src 'self'",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'",
        ]);
        $cspHeader = ($reportOnly ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy') . ': ' . $cspValue;
        header($cspHeader);
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') === '443');
        if ($isHttps) {
            $maxAge = (int) (getenv('SEC_HSTS_MAX_AGE') ?: '31536000');
            header("Strict-Transport-Security: max-age={$maxAge}; includeSubDomains");
        }
        $next($ctx);
    }
}
