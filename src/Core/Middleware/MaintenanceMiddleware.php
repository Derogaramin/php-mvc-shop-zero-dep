<?php

declare(strict_types=1);

namespace Shop\Core\Middleware;

/**
 * Middleware حالت نگهداری — اگر فلگ storage/maintenance.flag وجود داشته باشد،
 * همه درخواست‌ها (به جز /admin و /assets) به صفحه maintenance هدایت می‌شوند.
 *
 * @package Shop\Core\Middleware
 * @version 0.2.0
 * @security-level core
 */
final class MaintenanceMiddleware
{
    public function __invoke(array $ctx, callable $next): void
    {
        $flagFile = dirname(__DIR__, 3) . '/storage/maintenance.flag';
        if (!is_file($flagFile)) {
            $next($ctx);
            return;
        }
        $path = $ctx['path'] ?? '';
        // allow admin (so admin can disable), assets, and lang switch
        if (str_starts_with($path, 'admin') || str_starts_with($path, 'assets') || str_starts_with($path, 'lang')) {
            $next($ctx);
            return;
        }
        http_response_code(503);
        header('Retry-After: 3600');
        header('Content-Type: text/html; charset=UTF-8');
        $msg = 'حالت نگهداری';
        $body = '<!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="UTF-8">';
        $body .= '<title>503 ' . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . '</title>';
        $body .= '<style>body{font-family:Vazirmatn,sans-serif;background:#f8fafc;color:#0f172a;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}.card{background:#fff;padding:40px;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,.08);text-align:center;max-width:480px}.icon{font-size:64px;margin-bottom:12px}h1{color:#10b981;margin:0 0 8px}p{color:#64748b;margin:0}</style>';
        $body .= '</head><body><div class="card"><div class="icon">🔧</div>';
        $body .= '<h1>503</h1><p>این فروشگاه در حال نگهداری است. به‌زودی برمی‌گردیم.</p></div></body></html>';
        echo $body;
        exit;
    }
}
