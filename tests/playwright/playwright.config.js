// Playwright config — Bazarche e-commerce E2E inspection
// Launches its own PHP server (handled in globalSetup) so tests are isolated.
const { defineConfig } = require('@playwright/test');
const path = require('path');
const fs = require('fs');

const BAZARCHE_BASE = process.env.BAZARCHE_URL || 'http://127.0.0.1:8080';

// Locate the chromium executable from the preinstalled playwright cache.
// We have chromium-1200 in the cache, but newer playwright may look for chromium-1255.
// Walk through ~/.cache/ms-playwright/chromium-*/chrome-linux64/chrome.
function findChromium() {
    if (process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH) {
        return process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH;
    }
    const cacheDir = path.join(process.env.HOME || '/home/z', '.cache', 'ms-playwright');
    if (!fs.existsSync(cacheDir)) return undefined;
    const entries = fs.readdirSync(cacheDir).filter(e => e.startsWith('chromium-'));
    // Prefer chromium-1200 (the version installed in this environment).
    for (const wanted of ['chromium-1200', 'chromium-1255', 'chromium']) {
        const match = entries.find(e => e === wanted);
        if (match) {
            const candidates = [
                path.join(cacheDir, match, 'chrome-linux64', 'chrome'),
                path.join(cacheDir, match, 'chrome-linux', 'chrome'),
            ];
            for (const c of candidates) {
                if (fs.existsSync(c)) return c;
            }
        }
    }
    // Fallback: try any chromium-*/chrome-linux*/chrome
    for (const e of entries) {
        const candidates = [
            path.join(cacheDir, e, 'chrome-linux64', 'chrome'),
            path.join(cacheDir, e, 'chrome-linux', 'chrome'),
        ];
        for (const c of candidates) {
            if (fs.existsSync(c)) return c;
        }
    }
    return undefined;
}

const chromiumPath = findChromium();
if (chromiumPath) {
    console.log(`[bazarche] Using chromium at: ${chromiumPath}`);
} else {
    console.warn('[bazarche] No preinstalled chromium found; falling back to playwright default');
}

module.exports = defineConfig({
    testDir: './e2e',
    timeout: 30000,
    expect: { timeout: 5000 },
    fullyParallel: false,
    retries: 0,
    workers: 1,
    reporter: [
        ['list'],
        ['html', { outputFolder: 'playwright-report', open: 'never' }],
        ['junit', { outputFile: 'test-results/junit.xml' }]
    ],
    use: {
        baseURL: BAZARCHE_BASE,
        headless: true,
        screenshot: 'only-on-failure',
        video: 'off',
        trace: 'retain-on-failure',
        viewport: { width: 1280, height: 800 },
        locale: 'fa-IR',
        timezoneId: 'Asia/Tehran',
        actionTimeout: 5000,
        navigationTimeout: 10000,
    },
    projects: [
        {
            name: 'chromium',
            use: {
                browserName: 'chromium',
                // No channel: 'chromium' — that triggers Playwright to look for its
                // own pinned revision. Setting executablePath alone is enough to use
                // the preinstalled chromium binary from the cache.
                executablePath: chromiumPath,
                launchOptions: {
                    executablePath: chromiumPath,
                    args: ['--no-sandbox', '--disable-setuid-sandbox'],
                },
            },
        },
    ],
});
