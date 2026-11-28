<?php

declare(strict_types=1);

/**
 * راه‌انداز برنامه — bootstrap همه‌چیز.
 * این تنها فایل PHP است که در web root اجرا می‌شود (public/index.php).
 *
 * @package Bazarche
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
    http_response_code(500);
    error_log("[UNCAUGHT] " . $e->getMessage() . "\n" . $e->getTraceAsString());
    if (getenv('APP_DEBUG') === 'true') {
        echo "500 Internal Server Error\n\n" . htmlspecialchars($e->getMessage() . "\n" . $e->getTraceAsString(), ENT_QUOTES, 'UTF-8');
    } else {
        echo "500 Internal Server Error";
    }
});

// 2) بارگذاری تنظیمات محیطی
$configDir = dirname(__DIR__) . '/config';
$envFile = dirname(__DIR__) . '/.env';
if (!is_file($envFile)) {
    // در صورت نبود .env از .env.example کپی کن (تنها برای دمو)
    if (is_file(dirname(__DIR__) . '/.env.example')) {
        copy(dirname(__DIR__) . '/.env.example', $envFile);
    }
}
\Config::load($envFile);

// 3) اتولودر
require __DIR__ . '/../src/Core/Autoloader.php';
$loader = new \Autoloader();
$loader->addNamespace('Bazarche\\', dirname(__DIR__) . '/src');
$loader->addNamespace('Bazarche\\Controllers\\', dirname(__DIR__) . '/src/Controllers');
$loader->addNamespace('Bazarche\\Controllers\\admin\\', dirname(__DIR__) . '/src/Controllers/admin');
$loader->addNamespace('Bazarche\\Models\\', dirname(__DIR__) . '/src/Models');
$loader->addNamespace('Bazarche\\Services\\', dirname(__DIR__) . '/src/Services');
$loader->register();

// کلاس‌های Core در namespace ندارند (سبک scaffold) — Autoloader با fallback سراسری کار می‌کند.
// همه‌ی Core/* در سطح سراسری require_once می‌شوند چون scaffold کلاس‌های سراسری است.

// 4) بارگذاری همه‌ی کلاس‌های Core (تک‌فایل، بدون namespace)
foreach (glob(__DIR__ . '/../src/Core/*.php') as $coreFile) {
    require_once $coreFile;
}
foreach (glob(__DIR__ . '/../src/Core/Middleware/*.php') as $mwFile) {
    require_once $mwFile;
}

// 5) نشست امن
\SecureSession::start();

// 6) Wire dependencies
$dbDriver = \Config::get('DB_DRIVER', 'sqlite');
if ($dbDriver === 'mysql') {
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        \Config::get('DB_MYSQL_HOST', '127.0.0.1'),
        \Config::getInt('DB_MYSQL_PORT', 3306),
        \Config::get('DB_MYSQL_NAME', 'bazarche'),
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

// 7) Router + routes
$router = new \Router();
$routesLoader = require $configDir . '/routes.php';
$routesLoader($router, ['db' => $db, 'view' => $view, 'logger' => $logger]);

// 8) Dispatch
$router->dispatch(\Request::method(), \Request::path());
