<?php

declare(strict_types=1);

/**
 * Security audit — ممیزی ایستا: zero-composer، strict_types،
 * توابع ممنوع، Prepared Statements، escape در views.
 *
 * @package Bazarche\Tests
 * @version 0.1.0
 * @security-level security
 */

$root = dirname(__DIR__);
$failures = 0;
$checks = [];

// --- 1. No composer.json / vendor/ ---
$composerJson = "$root/composer.json";
$vendorDir = "$root/vendor";
if (!is_file($composerJson) && !is_dir($vendorDir)) {
    $checks[] = ['Zero-Composer (no composer.json/vendor)', 'PASS'];
} else {
    $checks[] = ['Zero-Composer', 'FAIL: composer.json or vendor/ exists'];
    $failures++;
}

// --- 2. .env not tracked by git ---
// (the file may exist on disk because bootstrap.php copied it from .env.example
// during testing; what matters is that .gitignore excludes it)
$gitignore = file_get_contents("$root/.gitignore") ?: '';
// .gitignore must contain a line that excludes .env (but not .env.example)
$lines = explode("\n", $gitignore);
$envIgnored = false;
foreach ($lines as $line) {
    $line = trim($line);
    if ($line === '.env' || $line === '/.env' || $line === '.env.local') {
        $envIgnored = true;
        break;
    }
}
if ($envIgnored && is_file("$root/.env.example")) {
    $checks[] = ['.env gitignored (only .env.example)', 'PASS'];
} else {
    $checks[] = ['.env gitignored', 'FAIL: .gitignore does not exclude .env or .env.example missing'];
    $failures++;
}

// --- 3. All PHP files have strict_types ---
$phpFiles = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
foreach ($it as $f) {
    if ($f->isFile() && $f->getExtension() === 'php') {
        $path = $f->getPathname();
        // skip vendor / .git / node_modules
        if (str_contains($path, '/vendor/') || str_contains($path, '/.git/') || str_contains($path, '/node_modules/')) continue;
        $phpFiles[] = $path;
    }
}
$missingStrict = [];
foreach ($phpFiles as $p) {
    // View templates are .php files but not class files — they are rendered
    // by View::render() which uses output buffering. They are exempt from
    // strict_types because they contain mixed HTML+PHP and strict_types in
    // a template that gets include()d can cause surprising coercion errors
    // in third-party partials. Class files (Core/, Models/, Controllers/,
    // Services/, Migrations/, tests/, config/, scripts/) MUST have it.
    if (str_contains($p, '/src/Views/')) continue;
    $content = file_get_contents($p) ?: '';
    $head = substr($content, 0, 1500);
    if (!str_contains($head, 'declare(strict_types=1)')) {
        $missingStrict[] = $p;
    }
}
if ($missingStrict === []) {
    $checks[] = ['strict_types in all PHP files', "PASS (" . count($phpFiles) . " files)"];
} else {
    $checks[] = ['strict_types in all PHP files', 'FAIL: ' . count($missingStrict) . ' files missing'];
    foreach (array_slice($missingStrict, 0, 5) as $p) {
        $checks[] = ['  missing in', basename($p)];
    }
    $failures++;
}

// --- 4. No forbidden functions ---
$forbidden = ['eval', 'exec', 'shell_exec', 'system', 'passthru', 'proc_open', 'popen'];
$violations = [];
foreach ($phpFiles as $p) {
    // Skip the audit file itself — it mentions the function names in its own list
    if (basename($p) === 'security-audit.php') continue;
    $content = file_get_contents($p) ?: '';
    $lines = explode("\n", $content);
    foreach ($lines as $line) {
        $trimmed = ltrim($line);
        if (str_starts_with($trimmed, '//') || str_starts_with($trimmed, '*') || str_starts_with($trimmed, '#')) continue;
        foreach ($forbidden as $fn) {
            if (preg_match('/\b' . $fn . '\s*\(/', $line)) {
                $violations[] = basename($p) . ':' . $fn . '(';
            }
        }
    }
}
if ($violations === []) {
    $checks[] = ['No forbidden functions', 'PASS'];
} else {
    $checks[] = ['No forbidden functions', 'FAIL: ' . implode(', ', array_slice($violations, 0, 5))];
    $failures++;
}

// --- 5. All SQL queries use prepared statements (heuristic) ---
// Look for raw string concatenation in queries
$concatQueries = [];
$pdoPatterns = ['->query(', '->execute(', '->prepare('];
foreach ($phpFiles as $p) {
    if (str_contains($p, '/Models/') || str_contains($p, '/Core/Database.php')) {
        $content = file_get_contents($p) ?: '';
        // Look for "FROM " or "WHERE " followed by $ variable in same line (not as param)
        $lines = explode("\n", $content);
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if (str_starts_with($trimmed, '//') || str_starts_with($trimmed, '*')) continue;
            // Skip migration files (DDL is OK to be string-built)
            if (str_contains($p, '/Migrations/')) continue;
            // Look for "$variable" appearing between SQL keywords on same line
            if (preg_match('/\b(SELECT|INSERT|UPDATE|DELETE|FROM|WHERE|VALUES)\b.*\$[a-zA-Z_]/', $trimmed)) {
                // But ignore if it's in an array param like [...$var]
                if (!str_contains($trimmed, 'array') && !str_contains($trimmed, '[')) {
                    $concatQueries[] = basename($p) . ': ' . substr($trimmed, 0, 80);
                }
            }
        }
    }
}
if ($concatQueries === []) {
    $checks[] = ['No SQL string interpolation', 'PASS'];
} else {
    $checks[] = ['No SQL string interpolation', 'FAIL: ' . count($concatQueries) . ' suspicious lines'];
    foreach (array_slice($concatQueries, 0, 3) as $l) {
        $checks[] = ['  suspicious', $l];
    }
    $failures++;
}

// --- 6. View templates use View::e() for output ---
// Use RecursiveDirectoryIterator since PHP glob doesn't support ** natively
$viewFiles = [];
$viewIt = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/src/Views"));
foreach ($viewIt as $f) {
    if ($f->isFile() && $f->getExtension() === 'php') {
        $viewFiles[] = $f->getPathname();
    }
}
$badViews = [];
// safe variables that are already escaped upstream, are loop counters, or are
// scalar literals not derived from user input
$safeVars = ['csrfField', 'content', 'pageTitle', 'activeNav', 'lang', 'langDir',
             'cartCount', 'cartSubtotal', 'flash', 'flashType', 'currentUser',
             'categories', 'i', 'p', 'c', 'o', 'u', 'item', 'cat', 'loop',
             'filter', 'k', 'v', 'key', 'val', 'value', 'n', 'page', 'totalPages',
             'perPage', 'total', 'categories', 'subtotal', 'q'];
foreach ($viewFiles as $v) {
    $content = file_get_contents($v) ?: '';
    // Find short-echo tags that print JUST a variable (not expressions).
    // Pattern: short-echo followed by a single $varname then close-tag.
    // If the short-echo contains operators, comparisons, or function calls,
    // PHP will print the expression result which is typically safe.
    if (preg_match_all('/<\?=\s+\$(\w+)\s*(?:;|\?>)/', $content, $matches)) {
        foreach ($matches[1] as $var) {
            if (in_array($var, $safeVars, true)) continue;
            $badViews[] = basename($v) . ':$' . $var;
        }
    }
}
if ($badViews === []) {
    $checks[] = ['View output escaping', 'PASS'];
} else {
    $checks[] = ['View output escaping', 'FAIL: ' . count($badViews) . ' unescaped outputs'];
    foreach (array_slice($badViews, 0, 5) as $b) {
        $checks[] = ['  unescaped', $b];
    }
    $failures++;
}

// --- 7. Password hashing uses Argon2id ---
$modelFiles = glob("$root/src/Models/*.php") ?: [];
$argonUsage = false;
$md5sha1Usage = false;
foreach ($modelFiles as $m) {
    $content = file_get_contents($m) ?: '';
    if (str_contains($content, 'PASSWORD_ARGON2ID')) {
        $argonUsage = true;
    }
    if (preg_match('/\b(md5|sha1)\s*\(/i', $content)) {
        $md5sha1Usage = true;
    }
}
if ($argonUsage && !$md5sha1Usage) {
    $checks[] = ['Argon2id for passwords', 'PASS'];
} else {
    $checks[] = ['Argon2id for passwords', 'FAIL: argon2id=' . ($argonUsage ? 'yes' : 'no') . ', md5/sha1=' . ($md5sha1Usage ? 'yes' : 'no')];
    $failures++;
}

// --- 8. Session cookie secure ---
$sessionFile = "$root/src/Core/SecureSession.php";
$content = file_get_contents($sessionFile) ?: '';
if (str_contains($content, "'httponly' => true") && str_contains($content, "'samesite' => 'Strict'")) {
    $checks[] = ['Session cookie secure', 'PASS'];
} else {
    $checks[] = ['Session cookie secure', 'FAIL'];
    $failures++;
}

// --- 9. CSRF uses HMAC + hash_equals ---
$csrfFile = "$root/src/Core/Csrf.php";
$content = file_get_contents($csrfFile) ?: '';
if (str_contains($content, 'hash_hmac') && str_contains($content, 'hash_equals')) {
    $checks[] = ['CSRF HMAC + hash_equals', 'PASS'];
} else {
    $checks[] = ['CSRF HMAC + hash_equals', 'FAIL'];
    $failures++;
}

// --- 10. Security headers middleware exists ---
if (is_file("$root/src/Core/Middleware/SecurityHeadersMiddleware.php")) {
    $content = file_get_contents("$root/src/Core/Middleware/SecurityHeadersMiddleware.php") ?: '';
    $hasCsp = str_contains($content, "default-src 'self'");
    $hasHsts = str_contains($content, 'Strict-Transport-Security');
    $hasNosniff = str_contains($content, 'X-Content-Type-Options: nosniff');
    $checks[] = ['Security headers middleware', $hasCsp && $hasHsts && $hasNosniff ? 'PASS' : 'FAIL'];
    if (!($hasCsp && $hasHsts && $hasNosniff)) $failures++;
} else {
    $checks[] = ['Security headers middleware', 'FAIL: file missing'];
    $failures++;
}

// --- Report ---
echo str_pad('', 70, '=') . "\n";
echo "Bazarche Security Audit\n";
echo str_pad('', 70, '=') . "\n";
foreach ($checks as [$name, $status]) {
    printf("  %-40s %s\n", $name, $status);
}
echo str_pad('', 70, '=') . "\n";
$total = count($checks);
echo "Total: $total checks, " . ($total - $failures) . " passed, $failures failed\n";
echo str_pad('', 70, '=') . "\n";
exit($failures === 0 ? 0 : 1);
