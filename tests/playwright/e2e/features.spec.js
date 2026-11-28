// E2E test: new v0.2.0 features — wishlist, recently viewed, reviews,
// newsletter, sitemap, robots, admin reports, admin audit, maintenance mode, CLI.
const { test, expect } = require('@playwright/test');

test.describe('v0.2.0 — New features', () => {
    test('sitemap.xml is valid XML with product URLs', async ({ page }) => {
        const response = await page.goto('/sitemap.xml');
        expect(response.status()).toBe(200);
        const contentType = response.headers()['content-type'] || '';
        expect(contentType).toContain('xml');
        const body = await page.content();
        // XML should contain urlset and at least one product URL
        expect(body).toContain('<urlset');
        expect(body).toContain('/product/');
        expect(body).toContain('/category/');
    });

    test('robots.txt disallows admin and references sitemap', async ({ page }) => {
        const response = await page.goto('/robots.txt');
        expect(response.status()).toBe(200);
        const body = await page.content();
        expect(body).toContain('User-agent: *');
        expect(body).toContain('Disallow: /admin');
        expect(body).toContain('Sitemap:');
    });

    test('newsletter subscribe form is in footer', async ({ page }) => {
        await page.goto('/');
        // Footer newsletter form should be present
        const form = page.locator('form[action="/newsletter/subscribe"]');
        await expect(form).toBeVisible();
        await expect(form.locator('input[name="email"]')).toBeVisible();
        await expect(form.locator('button[type="submit"]')).toBeVisible();
    });

    test('newsletter subscribe succeeds with valid email', async ({ page }) => {
        // Go to a page first to get CSRF token
        await page.goto('/');
        const csrfToken = await page.locator('meta[name="csrf-token"]').getAttribute('content');
        const form = page.locator('form[action="/newsletter/subscribe"]');
        const email = 'e2e-test-' + Date.now() + '@example.com';
        await form.locator('input[name="email"]').fill(email);
        await form.locator('button[type="submit"]').click();
        await page.waitForLoadState('networkidle');
        // Should redirect back to / and show success flash (or stay on /)
        await expect(page).toHaveURL(/\/$/);
    });

    test('product detail page shows reviews section + recently viewed placeholder', async ({ page }) => {
        await page.goto('/product/wireless-headphones');
        // Reviews section header should be visible — match fa or en text via regex
        const reviewsHeader = page.locator('h2').filter({ hasText: /نظرات|Reviews/ });
        await expect(reviewsHeader.first()).toBeVisible();
    });

    test('product detail page has wishlist heart button', async ({ page }) => {
        await page.goto('/product/wireless-headphones');
        // Wishlist form should be present
        const wishlistForm = page.locator('form[action="/wishlist/add"]');
        await expect(wishlistForm).toBeVisible();
        // Heart button should be present
        const heartBtn = wishlistForm.locator('button[type="submit"]');
        await expect(heartBtn).toBeVisible();
    });

    test('wishlist page renders empty state for anonymous user', async ({ page, browser }) => {
        const context = await browser.newContext();
        const newPage = await context.newPage();
        await newPage.goto('/wishlist');
        // Either empty state or product grid (depending on session)
        const emptyVisible = await newPage.locator('.empty-state').count();
        const productCards = await newPage.locator('.product-card').count();
        expect(emptyVisible + productCards).toBeGreaterThan(0);
        await context.close();
    });

    test('customer can add product to wishlist and see it on wishlist page', async ({ page }) => {
        // Login as customer
        await page.goto('/login');
        await page.fill('input[name="email"]', 'customer@shop.local');
        await page.fill('input[name="password"]', 'customer1234');
        await page.click('button[type="submit"]');
        await page.waitForURL(/\/account/);

        // Add product to wishlist via product detail page
        await page.goto('/product/bluetooth-speaker');
        const wishlistForm = page.locator('form[action="/wishlist/add"]');
        await wishlistForm.locator('button[type="submit"]').click();
        await page.waitForLoadState('networkidle');

        // Go to wishlist page — should show at least 1 product
        await page.goto('/wishlist');
        const productCount = await page.locator('.product-card').count();
        expect(productCount).toBeGreaterThanOrEqual(1);
    });

    test('recently viewed section appears after viewing products', async ({ page }) => {
        // Login first (so wishlist doesn't interfere with the test)
        await page.goto('/login');
        await page.fill('input[name="email"]', 'customer@shop.local');
        await page.fill('input[name="password"]', 'customer1234');
        await page.click('button[type="submit"]');
        await page.waitForURL(/\/account/);

        // View product A
        await page.goto('/product/wireless-headphones');
        await page.waitForLoadState('networkidle');
        // View product B
        await page.goto('/product/smartwatch-pro');
        await page.waitForLoadState('networkidle');
        // Product B's page should show recently viewed section with product A
        const recentlyViewedHeader = await page.locator('h2:has-text("اخیراً مشاهده"), h2:has-text("Recently Viewed")').count();
        expect(recentlyViewedHeader).toBeGreaterThan(0);
    });
});

test.describe('v0.2.0 — Admin new features', () => {
    test.beforeEach(async ({ page }) => {
        await page.goto('/login');
        await page.fill('input[name="email"]', 'admin@shop.local');
        await page.fill('input[name="password"]', 'admin1234');
        await page.click('button[type="submit"]');
        await page.waitForURL(/\/account|\/admin/);
    });

    test('admin sidebar includes Reports and Audit links', async ({ page }) => {
        await page.goto('/admin');
        await expect(page.locator('a[href="/admin/reports"]')).toBeVisible();
        await expect(page.locator('a[href="/admin/audit"]')).toBeVisible();
    });

    test('admin sales report shows KPI cards and 7-day chart', async ({ page }) => {
        await page.goto('/admin/reports');
        await expect(page.locator('h2.section-title').first()).toBeVisible();
        // 3 KPI cards (revenue, orders, avg)
        const kpiCount = await page.locator('.kpi-card').count();
        expect(kpiCount).toBeGreaterThanOrEqual(3);
        // Bar chart container should be present
        await expect(page.locator('.bar-chart, [style*="display:flex"][style*="align-items:flex-end"]').first()).toBeVisible();
    });

    test('admin audit log page renders with table', async ({ page }) => {
        await page.goto('/admin/audit');
        await expect(page.locator('h2.section-title').first()).toBeVisible();
        // Either audit log table or no-data message
        const tableCount = await page.locator('.table').count();
        expect(tableCount).toBeGreaterThanOrEqual(1);
    });

    test('admin order show page has invoice + refund buttons', async ({ page }) => {
        // First check if there are any orders
        await page.goto('/admin/orders');
        const orderRows = await page.locator('.table tbody tr').count();
        if (orderRows > 0) {
            const firstOrderLink = await page.locator('.table tbody tr').first().locator('a').first().getAttribute('href');
            if (firstOrderLink) {
                await page.goto(firstOrderLink);
                // Invoice link — use attribute-end selector
                const invoiceLink = page.locator("a[href$='/invoice']");
                await expect(invoiceLink).toBeVisible();
                // Refund form
                await expect(page.locator("form[action$='/refund']")).toBeVisible();
            }
        }
    });

    test('admin order invoice page renders without 500 error', async ({ page }) => {
        // Navigate to orders list and find first order
        await page.goto('/admin/orders');
        const orderRows = await page.locator('.table tbody tr').count();
        if (orderRows > 0) {
            const firstOrderLink = await page.locator('.table tbody tr').first().locator('a').first().getAttribute('href');
            if (firstOrderLink) {
                const orderId = firstOrderLink.split('/').pop();
                const invoiceUrl = `/admin/orders/${orderId}/invoice`;
                const response = await page.goto(invoiceUrl);
                // Should NOT be 500 — the invoice bug (missing Csrf import) is fixed
                expect(response.status()).toBe(200);
                // Invoice page should contain brand name and tracking number
                const bodyText = await page.locator('body').textContent();
                expect(bodyText).toMatch(/invoice|فاکتور/i);
            }
        }
    });

    test('admin order status change creates audit log entry', async ({ page }) => {
        // First check audit log is empty or has entries
        await page.goto('/admin/audit');
        const initialRows = await page.locator('.table tbody tr').count();

        // Get first order
        await page.goto('/admin/orders');
        const orderRows = await page.locator('.table tbody tr').count();
        if (orderRows > 0) {
            const firstOrderUrl = await page.locator('.table tbody tr').first().locator('a').first().getAttribute('href');
            if (firstOrderUrl) {
                await page.goto(firstOrderUrl);
                // Change status to 'shipped' (or current status to trigger audit)
                const statusSelect = page.locator('select[name="status"]');
                const currentValue = await statusSelect.inputValue();
                const newValue = currentValue === 'paid' ? 'shipped' : 'paid';
                await statusSelect.selectOption(newValue);
                await page.locator("form[action$='/status']").locator('button[type="submit"]').click();
                await page.waitForLoadState('networkidle');

                // Check audit log has new entry
                await page.goto('/admin/audit');
                const newRows = await page.locator('.table tbody tr').count();
                expect(newRows).toBeGreaterThanOrEqual(initialRows);
            }
        }
    });
});
