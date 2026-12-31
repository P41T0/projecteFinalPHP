import { expect, test, type Page } from '@playwright/test';

const adminEmail = 'pau.tort@uvic.cat';
const adminPassword = 'provapag.123456';

async function expectSuccessfulPage(page: Page, path: string) {
    const response = await page.goto(path, { waitUntil: 'networkidle' });

    expect(response, `${path} returned no HTTP response`).not.toBeNull();
    expect(response!.status(), `${path} returned HTTP ${response!.status()}`).toBeLessThan(400);
    await expect(page.locator('body')).not.toBeEmpty();
}

async function login(page: Page) {
    await page.goto('/login');
    await page.locator('input[name="email"]').fill(adminEmail);
    await page.locator('input[name="password"]').fill(adminPassword);
    await page.locator('[data-test="login-button"]').click();
    await page.waitForLoadState('networkidle');
}

test('public and authentication pages render', async ({ page }) => {
    await expectSuccessfulPage(page, '/');

    const publicPages = [
        '/login',
        '/register',
        '/forgot-password',
    ];

    for (const path of publicPages) {
        await expectSuccessfulPage(page, path);
    }

    for (const locale of ['ca', 'es', 'en']) {
        const response = await page.goto(`/lang/${locale}`, { waitUntil: 'networkidle' });
        expect(response!.status()).toBeLessThan(400);
    }

    await page.goto('/');

    const productLinks = await page.locator('a[href*="/products/"]').evaluateAll((links) =>
        [...new Set(links.map((link) => (link as HTMLAnchorElement).pathname))]
    );

    expect(productLinks.length, 'the catalog should contain product links').toBeGreaterThan(0);

    for (const path of productLinks) {
        await expectSuccessfulPage(page, path);
    }
});

test('localization is applied consistently across pages', async ({ page }) => {
    const translations = {
        ca: {
            brand: 'Botiga electrònica',
            home: 'Inici',
            login: 'Inicia sessió al teu compte',
            forgot: 'He oblidat la contrasenya',
            buy: 'Comprar',
        },
        es: {
            brand: 'Tienda de electrónica',
            home: 'Inicio',
            login: 'Inicia sesión en tu cuenta',
            forgot: 'He olvidado la contraseña',
            buy: 'Comprar',
        },
        en: {
            brand: 'Electronics store',
            home: 'Home',
            login: 'Log in to your account',
            forgot: 'Forgot password',
            buy: 'Buy',
        },
    };

    for (const [locale, text] of Object.entries(translations)) {
        await page.goto('/login');
        await page.goto(`/lang/${locale}`);

        await expect(page.locator('html')).toHaveAttribute('lang', locale);
        await expect(page.getByText(text.brand, { exact: true }).first()).toBeVisible();
        await expect(page.getByText(text.login, { exact: true })).toBeVisible();

        await page.goto('/');
        await expect(page.locator('html')).toHaveAttribute('lang', locale);
        await expect(page.getByText(text.brand, { exact: true }).first()).toBeVisible();
        await expect(page.getByRole('heading', { name: text.home, exact: true })).toBeVisible();
        await expect(page.getByText(text.buy, { exact: true }).first()).toBeVisible();

        await page.goto('/forgot-password');
        await expect(page.locator('html')).toHaveAttribute('lang', locale);
        await expect(page.getByText(text.forgot, { exact: true }).first()).toBeVisible();
    }
});

test('protected pages require authentication', async ({ page }) => {
    const protectedPaths = [
        '/contact',
        '/cart',
        '/dashboard',
        '/settings/profile',
        '/settings/password',
        '/settings/appearance',
        '/settings/two-factor',
        '/dashboard/stores',
        '/dashboard/products',
        '/dashboard/products/create',
        '/dashboard/sections',
        '/dashboard/sections/create',
    ];

    for (const path of protectedPaths) {
        const response = await page.goto(path);
        const redirectedToLogin = /\/login(?:$|\/|\?)/.test(page.url());
        const denied = response !== null && [401, 403, 404].includes(response.status());
        expect(redirectedToLogin || denied, `${path} should require authentication`).toBe(true);
    }
});

test('authenticated account and administration pages render', async ({ page }) => {
    await login(page);

    const accountAndAdminPaths = [
        '/dashboard',
        '/contact',
        '/cart',
        '/settings/profile',
        '/settings/password',
        '/settings/appearance',
        '/settings/two-factor',
        '/dashboard/stores',
        '/dashboard/products',
        '/dashboard/products/create',
        '/dashboard/sections',
        '/dashboard/sections/create',
    ];

    for (const path of accountAndAdminPaths) {
        await expectSuccessfulPage(page, path);
    }

    const discoveredEditPaths = new Set<string>();

    for (const indexPath of ['/dashboard/stores', '/dashboard/products', '/dashboard/sections']) {
        await page.goto(indexPath);
        const editPaths = await page.locator('a[href*="/edit"]').evaluateAll((links) =>
            links.map((link) => (link as HTMLAnchorElement).pathname)
        );
        editPaths.forEach((path) => discoveredEditPaths.add(path));
    }

    expect(discoveredEditPaths.size, 'administration indexes should contain edit pages').toBeGreaterThan(0);

    for (const path of discoveredEditPaths) {
        await expectSuccessfulPage(page, path);
    }
});
