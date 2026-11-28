<?php

declare(strict_types=1);

/**
 * Smoke test — بررسی اسکلت‌های Bazarche در حالت اجرایی.
 * اجرا: php tests/smoke-test.php
 *
 * @package Bazarche\Tests
 * @version 0.1.0
 * @security-level core
 */

$dispatch = false;
require __DIR__ . '/../config/bootstrap.php';

$failures = 0;
$checks = [];

// --- 1. Database ---
try {
    $rows = $db->query("SELECT 1 AS ok");
    $checks[] = ['Database query', $rows[0]['ok'] === 1 ? 'PASS' : 'FAIL'];
    if ($rows[0]['ok'] !== 1) { $failures++; }
} catch (\Throwable $e) {
    $checks[] = ['Database query', 'FAIL: ' . $e->getMessage()];
    $failures++;
}

// --- 2. Schema tables exist ---
$required = ['users','categories','products','addresses','orders','order_items','coupons','coupon_usages','payments','password_resets','migrations'];
foreach ($required as $t) {
    try {
        $c = (int) $db->scalar("SELECT COUNT(*) FROM $t");
        $checks[] = ["Table $t", $c >= 0 ? "PASS ($c rows)" : 'FAIL'];
    } catch (\Throwable $e) {
        $checks[] = ["Table $t", 'FAIL: ' . $e->getMessage()];
        $failures++;
    }
}

// --- 3. Argon2id available ---
if (defined('PASSWORD_ARGON2ID')) {
    $hash = password_hash('test123', PASSWORD_ARGON2ID);
    $checks[] = ['Argon2id hash', password_verify('test123', $hash) ? 'PASS' : 'FAIL'];
} else {
    $checks[] = ['Argon2id hash', 'FAIL: not available'];
    $failures++;
}

// --- 4. Autoloader loads a controller class ---
if (class_exists(\Bazarche\Controllers\HomeController::class)) {
    $checks[] = ['HomeController loaded', 'PASS'];
} else {
    $checks[] = ['HomeController loaded', 'FAIL'];
    $failures++;
}

// --- 5. Models work ---
try {
    $p = new \Bazarche\Models\Product($db);
    $count = $p->count();
    $checks[] = ['Product model', $count > 0 ? "PASS ($count products)" : 'FAIL'];
    if ($count === 0) { $failures++; }
} catch (\Throwable $e) {
    $checks[] = ['Product model', 'FAIL: ' . $e->getMessage()];
    $failures++;
}

// --- 6. CSRF token generates ---
try {
    $token = \Csrf::token();
    $checks[] = ['CSRF token', strlen($token) === 64 ? 'PASS' : 'FAIL (len=' . strlen($token) . ')'];
} catch (\Throwable $e) {
    $checks[] = ['CSRF token', 'FAIL: ' . $e->getMessage()];
    $failures++;
}

// --- 7. View renders ---
try {
    $view = new \View(__DIR__ . '/../src/Views');
    $html = $view->render('errors/404', []);
    $checks[] = ['View renders 404', str_contains($html, '404') ? 'PASS' : 'FAIL'];
} catch (\Throwable $e) {
    $checks[] = ['View renders 404', 'FAIL: ' . $e->getMessage()];
    $failures++;
}

// --- 8. Logger writes ---
try {
    $logFile = __DIR__ . '/../storage/logs/smoke-test.log';
    $l = new \Logger($logFile, 'debug');
    $l->info('smoke test', ['check' => 'logger']);
    $checks[] = ['Logger writes', is_file($logFile) ? 'PASS' : 'FAIL'];
    @unlink($logFile);
} catch (\Throwable $e) {
    $checks[] = ['Logger writes', 'FAIL: ' . $e->getMessage()];
    $failures++;
}

// --- 9. PaymentGateway HMAC sign + verify ---
try {
    $url = \Bazarche\Services\PaymentGateway::initiate(42, 100000);
    parse_str(parse_url($url, PHP_URL_QUERY), $q);
    $result = \Bazarche\Services\PaymentGateway::verifyCallback($q);
    $checks[] = ['PaymentGateway HMAC', $result['ok'] ? 'PASS' : 'FAIL: ' . $result['reason']];
    if (!$result['ok']) { $failures++; }
} catch (\Throwable $e) {
    $checks[] = ['PaymentGateway HMAC', 'FAIL: ' . $e->getMessage()];
    $failures++;
}

// --- 10. TaxService computes ---
try {
    $t = \Bazarche\Services\TaxService::compute(['subtotal' => 1000000, 'discount' => 100000]);
    $expectedTax = (int) round(900000 * 0.09);
    $expectedTotal = 900000 + $expectedTax + 45000;
    $checks[] = ['TaxService compute', $t['total'] === $expectedTotal ? 'PASS' : 'FAIL'];
    if ($t['total'] !== $expectedTotal) { $failures++; }
} catch (\Throwable $e) {
    $checks[] = ['TaxService compute', 'FAIL: ' . $e->getMessage()];
    $failures++;
}

// --- 11. Lang loads both dictionaries ---
$fa = require __DIR__ . '/../src/i18n/fa.php';
$en = require __DIR__ . '/../src/i18n/en.php';
$keysFa = count($fa);
$keysEn = count($en);
$checks[] = ['i18n fa keys', $keysFa > 100 ? "PASS ($keysFa)" : "FAIL ($keysFa)"];
$checks[] = ['i18n en keys', $keysEn > 100 ? "PASS ($keysEn)" : "FAIL ($keysEn)"];
if ($keysFa < 100 || $keysEn < 100) { $failures++; }

// --- Report ---
echo str_pad('', 60, '=') . "\n";
echo "Bazarche Smoke Test\n";
echo str_pad('', 60, '=') . "\n";
foreach ($checks as [$name, $status]) {
    printf("  %-35s %s\n", $name, $status);
}
echo str_pad('', 60, '=') . "\n";
$total = count($checks);
echo "Total: $total checks, " . ($total - $failures) . " passed, $failures failed\n";
echo str_pad('', 60, '=') . "\n";
exit($failures === 0 ? 0 : 1);
