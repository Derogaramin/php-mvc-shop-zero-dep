<?php

declare(strict_types=1);

/**
 * راه‌انداز برنامه — bootstrap همه‌چیز.
 * این تنها فایل PHP است که در web root اجرا می‌شود (public/index.php).
 *
 * @package Shop
 * @version 0.1.0
 * @security-level core
 */

// 1) خطاهای خاموش ممنوع — همه به Exception تبدیل شوند.
error_reporting(E_ALL);
ini_set('display_errors', (string) (getenv('APP_DEBUG') === 'true'));
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../storage/logs/php-errors.log');

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(static function (Throwable $e): void {
    $isCli = PHP_SAPI === 'cli';
    if (!$isCli) {
        http_response_code(500);
    }
    error_log("[UNCAUGHT] " . $e->getMessage() . "\n" . $e->getTraceAsString());
    if (getenv('APP_DEBUG') === 'true' || $isCli) {
        $msg = "500 Internal Server Error\n\n" . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n";
        if ($isCli) {
            fwrite(STDERR, $msg);
        } else {
            echo htmlspecialchars($msg, ENT_QUOTES, 'UTF-8');
        }
    } else {
        echo "500 Internal Server Error";
    }
    exit(1);
});

// 2) اتولودر
require __DIR__ . '/../src/Core/Autoloader.php';
$loader = new \Autoloader();
$loader->addNamespace('Shop\\', dirname(__DIR__) . '/src');
$loader->register();

// 3) بارگذاری همه‌ی کلاس‌های Core (تک‌فایل، در سطح سراسری)
foreach (glob(__DIR__ . '/../src/Core/*.php') as $coreFile) {
    require_once $coreFile;
}
foreach (glob(__DIR__ . '/../src/Core/Middleware/*.php') as $mwFile) {
    require_once $mwFile;
}

// 4) بارگذاری تنظیمات محیطی
$configDir = dirname(__DIR__) . '/config';
$envFile = dirname(__DIR__) . '/.env';
if (!is_file($envFile)) {
    if (is_file(dirname(__DIR__) . '/.env.example')) {
        copy(dirname(__DIR__) . '/.env.example', $envFile);
    }
}
\Config::load($envFile);

// 5) نشست امن
\SecureSession::start();

// 6) Wire dependencies
$dbDriver = \Config::get('DB_DRIVER', 'sqlite');
if ($dbDriver === 'mysql') {
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        \Config::get('DB_MYSQL_HOST', '127.0.0.1'),
        \Config::getInt('DB_MYSQL_PORT', 3306),
        \Config::get('DB_MYSQL_NAME', 'shop'),
        \Config::get('DB_MYSQL_CHARSET', 'utf8mb4')
    );
    $db = new \Database($dsn, \Config::get('DB_MYSQL_USER'), \Config::get('DB_MYSQL_PASS'));
} else {
    $dbPath = dirname(__DIR__) . '/' . \Config::get('DB_PATH', 'storage/database.sqlite');
    if (!is_dir(dirname($dbPath))) {
        mkdir(dirname($dbPath), 0775, true);
    }
    $db = new \Database('sqlite:' . $dbPath);
}

$view = new \View(dirname(__DIR__) . '/src/Views');
$logger = new \Logger(dirname(__DIR__) . '/storage/logs/app.log', getenv('APP_DEBUG') === 'true' ? 'debug' : 'info');

// 7) Router + routes (تنها در context HTTP — اسکریپت‌ها فقط db/view/logger لازم دارند)
$dispatch = $dispatch ?? true;
if ($dispatch) {
    $router = new \Router();
    // Maintenance middleware runs FIRST — short-circuits to 503 page if flag exists.
    $maintenance = new \Shop\Core\Middleware\MaintenanceMiddleware();
    $router->use($maintenance);
    $routesLoader = require $configDir . '/routes.php';
    $routesLoader($router, ['db' => $db, 'view' => $view, 'logger' => $logger]);

    // 8) Dispatch
    $router->dispatch(\Request::method(), \Request::path());
}
