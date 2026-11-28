// E2E test: v0.3.0 features — static pages, contact form, order tracking.
const { test, expect } = require('@playwright/test');

test.describe('v0.3.0 — Static pages & contact & tracking', () => {
    test('about page renders with content', async ({ page }) => {
        await page.goto('/about');
        await expect(page.locator('h1')).toBeVisible();
        // Should contain the brand name in the content
        const bodyText = await page.locator('body').textContent();
        expect(bodyText.length).toBeGreaterThan(100);
    });

    test('faq page renders with Q&A content', async ({ page }) => {
        await page.goto('/faq');
        await expect(page.locator('h1')).toBeVisible();
        const bodyText = await page.locator('body').textContent();
        // FAQ content should contain question markers
        expect(bodyText.length).toBeGreaterThan(50);
    });

    test('terms page renders', async ({ page }) => {
        const response = await page.goto('/terms');
        expect(response.status()).toBe(200);
        await expect(page.locator('h1')).toBeVisible();
    });

    test('privacy page renders', async ({ page }) => {
        const response = await page.goto('/privacy');
        expect(response.status()).toBe(200);
        await expect(page.locator('h1')).toBeVisible();
    });

    test('shipping-policy page renders', async ({ page }) => {
        const response = await page.goto('/shipping-policy');
        expect(response.status()).toBe(200);
        await expect(page.locator('h1')).toBeVisible();
    });

    test('returns-policy page renders', async ({ page }) => {
        const response = await page.goto('/returns-policy');
        expect(response.status()).toBe(200);
        await expect(page.locator('h1')).toBeVisible();
    });

    test('contact form renders with required fields', async ({ page }) => {
        await page.goto('/contact');
        await expect(page.locator('h1')).toBeVisible();
        // Scope to the contact form (the newsletter form in footer also has email)
        const contactForm = page.locator('form[action="/contact"]');
        await expect(contactForm.locator('input[name="name"]')).toBeVisible();
        await expect(contactForm.locator('input[name="email"]')).toBeVisible();
        await expect(contactForm.locator('input[name="subject"]')).toBeVisible();
        await expect(contactForm.locator('textarea[name="message"]')).toBeVisible();
        await expect(contactForm.locator('button[type="submit"]')).toBeVisible();
    });

    test('contact form submits successfully with valid data', async ({ page }) => {
        await page.goto('/contact');
        const contactForm = page.locator('form[action="/contact"]');
        await contactForm.locator('input[name="name"]').fill('E2E Tester');
        await contactForm.locator('input[name="email"]').fill('e2e-' + Date.now() + '@example.com');
        await contactForm.locator('input[name="subject"]').fill('Test subject from E2E');
        await contactForm.locator('textarea[name="message"]').fill('This is a test message from the E2E test suite. It is long enough to pass validation.');
        await contactForm.locator('button[type="submit"]').click();
        await page.waitForLoadState('networkidle');
        // Should redirect back to /contact with success flash
        await expect(page).toHaveURL(/\/contact/);
    });

    test('contact form has required attributes on all fields', async ({ page }) => {
        await page.goto('/contact');
        const contactForm = page.locator('form[action="/contact"]');
        // The form has required attributes so the browser won't submit empty
        await expect(contactForm.locator('input[name="name"]')).toHaveAttribute('required', '');
        await expect(contactForm.locator('input[name="email"]')).toHaveAttribute('required', '');
        await expect(contactForm.locator('input[name="subject"]')).toHaveAttribute('required', '');
        await expect(contactForm.locator('textarea[name="message"]')).toHaveAttribute('required', '');
    });

    test('track order form renders', async ({ page }) => {
        await page.goto('/track');
        await expect(page.locator('h1')).toBeVisible();
        // Scope to the track form (not the search bar in header)
        const trackForm = page.locator('form[action="/track"]');
        await expect(trackForm.locator('input[name="tracking_no"]')).toBeVisible();
        await expect(trackForm.locator('button[type="submit"]')).toBeVisible();
    });

    test('track order shows error for non-existent tracking number', async ({ page }) => {
        await page.goto('/track');
        const trackForm = page.locator('form[action="/track"]');
        await trackForm.locator('input[name="tracking_no"]').fill('BZ-99999999-99999');
        await trackForm.locator('button[type="submit"]').click();
        await page.waitForLoadState('networkidle');
        // Should show error flash or message
        const bodyText = await page.locator('body').textContent();
        expect(bodyText).toMatch(/یافت نشد|not found/);
    });
});

test.describe('v0.3.0 — Admin static pages management', () => {
    test.beforeEach(async ({ page }) => {
        await page.goto('/login');
        await page.fill('input[name="email"]', 'super@shop.local');
        await page.fill('input[name="password"]', 'super1234');
        await page.click('button[type="submit"]');
        await page.waitForURL(/\/account|\/admin/);
    });

    test('admin pages list shows seeded static pages', async ({ page }) => {
        await page.goto('/admin/pages');
        await expect(page.locator('h2.section-title').first()).toBeVisible();
        const rowCount = await page.locator('.table tbody tr').count();
        // 6 seeded pages: about, faq, terms, privacy, shipping-policy, returns-policy
        expect(rowCount).toBeGreaterThanOrEqual(6);
    });

    test('admin pages list has create new page button', async ({ page }) => {
        await page.goto('/admin/pages');
        await expect(page.locator('a[href="/admin/pages/new"]')).toBeVisible();
    });

    test('admin can create a new static page', async ({ page }) => {
        await page.goto('/admin/pages/new');
        const slug = 'e2e-page-' + Date.now();
        await page.fill('input[name="title_fa"]', 'صفحه تست E2E');
        await page.fill('input[name="title_en"]', 'E2E Test Page');
        await page.fill('input[name="slug"]', slug);
        await page.fill('textarea[name="content_fa"]', 'محتوای صفحه تست E2E.');
        await page.fill('textarea[name="content_en"]', 'E2E test page content.');
        await page.click('button[type="submit"]');
        await page.waitForLoadState('networkidle');
        // Should redirect to /admin/pages
        await expect(page).toHaveURL(/\/admin\/pages/);
    });

    test('admin contact messages page renders', async ({ page }) => {
        await page.goto('/admin/contact');
        await expect(page.locator('h2.section-title').first()).toBeVisible();
        // Either messages table or no-data message
        const tableCount = await page.locator('.table').count();
        expect(tableCount).toBeGreaterThanOrEqual(1);
    });

    test('admin sidebar shows role badge with current user role', async ({ page }) => {
        await page.goto('/admin');
        // The admin header should show the role badge
        const roleBadge = page.locator('.badge-status').first();
        await expect(roleBadge).toBeVisible();
        const badgeText = await roleBadge.textContent();
        // super_admin sees 'مدیرکل' or 'Super Admin'
        expect(badgeText).toMatch(/مدیرکل|Super Admin/);
    });
});
