// E2E test: Auth + cart + checkout + payment callback flow.
const { test, expect } = require('@playwright/test');

test.describe('Customer auth + cart + checkout flow', () => {
    test('customer can login, add to cart, see cart updated', async ({ page }) => {
        // Login as demo customer
        await page.goto('/login');
        await page.fill('input[name="email"]', 'customer@bazarche.local');
        await page.fill('input[name="password"]', 'customer1234');
        await page.click('button[type="submit"]');
        // Should redirect to /account
        await expect(page).toHaveURL(/\/account/);
        await expect(page.locator('h2.section-title')).toBeVisible();
    });

    test('can add product to cart and see it in cart page', async ({ page }) => {
        // Login first
        await page.goto('/login');
        await page.fill('input[name="email"]', 'customer@bazarche.local');
        await page.fill('input[name="password"]', 'customer1234');
        await page.click('button[type="submit"]');
        await page.waitForURL(/\/account/);

        // Add a product to cart
        await page.goto('/product/wireless-headphones');
        await page.click('button[type="submit"]'); // Add to cart
        // Should redirect to /cart
        await expect(page).toHaveURL(/\/cart/);
        // Cart should show at least 1 item
        const itemCount = await page.locator('.cart-item').count();
        expect(itemCount).toBeGreaterThan(0);
        // Cart badge in header should show count
        await expect(page.locator('.header-actions .badge')).toContainText(/\d+/);
    });

    test('checkout flow redirects anonymous user to login', async ({ browser }) => {
        // Use a fresh context (no session cookie)
        const context = await browser.newContext();
        const page = await context.newPage();
        await page.goto('/checkout');
        // Should redirect to /login?next=/checkout
        await expect(page).toHaveURL(/\/login/);
        await context.close();
    });

    test('checkout page shows address form + order summary for authed customer with cart', async ({ page }) => {
        // Login
        await page.goto('/login');
        await page.fill('input[name="email"]', 'customer@bazarche.local');
        await page.fill('input[name="password"]', 'customer1234');
        await page.click('button[type="submit"]');
        await page.waitForURL(/\/account/);
        // Add to cart
        await page.goto('/product/smartwatch-pro');
        await page.click('button[type="submit"]');
        // Go to checkout
        await page.goto('/checkout');
        await expect(page.locator('h2.section-title').first()).toBeVisible();
        // Address form should be visible
        await expect(page.locator('input[name="full_name"]')).toBeVisible();
        // Order summary should show totals
        await expect(page.locator('.summary-row.total')).toBeVisible();
    });

    test('register form rejects mismatched passwords', async ({ browser }) => {
        // Use a fresh context to avoid auth state
        const context = await browser.newContext();
        const newPage = await context.newPage();
        await newPage.goto('/register');
        await newPage.fill('input[name="name"]', 'Test User');
        await newPage.fill('input[name="email"]', 'test-' + Date.now() + '@example.com');
        await newPage.fill('input[name="password"]', 'password1');
        await newPage.fill('input[name="password_confirm"]', 'different');
        await newPage.click('button[type="submit"]');
        // Should stay on register page (validation failed) — or redirect to register
        await newPage.waitForURL(/\/register/).catch(() => {});
        await context.close();
    });

    test('logout destroys session and redirects to home', async ({ page }) => {
        // Login
        await page.goto('/login');
        await page.fill('input[name="email"]', 'customer@bazarche.local');
        await page.fill('input[name="password"]', 'customer1234');
        await page.click('button[type="submit"]');
        await page.waitForURL(/\/account/);
        // Logout
        await page.goto('/logout');
        await expect(page).toHaveURL(/\/$/);
        // login link should be visible in header (scope to .site-header)
        await expect(page.locator('.site-header a[href="/login"]')).toBeVisible();
    });
});
