#!/usr/bin/env bash
# Run Bazarche Playwright E2E inspection against a running PHP server.
#
# Usage:
#   bash tests/playwright/run.sh
#
# Prerequisites:
#   - PHP 8.3+ with pdo_sqlite, mbstring, openssl, sodium, curl at /tmp/php-bin/php
#   - Node 20+ and npm
#   - Playwright chromium browser installed (~/.cache/ms-playwright/)
#   - Migrations applied and seed data loaded

set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
PHP_BIN="${PHP_BIN:-/tmp/php-bin/php}"
PORT="${PORT:-8080}"
BASE_URL="http://127.0.0.1:${PORT}"

echo "=== Bazarche Playwright E2E Inspection ==="
echo "PHP binary: $PHP_BIN"
echo "Base URL:   $BASE_URL"
echo ""

# 1. Ensure dependencies are installed
cd "$ROOT/tests/playwright"
if [ ! -d "node_modules" ]; then
    echo ">> Installing npm dependencies..."
    npm install --no-audit --no-fund --loglevel=error 2>&1 | tail -10
fi

# 2. Make sure PHP server is running
echo ""
echo ">> Starting PHP development server on port $PORT..."
"$PHP_BIN" -S 127.0.0.1:${PORT} -t "$ROOT/public" "$ROOT/public/index.php" > /tmp/bazarche-php-server.log 2>&1 &
SERVER_PID=$!
trap "kill $SERVER_PID 2>/dev/null || true" EXIT
sleep 2

if ! curl -sf -o /dev/null "$BASE_URL/"; then
    echo "!! Server did not start. Log:"
    tail -20 /tmp/bazarche-php-server.log
    exit 1
fi
echo "   Server PID: $SERVER_PID (HTTP 200 verified)"

# 3. Run playwright tests
echo ""
echo ">> Running Playwright E2E suite..."
export BAZARCHE_URL="$BASE_URL"
npx playwright test --reporter=list 2>&1 | tee /tmp/bazarche-playwright.log
RESULT=${PIPESTATUS[0]}

echo ""
echo "=== Test results ==="
if [ "$RESULT" -eq 0 ]; then
    echo "PASS: all E2E tests green"
else
    echo "FAIL: some E2E tests failed (exit $RESULT)"
fi

# 4. Take screenshots of key pages for visual inspection
echo ""
echo ">> Capturing screenshots of key pages..."
SCREENSHOTS_DIR="$ROOT/tests/playwright/screenshots"
mkdir -p "$SCREENSHOTS_DIR"

node -e "
const { chromium } = require('@playwright/test');
(async () => {
    const browser = await chromium.launch({ headless: true });
    const page = await browser.newPage({ viewport: { width: 1280, height: 800 }, locale: 'fa-IR' });
    const baseUrl = process.env.BAZARCHE_URL;

    const pages = [
        { name: '01-home-fa',          url: '/' },
        { name: '02-products-list',    url: '/products' },
        { name: '03-product-detail',   url: '/product/wireless-headphones' },
        { name: '04-cart-empty',       url: '/cart' },
        { name: '05-search',           url: '/search?q=headphone' },
        { name: '06-category',         url: '/category/electronics' },
        { name: '07-login',            url: '/login' },
        { name: '08-register',         url: '/register' },
        { name: '09-forgot',           url: '/forgot' },
        { name: '10-404',              url: '/product/non-existent-xyz' },
        { name: '11-home-en',          url: '/lang/en', thenUrl: '/' },
    ];

    // Anonymous screenshots
    for (const p of pages) {
        try {
            await page.goto(baseUrl + p.url, { waitUntil: 'networkidle' });
            if (p.thenUrl) {
                await page.goto(baseUrl + p.thenUrl, { waitUntil: 'networkidle' });
            }
            await page.screenshot({ path: '$SCREENSHOTS_DIR/' + p.name + '.png', fullPage: false });
            console.log('  + ' + p.name + '.png');
        } catch (e) {
            console.log('  ! ' + p.name + ': ' + e.message.split('\\n')[0]);
        }
    }

    // Login as customer and capture authed pages
    await page.goto(baseUrl + '/login', { waitUntil: 'networkidle' });
    await page.fill('input[name=\"email\"]', 'customer@bazarche.local');
    await page.fill('input[name=\"password\"]', 'customer1234');
    await page.click('button[type=\"submit\"]');
    await page.waitForURL(/\\/account/);
    const authed = [
        { name: '12-account',        url: '/account' },
        { name: '13-account-orders', url: '/account/orders' },
        { name: '14-cart-with-item', url: '/product/bluetooth-speaker' },  // first add
    ];
    // Add item to cart
    await page.goto(baseUrl + '/product/bluetooth-speaker', { waitUntil: 'networkidle' });
    await page.click('button[type=\"submit\"]');
    await page.waitForURL(/\\/cart/);
    await page.screenshot({ path: '$SCREENSHOTS_DIR/14-cart-with-item.png' });
    console.log('  + 14-cart-with-item.png');

    for (const p of [{ name: '12-account', url: '/account' }, { name: '13-account-orders', url: '/account/orders' }, { name: '15-checkout', url: '/checkout' }]) {
        try {
            await page.goto(baseUrl + p.url, { waitUntil: 'networkidle' });
            await page.screenshot({ path: '$SCREENSHOTS_DIR/' + p.name + '.png' });
            console.log('  + ' + p.name + '.png');
        } catch (e) {
            console.log('  ! ' + p.name + ': ' + e.message.split('\\n')[0]);
        }
    }

    // Login as admin and capture admin pages
    await page.goto(baseUrl + '/logout', { waitUntil: 'networkidle' });
    await page.goto(baseUrl + '/login', { waitUntil: 'networkidle' });
    await page.fill('input[name=\"email\"]', 'admin@bazarche.local');
    await page.fill('input[name=\"password\"]', 'admin1234');
    await page.click('button[type=\"submit\"]');
    await page.waitForURL(/\\/account|\\/admin/);

    const adminPages = [
        { name: '16-admin-dashboard',  url: '/admin' },
        { name: '17-admin-products',   url: '/admin/products' },
        { name: '18-admin-product-new',url: '/admin/products/new' },
        { name: '19-admin-categories', url: '/admin/categories' },
        { name: '20-admin-orders',     url: '/admin/orders' },
        { name: '21-admin-users',      url: '/admin/users' },
        { name: '22-admin-coupons',    url: '/admin/coupons' },
    ];
    for (const p of adminPages) {
        try {
            await page.goto(baseUrl + p.url, { waitUntil: 'networkidle' });
            await page.screenshot({ path: '$SCREENSHOTS_DIR/' + p.name + '.png' });
            console.log('  + ' + p.name + '.png');
        } catch (e) {
            console.log('  ! ' + p.name + ': ' + e.message.split('\\n')[0]);
        }
    }

    await browser.close();
    console.log('Screenshots saved to $SCREENSHOTS_DIR');
})();
" 2>&1

echo ""
echo "=== Done ==="
echo "PHP server log: /tmp/bazarche-php-server.log"
echo "Playwright log: /tmp/bazarche-playwright.log"
echo "Screenshots:    $SCREENSHOTS_DIR"
exit $RESULT
