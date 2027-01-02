import { expect, test, type Page } from '@playwright/test';

const adminEmail = 'pau.tort@uvic.cat';
const adminPassword = 'provapag.123456';

async function expectSuccessfulPage(page: Page, path: string) {
    const response = await page.goto(path, { waitUntil: 'networkidle' });

    expect(response, `${path} returned no HTTP response`).not.toBeNull();
    expect(response!.status(), `${path} returned HTTP ${response!.status()}`).toBeLessThan(400);
    expect(new URL(page.url()).pathname, `${path} redirected to ${page.url()}`).toBe(path);
    await expect(page.locator('body')).not.toBeEmpty();
}

async function login(page: Page) {
    await page.goto('/login');
    await page.locator('input[name="email"]').fill(adminEmail);
    await page.locator('input[name="password"]').fill(adminPassword);
    await page.locator('[data-test="login-button"]').click();
    await expect(page).toHaveURL(/\/dashboard$/);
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

test('appearance mode controls the root theme', async ({ page }) => {
    await page.goto('/');

    await page.evaluate(() => localStorage.setItem('flux.appearance', 'dark'));
    await page.reload({ waitUntil: 'networkidle' });
    await expect(page.locator('html')).toHaveClass(/(?:^|\s)dark(?:\s|$)/);

    await page.evaluate(() => localStorage.setItem('flux.appearance', 'light'));
    await page.reload({ waitUntil: 'networkidle' });
    await expect(page.locator('html')).not.toHaveClass(/\bdark\b/);

    await page.evaluate(() => localStorage.removeItem('flux.appearance'));
    await page.reload({ waitUntil: 'networkidle' });
    await expect(page.locator('html')).toHaveClass(/(?:^|\s)(?:dark)?(?:\s|$)/);
});

test('localization is applied consistently across pages', async ({ page }) => {
    const translations = {
        ca: {
            brand: 'Botiga electrònica',
            login: 'Inicia sessió al teu compte',
            forgot: 'He oblidat la contrasenya',
            buy: 'Comprar',
        },
        es: {
            brand: 'Tienda de electrónica',
            login: 'Inicia sesión en tu cuenta',
            forgot: 'He olvidado la contraseña',
            buy: 'Comprar',
        },
        en: {
            brand: 'Electronics store',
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
        await expect(page.locator('body')).toContainText(text.buy);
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
        '/orders',
        '/dashboard',
        '/settings/profile',
        '/settings/password',
        '/settings/appearance',
        '/settings/two-factor',
        '/settings/security',
        '/dashboard/stores',
        '/dashboard/products',
        '/dashboard/products/create',
        '/dashboard/sections',
        '/dashboard/sections/create',
        '/dashboard/orders',
    ];

    for (const path of protectedPaths) {
        const response = await page.goto(path);
        const redirectedToLogin = /\/login(?:$|\/|\?)/.test(page.url());
        const denied = response !== null && [401, 403, 404].includes(response.status());
        expect(redirectedToLogin || denied, `${path} should require authentication`).toBe(true);
    }
});

test('authenticated account and administration pages render', async ({ page }) => {
    await page.goto('/lang/en');
    await login(page);

    await page.goto('/settings/two-factor');
    await expect(page).toHaveURL(/\/user\/confirm-password$/);
    await page.locator('input[name="password"]').fill(adminPassword);
    await page.locator('[data-test="confirm-password-button"]').click();
    await expect(page).toHaveURL(/\/settings\/two-factor$/);

    const accountAndAdminPaths = [
        ['/dashboard', 'Buy'],
        ['/contact', 'Contact information'],
        ['/cart', 'There are no products in your shopping list at the moment.'],
        ['/orders', 'Purchase history'],
        ['/settings/profile', 'Update your name and email address'],
        ['/settings/password', 'Ensure your account is using a long, random password to stay secure'],
        ['/settings/appearance', 'Update the appearance settings for your account'],
        ['/settings/two-factor', 'Manage your two-factor authentication settings'],
        ['/settings/security', 'Manage passwordless sign-in with passkeys'],
        ['/dashboard/stores', 'Manage stores'],
        ['/dashboard/products', 'Manage products'],
        ['/dashboard/products/create', 'Create a new product'],
        ['/dashboard/sections', 'Manage sections'],
        ['/dashboard/sections/create', 'Create a new section'],
        ['/dashboard/orders', 'Pending collections'],
    ];

    for (const [path, content] of accountAndAdminPaths) {
        await expectSuccessfulPage(page, path);
        await expect(page.locator('body'), `${path} should render its content`).toContainText(content);
    }

    for (const [indexPath, content] of [
        ['/dashboard/stores', 'Products available at the store in'],
        ['/dashboard/products', 'Edit product'],
        ['/dashboard/sections', 'Edit section'],
    ]) {
        await expectSuccessfulPage(page, indexPath);
        const editPaths = await page.locator('a[href*="/edit"]').evaluateAll((links) =>
            links.map((link) => (link as HTMLAnchorElement).pathname)
        );
        expect(editPaths.length, `${indexPath} should contain edit pages`).toBeGreaterThan(0);

        for (const path of new Set(editPaths)) {
            await expectSuccessfulPage(page, path);
            await expect(page.locator('body'), `${path} should render its content`).toContainText(content);
        }
    }
});
