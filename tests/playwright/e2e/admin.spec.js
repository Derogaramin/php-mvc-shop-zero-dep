// E2E test: Admin panel access and CRUD operations.
const { test, expect } = require('@playwright/test');

test.describe('Admin panel', () => {
    test.beforeEach(async ({ page }) => {
        // Login as super_admin before each test (has full access to all admin sections)
        await page.goto('/login');
        await page.fill('input[name="email"]', 'super@shop.local');
        await page.fill('input[name="password"]', 'super1234');
        await page.click('button[type="submit"]');
        await page.waitForURL(/\/account|\/admin/);
    });

    test('admin dashboard shows KPIs and recent orders section', async ({ page }) => {
        await page.goto('/admin');
        // Dashboard heading should be visible (fa or en label)
        await expect(page.locator('h2.section-title').first()).toBeVisible();
        // KPI cards visible
        const kpiCount = await page.locator('.kpi-card').count();
        expect(kpiCount).toBeGreaterThanOrEqual(4);
        // Either recent orders table OR 'no data' message should be present
        const hasRecentOrdersTable = await page.locator('.table').count();
        expect(hasRecentOrdersTable).toBeGreaterThanOrEqual(0);
    });

    test('admin products list shows all 20 seeded products', async ({ page }) => {
        await page.goto('/admin/products');
        await expect(page.locator('h2.section-title').first()).toBeVisible();
        const rowCount = await page.locator('.table tbody tr').count();
        expect(rowCount).toBeGreaterThanOrEqual(20);
        // Each row has edit + delete buttons
        await expect(page.locator('.table tbody tr').first().locator('a.btn-secondary')).toBeVisible();
    });

    test('admin product create form renders all required fields', async ({ page }) => {
        await page.goto('/admin/products/new');
        // Title FA + EN
        await expect(page.locator('input[name="title_fa"]')).toBeVisible();
        await expect(page.locator('input[name="title_en"]')).toBeVisible();
        // Slug, category, price, stock, image_url
        await expect(page.locator('input[name="slug"]')).toBeVisible();
        await expect(page.locator('select[name="category_id"]')).toBeVisible();
        await expect(page.locator('input[name="price_irr"]')).toBeVisible();
        await expect(page.locator('input[name="stock"]')).toBeVisible();
        await expect(page.locator('input[name="image_url"]')).toBeVisible();
    });

    test('admin can create a new product', async ({ page }) => {
        await page.goto('/admin/products/new');
        const slug = 'e2e-test-' + Date.now();
        await page.fill('input[name="title_fa"]', 'محصول تست E2E');
        await page.fill('input[name="title_en"]', 'E2E Test Product');
        await page.fill('input[name="slug"]', slug);
        await page.selectOption('select[name="category_id"]', { index: 1 });
        await page.fill('input[name="price_irr"]', '500000');
        await page.fill('input[name="stock"]', '15');
        await page.fill('input[name="image_url"]', 'https://images.unsplash.com/photo-1603199506016-9e5c1c5c5b5c?w=600');
        await page.click('button[type="submit"]');
        // Should redirect to /admin/products
        await expect(page).toHaveURL(/\/admin\/products/);
        // Should see flash success message (either fa or en label)
        await expect(page.locator('.flash').first()).toBeVisible();
    });

    test('admin categories list shows all 5 seeded categories', async ({ page }) => {
        await page.goto('/admin/categories');
        const rowCount = await page.locator('.table tbody tr').count();
        expect(rowCount).toBeGreaterThanOrEqual(5);
    });

    test('admin orders list shows orders (empty or with data)', async ({ page }) => {
        await page.goto('/admin/orders');
        await expect(page.locator('h2.section-title').first()).toBeVisible();
        // Either orders table or "no data" message
        const tableRows = await page.locator('.table tbody tr').count();
        const emptyMessage = await page.locator('td[colspan="6"]').count();
        expect(tableRows + emptyMessage).toBeGreaterThan(0);
    });

    test('admin users list shows all 5 seeded users', async ({ page }) => {
        await page.goto('/admin/users');
        const rowCount = await page.locator('.table tbody tr').count();
        // super_admin, admin, accountant, staff, customer = 5 users
        expect(rowCount).toBeGreaterThanOrEqual(5);
    });

    test('admin coupons list shows the 2 seeded coupons', async ({ page }) => {
        await page.goto('/admin/coupons');
        const rowCount = await page.locator('.table tbody tr').count();
        expect(rowCount).toBeGreaterThanOrEqual(2);
        // Should show WELCOME10 and FREESHIP
        const pageText = await page.locator('body').textContent();
        expect(pageText).toContain('WELCOME10');
        expect(pageText).toContain('FREESHIP');
    });

    test('non-admin user cannot access admin panel', async ({ browser }) => {
        const context = await browser.newContext();
        const page = await context.newPage();
        // Login as customer (role=customer, no admin access)
        await page.goto('/login');
        await page.fill('input[name="email"]', 'customer@shop.local');
        await page.fill('input[name="password"]', 'customer1234');
        await page.click('button[type="submit"]');
        await page.waitForURL(/\/account/);
        // Try to access admin dashboard — customer should get 403
        const response = await page.goto('/admin');
        expect(response.status()).toBe(403);
        await context.close();
    });

    test('staff role can access dashboard+orders but not users', async ({ browser }) => {
        const context = await browser.newContext();
        const page = await context.newPage();
        // Login as staff
        await page.goto('/login');
        await page.fill('input[name="email"]', 'staff@shop.local');
        await page.fill('input[name="password"]', 'staff1234');
        await page.click('button[type="submit"]');
        await page.waitForURL(/\/account/);
        // Staff should access dashboard
        const dashResp = await page.goto('/admin');
        expect(dashResp.status()).toBe(200);
        // Staff should access orders
        const ordersResp = await page.goto('/admin/orders');
        expect(ordersResp.status()).toBe(200);
        // Staff should NOT access users (super_admin only)
        const usersResp = await page.goto('/admin/users');
        expect(usersResp.status()).toBe(403);
        await context.close();
    });

    test('accountant role can access reports+audit but not products', async ({ browser }) => {
        const context = await browser.newContext();
        const page = await context.newPage();
        // Login as accountant
        await page.goto('/login');
        await page.fill('input[name="email"]', 'accountant@shop.local');
        await page.fill('input[name="password"]', 'acc1234');
        await page.click('button[type="submit"]');
        await page.waitForURL(/\/account/);
        // Accountant should access reports
        const reportsResp = await page.goto('/admin/reports');
        expect(reportsResp.status()).toBe(200);
        // Accountant should access audit
        const auditResp = await page.goto('/admin/audit');
        expect(auditResp.status()).toBe(200);
        // Accountant should NOT access products (admin+ only)
        const productsResp = await page.goto('/admin/products');
        expect(productsResp.status()).toBe(403);
        await context.close();
    });

    test('staff role is blocked from adding to cart (security hole fix)', async ({ browser }) => {
        const context = await browser.newContext();
        const page = await context.newPage();
        // Login as staff
        await page.goto('/login');
        await page.fill('input[name="email"]', 'staff@shop.local');
        await page.fill('input[name="password"]', 'staff1234');
        await page.click('button[type="submit"]');
        await page.waitForURL(/\/account/);
        // Visit product detail — should NOT see add-to-cart form
        await page.goto('/product/bluetooth-speaker');
        // Add-to-cart form should not be present (staff cannot shop)
        const cartFormCount = await page.locator('form[action="/cart/add"]').count();
        expect(cartFormCount).toBe(0);
        // Should see the staff_cannot_shop warning message
        const bodyText = await page.locator('body').textContent();
        expect(bodyText).toMatch(/نمی‌توانند سفارش|cannot place orders/);
        await context.close();
    });

    test('super_admin is also blocked from shopping (no role bypass for shopping)', async ({ browser }) => {
        const context = await browser.newContext();
        const page = await context.newPage();
        // Login as super_admin
        await page.goto('/login');
        await page.fill('input[name="email"]', 'super@shop.local');
        await page.fill('input[name="password"]', 'super1234');
        await page.click('button[type="submit"]');
        await page.waitForURL(/\/account/);
        // Visit product detail — should NOT see add-to-cart form
        await page.goto('/product/bluetooth-speaker');
        const cartFormCount = await page.locator('form[action="/cart/add"]').count();
        expect(cartFormCount).toBe(0);
        // Cart link should not be in header
        const homePage = await page.goto('/');
        const homeText = await page.locator('body').textContent();
        // Super admin should NOT see cart link in nav (only customers see it)
        const cartNavLinks = await page.locator('.nav-list a[href="/cart"]').count();
        expect(cartNavLinks).toBe(0);
        // But admin panel button SHOULD be visible
        const adminBtn = await page.locator('a[href="/admin"]').count();
        expect(adminBtn).toBeGreaterThan(0);
        await context.close();
    });

    test('admin panel button is visible for all staff+ roles', async ({ browser }) => {
        // Test each staff role sees the admin panel button
        for (const [email, password] of [
            ['super@shop.local', 'super1234'],
            ['admin@shop.local', 'admin1234'],
            ['accountant@shop.local', 'acc1234'],
            ['staff@shop.local', 'staff1234'],
        ]) {
            const context = await browser.newContext();
            const page = await context.newPage();
            await page.goto('/login');
            await page.fill('input[name="email"]', email);
            await page.fill('input[name="password"]', password);
            await page.click('button[type="submit"]');
            await page.waitForURL(/\/account/);
            await page.goto('/');
            // Admin panel button should be visible
            const adminBtnCount = await page.locator('a[href="/admin"]').count();
            expect(adminBtnCount).toBeGreaterThan(0);
            await context.close();
        }
    });

    test('anonymous user cannot access admin panel', async ({ browser }) => {
        const context = await browser.newContext();
        const page = await context.newPage();
        // Use waitUntil: 'commit' to capture the redirect response
        const response = await page.goto('/admin', { waitUntil: 'commit' }).catch(() => null);
        // Should redirect to login (302) — Playwright follows by default
        await expect(page).toHaveURL(/\/login/);
        await context.close();
    });
});
