import { devices, expect, test, type Page } from '@playwright/test';

const { viewport, userAgent, deviceScaleFactor, isMobile, hasTouch } = devices['Pixel 7'];

test.use({ viewport, userAgent, deviceScaleFactor, isMobile, hasTouch });

async function expectNoHorizontalOverflow(page: Page) {
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);

    expect(overflow, `${page.url()} scrolls horizontally`).toBeLessThanOrEqual(0);
}

test('phones browse the catalog and product gallery with the bottom navigation', async ({ page }) => {
    await page.goto('/', { waitUntil: 'networkidle' });
    const navigation = page.locator('[data-test="bottom-navigation"]');
    await expect(navigation).toBeVisible();
    await expectNoHorizontalOverflow(page);

    await page.locator('li').filter({ hasText: 'IPhone 15' }).getByRole('link', { name: 'Buy', exact: true }).first().click();
    const image = page.locator('[data-test="gallery-image"]');
    await expect(image).toBeVisible();
    await expectNoHorizontalOverflow(page);

    const firstSource = await image.evaluate((element: HTMLImageElement) => element.currentSrc);
    await page.locator('[data-test="gallery-thumbnail"]').nth(1).tap();
    await expect.poll(() => image.evaluate((element: HTMLImageElement) => element.currentSrc)).not.toBe(firstSource);

    for (const path of ['/cart', '/login', '/contact']) {
        await page.goto(path);
        await expectNoHorizontalOverflow(page);
    }
});
