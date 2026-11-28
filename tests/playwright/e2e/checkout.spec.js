// E2E test: Full end-to-end purchase flow including mock payment gateway.
// Verifies: cart → checkout → place order → mock gateway → callback → success.
const { test, expect } = require('@playwright/test');

test.describe('Full purchase → payment flow', () => {
    test('customer can place an order and complete mock payment', async ({ page }) => {
        // 1. Login as customer
        await page.goto('/login');
        await page.fill('input[name="email"]', 'customer@bazarche.local');
        await page.fill('input[name="password"]', 'customer1234');
        await page.click('button[type="submit"]');
        await page.waitForURL(/\/account/);

        // 2. Add a product to cart
        await page.goto('/product/bluetooth-speaker');
        await page.click('button[type="submit"]');
        await expect(page).toHaveURL(/\/cart/);
        await expect(page.locator('.cart-item')).toHaveCount(1);

        // 3. Go to checkout
        await page.goto('/checkout');
        await expect(page.locator('h2.section-title')).toBeVisible();

        // 4. Fill address form
        await page.fill('input[name="full_name"]', 'E2E Customer');
        await page.fill('input[name="phone"]', '09120000000');
        await page.fill('input[name="line1"]', 'Tehran');
        await page.fill('input[name="city"]', 'Tehran');
        await page.fill('input[name="postal_code"]', '1234567890');
        // Submit address form and wait for the POST to complete + redirect.
        // Use waitForLoadState('networkidle') after click — the click triggers
        // a POST that returns a 302 redirect back to /checkout; we need to wait
        // for the GET on /checkout to finish before clicking Place Order.
        await page.locator('form[action="/checkout/address"]').locator('button[type="submit"]').click();
        await page.waitForLoadState('networkidle');
        // Verify the address-saved flash is present (proves the POST went through)
        await expect(page.locator('.flash').first()).toBeVisible();

        // 5. Place order (POST /checkout/place) — should redirect to mock gateway
        const placeForm = page.locator('form[action="/checkout/place"]');
        await placeForm.locator('button[type="submit"]').click();
        await page.waitForLoadState('networkidle');

        // 6. Should be on mock payment gateway page
        await expect(page).toHaveURL(/\/payment\/mock-redirect/);
        await expect(page.locator('h1')).toContainText('درگاه پرداخت');
        // Should show order number and amount
        await expect(page.locator('body')).toContainText(/#\d+/);

        // 7. Click Pay Now (button inside the form action=/payment/mock-pay)
        await page.locator('form[action="/payment/mock-pay"]').locator('button[type="submit"]').click();

        // 8. Should land on payment success page
        await expect(page).toHaveURL(/\/payment\/callback/);
        await expect(page.locator('h1')).toContainText('پرداخت موفق');
        // Should show tracking number starting with BZ-
        const bodyText = await page.locator('body').textContent();
        expect(bodyText).toMatch(/BZ-\d{8}-\d{5}/);
        // Should show gateway ref
        expect(bodyText).toMatch(/MCK-[A-F0-9]{12}/);
    });

    test('payment callback is idempotent on second hit', async ({ page }) => {
        // Login + add to cart + checkout + pay
        await page.goto('/login');
        await page.fill('input[name="email"]', 'customer@bazarche.local');
        await page.fill('input[name="password"]', 'customer1234');
        await page.click('button[type="submit"]');
        await page.waitForURL(/\/account/);

        await page.goto('/product/4k-webcam');
        await page.click('button[type="submit"]');
        await page.goto('/checkout');
        await page.fill('input[name="full_name"]', 'E2E Idempotency Test');
        await page.fill('input[name="phone"]', '09120000001');
        await page.fill('input[name="line1"]', 'Tehran');
        await page.fill('input[name="city"]', 'Tehran');
        await page.locator('form[action="/checkout/address"]').locator('button[type="submit"]').click();
        await page.waitForLoadState('networkidle');
        await expect(page.locator('.flash').first()).toBeVisible();
        const placeForm = page.locator('form[action="/checkout/place"]');
        await placeForm.locator('button[type="submit"]').click();
        await page.waitForLoadState('networkidle');

        await expect(page).toHaveURL(/\/payment\/mock-redirect/);
        const callbackUrl = await page.evaluate(() => {
            // Read the form action to find the callback URL we're about to hit
            const form = document.querySelector('form[action="/payment/mock-pay"]');
            const orderId = form?.querySelector('input[name="order_id"]')?.value;
            const amount = form?.querySelector('input[name="amount"]')?.value;
            const sig = form?.querySelector('input[name="sig"]')?.value;
            return `/payment/callback?order_id=${orderId}&amount=${amount}&sig=${sig}`;
        });
        // Click pay to do first callback
        await page.locator('form[action="/payment/mock-pay"]').locator('button[type="submit"]').click();
        await expect(page).toHaveURL(/\/payment\/callback/);
        await expect(page.locator('h1')).toContainText('پرداخت موفق');

        // Now hit the callback URL again — should return same success without creating duplicate payment
        await page.goto(callbackUrl);
        await expect(page.locator('h1')).toContainText('پرداخت موفق');
    });

    test('payment callback with bad signature is rejected', async ({ page }) => {
        // Direct hit with tampered sig
        await page.goto('/payment/callback?order_id=1&amount=100&sig=tamperedbad signature');
        // Page should render (200) but show payment failure (fa label)
        await expect(page.locator('h1')).toContainText('پرداخت ناموفق');
    });
});
