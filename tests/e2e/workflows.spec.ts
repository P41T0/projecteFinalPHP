import { randomUUID } from 'node:crypto';
import { expect, test, type Page } from '@playwright/test';

const testPassword = 'Browser-Test-2026!';
const adminEmail = 'pau.tort@uvic.cat';
const adminPassword = 'provapag.123456';

async function selectEnglish(page: Page) {
    await page.goto('/lang/en');
    await expect(page.locator('html')).toHaveAttribute('lang', 'en');
}

async function registerCustomer(page: Page) {
    const email = `browser-${randomUUID()}@example.test`;

    await page.goto('/register');
    await page.locator('input[name="name"]').fill('Browser Customer');
    await page.locator('input[name="email"]').fill(email);
    await page.locator('input[name="password"]').fill(testPassword);
    await page.locator('input[name="password_confirmation"]').fill(testPassword);
    await page.locator('[data-test="register-user-button"]').click();
    await expect(page).toHaveURL(/\/dashboard$/);

    return email;
}

async function signIn(page: Page, email: string, password: string) {
    await page.goto('/login');
    await page.locator('input[name="email"]').fill(email);
    await page.locator('input[name="password"]').fill(password);
    await page.locator('[data-test="login-button"]').click();
}

async function signOut(page: Page) {
    await page.locator('[data-test="sidebar-menu-button"]:visible').click();
    await page.locator('[data-test="logout-button"]:visible').click();
    await page.goto('/cart');
    await expect(page).toHaveURL(/\/login$/);
}

test.describe('browser workflows', () => {
    test.describe.configure({ timeout: 60_000 });

    test('customer opens the shopping list from navigation and removes a product', async ({ page }) => {
        await selectEnglish(page);
        await registerCustomer(page);
        await page.goto('/');

        const product = page.locator('div').filter({ has: page.getByText('IPhone 15', { exact: true }) })
            .filter({ has: page.getByRole('link', { name: 'Buy', exact: true }) }).last();
        await product.getByRole('link', { name: 'Buy', exact: true }).click();
        await page.getByRole('button', { name: 'Add to shopping list' }).click();
        await page.goto('/');
        await page.getByRole('link', { name: 'Shopping list', exact: true }).click();
        await expect(page).toHaveURL(/\/cart$/);
        await page.getByRole('button', { name: 'Remove IPhone 15 from the shopping list' }).click();
        await expect(page).toHaveURL(/\/$/);
        await page.getByRole('link', { name: 'Shopping list', exact: true }).click();
        await expect(page.getByText('There are no products in your shopping list at the moment.')).toBeVisible();
    });

    test('customer and administrator can track collection of a confirmed order', async ({ page }) => {
        await selectEnglish(page);
        const email = await registerCustomer(page);
        await page.goto('/');
        const product = page.locator('div').filter({ has: page.getByText('Chromebook', { exact: true }) })
            .filter({ has: page.getByRole('link', { name: 'Buy', exact: true }) }).last();
        await product.getByRole('link', { name: 'Buy', exact: true }).click();
        await page.getByRole('button', { name: 'Add to shopping list' }).click();
        await page.locator('select[name="store_id"]').selectOption({ label: 'Vic' });
        await page.getByRole('button', { name: 'Save changes' }).click();
        page.once('dialog', (dialog) => dialog.accept());
        await page.getByRole('button', { name: 'Confirm order' }).click();
        await expect(page).toHaveURL(/\/orders\/[^/]+$/);
        const orderId = new URL(page.url()).pathname.split('/').pop();
        if (!orderId) {
            throw new Error('The confirmed order has no identifier');
        }

        await page.getByRole('link', { name: 'Purchase history' }).click();
        await expect(page.locator('article').filter({ hasText: orderId })).toContainText('Awaiting collection');
        await signOut(page);
        await signIn(page, adminEmail, adminPassword);
        await expect(page).toHaveURL(/\/cart$/);
        await page.getByRole('link', { name: 'Pending collections' }).click();
        const pending = page.locator('article').filter({ hasText: orderId });
        await expect(pending).toContainText('Chromebook');
        await pending.getByRole('button', { name: 'Mark as collected' }).click();
        await expect(page.locator('article').filter({ hasText: orderId })).toHaveCount(0);

        await signOut(page);
        await signIn(page, email, testPassword);
        await page.getByRole('link', { name: 'Purchase history' }).click();
        await expect(page.locator('article').filter({ hasText: orderId })).toContainText('Collected');
    });

    test('customer places an order with a chosen quantity and pickup store', async ({ page }) => {
        await selectEnglish(page);
        await registerCustomer(page);
        await page.goto('/');

        const product = page.locator('div').filter({ has: page.getByText('IPhone 15', { exact: true }) })
            .filter({ has: page.getByRole('link', { name: 'Buy', exact: true }) }).last();
        await product.getByRole('link', { name: 'Buy', exact: true }).click();
        await expect(page.getByRole('heading', { name: 'IPhone 15' })).toBeVisible();
        await page.getByRole('button', { name: 'Add to shopping list' }).click();
        await expect(page).toHaveURL(/\/cart$/);

        const row = page.getByRole('row').filter({ hasText: 'IPhone 15' });
        await expect(row.getByRole('spinbutton')).toHaveValue('1');
        await row.getByRole('spinbutton').fill('2');
        await expect(page.locator('select[name="store_id"] option:checked')).not.toHaveText('Roda de Ter');
        await page.locator('select[name="store_id"]').selectOption({ label: 'Roda de Ter' });
        await page.getByRole('button', { name: 'Save changes' }).click();

        await expect(page.getByRole('row').filter({ hasText: 'IPhone 15' }).getByRole('spinbutton')).toHaveValue('2');
        await expect(page.locator('select[name="store_id"] option:checked')).toHaveText('Roda de Ter');
        await expect(page.getByText('Shopping list total: 2999.98€')).toBeVisible();

        page.once('dialog', (dialog) => dialog.accept());
        await page.getByRole('button', { name: 'Confirm order' }).click();
        await expect(page).toHaveURL(/\/orders\/[^/]+$/);
        await expect(page.getByRole('heading', { name: 'Purchase confirmed' })).toBeVisible();
        const confirmedRow = page.getByRole('row').filter({ hasText: 'IPhone 15' });
        await expect(confirmedRow.getByRole('cell')).toHaveText(['IPhone 15', '2', '1499.99€']);
        await expect(page.getByText('Order closed. The total is 2999.98 € and it will be picked up at the store in Roda de Ter.')).toBeVisible();

        await page.reload();
        await expect(page.getByRole('row').filter({ hasText: 'IPhone 15' }).getByRole('cell')).toHaveText(['IPhone 15', '2', '1499.99€']);
        await expect(page.getByText('The order was already closed. The total is 2999.98 € and it will be picked up at the store in Roda de Ter.')).toBeVisible();
    });

    test('customer can sign out, sees an invalid login error, and signs back in', async ({ page }) => {
        await selectEnglish(page);
        const email = await registerCustomer(page);
        await signOut(page);

        await signIn(page, email, 'Wrong-Password-2026!');
        await expect(page).toHaveURL(/\/login$/);
        await expect(page.getByText('Incorrect username or password.')).toBeVisible();

        await signIn(page, email, testPassword);
        await expect(page).toHaveURL(/\/cart$/);
        await expect(page.locator('[data-test="sidebar-menu-button"]:visible')).toBeVisible();

        await signOut(page);
    });

    test('administrator creates a hidden product and publishes it to the catalog', async ({ page }) => {
        await selectEnglish(page);
        await signIn(page, adminEmail, adminPassword);
        await expect(page).toHaveURL(/\/dashboard$/);
        await page.goto('/dashboard/products/create');

        const name = `Browser product ${randomUUID()}`;
        for (const locale of ['ca', 'es', 'en']) {
            await page.locator(`input[name="name_${locale}"]`).fill(name);
            await page.locator(`input[name="description_${locale}"]`).fill('Browser test product');
        }
        await page.locator('input[name="price"]').fill('12.50');
        await page.locator('select[name="section_id"]').selectOption({ label: 'Telefonia mòbil' });
        await page.getByRole('button', { name: /Save/ }).click();
        await expect(page).toHaveURL(/\/dashboard\/products$/);
        await expect(page.getByRole('link').filter({ hasText: name })).toContainText('(currently hidden)');

        await page.goto('/');
        await expect(page.getByText(name, { exact: true })).toHaveCount(0);

        await page.goto('/dashboard/products');
        await page.getByRole('link').filter({ hasText: name }).click();
        await page.locator('input[name="is_visible"]').check();
        await page.getByRole('button', { name: /Save/ }).click();
        await expect(page.getByRole('link').filter({ hasText: name })).toContainText('(currently visible)');

        await page.goto('/');
        await expect(page.getByText(name, { exact: true })).toBeVisible();
    });

    test('language selector changes the language and preserves it when navigating', async ({ page }) => {
        await page.goto('/');

        for (const locale of [
            { name: 'English', code: 'en', brand: 'Electronics store', buy: 'Buy' },
            { name: 'Español', code: 'es', brand: 'Tienda de electrónica', buy: 'Comprar' },
            { name: 'Català', code: 'ca', brand: 'Botiga electrònica', buy: 'Comprar' },
        ]) {
            await page.getByRole('button', { name: /(?:Language|Idioma) ·/ }).first().click();
            await page.getByRole('menuitem', { name: locale.name, exact: true }).click();
            await expect(page.locator('html')).toHaveAttribute('lang', locale.code);
            await expect(page.getByText(locale.brand, { exact: true }).first()).toBeVisible();

            await page.getByRole('link', { name: locale.buy, exact: true }).first().click();
            await expect(page.locator('html')).toHaveAttribute('lang', locale.code);
            await page.reload();
            await expect(page.locator('html')).toHaveAttribute('lang', locale.code);
            await page.goto('/');
            await expect(page.locator('html')).toHaveAttribute('lang', locale.code);
        }
    });

    test('a signed-in customer cannot access administration pages', async ({ page }) => {
        await selectEnglish(page);
        await registerCustomer(page);
        await expect(page.getByRole('link', { name: 'Administration' })).toHaveCount(0);

        await page.goto('/');
        const productUrl = await page.locator('a[href*="/products/"]').first().getAttribute('href');
        if (!productUrl) {
            throw new Error('The catalog product link has no URL');
        }
        const productPath = new URL(productUrl, page.url()).pathname;

        for (const path of ['/dashboard/stores', '/dashboard/products', '/dashboard/products/create', `/dashboard${productPath}/edit`, '/dashboard/sections', '/dashboard/sections/create']) {
            const response = await page.goto(path);
            expect(response?.status(), `${path} should deny a customer`).toBe(404);
        }
    });
});
