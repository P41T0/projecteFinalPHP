import { randomUUID } from 'node:crypto';
import { expect, test as base, type Page, type Response } from '@playwright/test';

const testPassword = 'Browser-Test-2026!';
const adminEmail = 'pau.tort@uvic.cat';
const adminPassword = 'provapag.123456';
const baseURL = process.env.E2E_BASE_URL || 'https://localhost:8443';
const ignoreHTTPSErrors = process.env.E2E_INSECURE_TLS === '1';

type MailpitMessage = {
    ID: string;
    To?: Array<{ Address: string }>;
};

async function selectEnglish(page: Page) {
    await page.goto('/lang/en');
    await expect(page.locator('html')).toHaveAttribute('lang', 'en');
}

function isLivewireUpdate(response: Response) {
    return response.request().method() === 'POST' && /livewire[^/]*\/update/.test(response.url());
}

async function addToShoppingList(page: Page) {
    await page.getByRole('button', { name: 'Add to shopping list' }).click();
    await expect(page.locator('[data-test="toast"]').first()).toBeVisible();
}

async function selectPickupStore(page: Page, town: string) {
    const select = page.locator('select[name="store_id"]');
    await expect(select).toBeVisible();
    if (await select.locator('option:checked').innerText() !== town) {
        await Promise.all([page.waitForResponse(isLivewireUpdate), select.selectOption({ label: town })]);
    }
}

async function confirmOrder(page: Page) {
    await page.getByRole('button', { name: 'Confirm order', exact: true }).click();
    await page.locator('[data-test="confirm-order-button"]').click();
}

const tinyPng = 'iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAACXBIWXMAAA7EAAAOxAGVKw4bAAAAC0lEQVQImWNgQAYAAA4AAbGa6gYAAAAASUVORK5CYII=';

// Livewire saves asynchronously, so wait for its redirect before navigating elsewhere.
async function saveAdminForm(page: Page) {
    await page.getByRole('button', { name: /Save/ }).click();
    await page.waitForURL(url => !/\/(create|edit)$/.test(url.pathname));
}

async function openEditForm(page: Page, text: string) {
    await page.getByRole('link').filter({ hasText: text }).click();
    await page.waitForURL(/\/edit$/);
}

async function waitForVerificationUrl(email: string) {
    const apiUrl = process.env.E2E_MAILPIT_API_URL;
    if (!apiUrl) {
        throw new Error('E2E_MAILPIT_API_URL must point to the E2E Mailpit API');
    }

    const deadline = Date.now() + 15_000;
    while (Date.now() < deadline) {
        const messagesResponse = await fetch(`${apiUrl}/api/v1/messages?limit=100`);
        if (!messagesResponse.ok) {
            throw new Error(`Mailpit returned HTTP ${messagesResponse.status} while listing messages`);
        }
        const payload = await messagesResponse.json() as { messages?: MailpitMessage[] };
        const message = payload.messages?.find((item) => item.To?.some((recipient) => recipient.Address === email));

        if (message) {
            const messageResponse = await fetch(`${apiUrl}/api/v1/message/${encodeURIComponent(message.ID)}`);
            if (!messageResponse.ok) {
                throw new Error(`Mailpit returned HTTP ${messageResponse.status} while reading a message`);
            }
            const content = await messageResponse.json() as { HTML?: string; Text?: string };
            const body = `${content.HTML ?? ''}\n${content.Text ?? ''}`.replace(/&amp;/g, '&');
            const link = [...body.matchAll(/href=["']([^"']+)["']/gi)]
                .map((match) => match[1])
                .find((href) => href.includes('/email/verify/'));

            if (link) {
                return new URL(link, baseURL).toString();
            }
        }

        await new Promise((resolve) => setTimeout(resolve, 200));
    }

    throw new Error(`Timed out waiting for the email-verification message sent to ${email}`);
}

async function registerCustomer(page: Page, expectedUrl: RegExp = /\/dashboard$/) {
    const email = `browser-${randomUUID()}@example.test`;

    await page.goto('/register');
    await page.locator('input[name="name"]').fill('Browser Customer');
    await page.locator('input[name="email"]').fill(email);
    await page.locator('input[name="password"]').fill(testPassword);
    await page.locator('input[name="password_confirmation"]').fill(testPassword);
    await page.locator('[data-test="register-user-button"]').click();
    await expect(page).toHaveURL(/\/email\/verify$/);
    await page.goto(await waitForVerificationUrl(email));
    await expect(page).toHaveURL(expectedUrl);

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

const test = base.extend<{}, { adminPage: Page }>({
    adminPage: [async ({ browser }, use) => {
        const context = await browser.newContext({ baseURL, ignoreHTTPSErrors });
        try {
            const page = await context.newPage();
            await selectEnglish(page);
            await signIn(page, adminEmail, adminPassword);
            await expect(page, 'administrator sign-in should succeed').toHaveURL(/\/dashboard$/);
            await use(page);
        } finally {
            await context.close();
        }
    }, { scope: 'worker' }],
});

test.describe('browser workflows', () => {
    test.describe.configure({ timeout: 60_000 });

    test('customer opens the shopping list from navigation and removes a product', async ({ page }) => {
        await selectEnglish(page);
        await registerCustomer(page);
        await page.goto('/');

        const product = page.locator('div').filter({ has: page.getByText('IPhone 15', { exact: true }) })
            .filter({ has: page.getByRole('link', { name: 'Buy', exact: true }) }).last();
        await product.getByRole('link', { name: 'Buy', exact: true }).click();
        await addToShoppingList(page);
        await page.goto('/');
        await expect(page.locator('[data-test="cart-count"]:visible').first()).toHaveText('1');
        await page.getByRole('link', { name: 'Shopping list', exact: true }).click();
        await expect(page).toHaveURL(/\/cart$/);
        await page.getByRole('button', { name: 'Remove IPhone 15 from the shopping list' }).click();
        await expect(page.getByText('There are no products in your shopping list at the moment.')).toBeVisible();
        await expect(page.locator('[data-test="cart-count"]:visible')).toHaveCount(0);
    });

    test('customer and administrator can track collection of a confirmed order', async ({ page, adminPage }) => {
        await selectEnglish(page);
        await registerCustomer(page);
        await page.goto('/');
        const product = page.locator('div').filter({ has: page.getByText('Chromebook', { exact: true }) })
            .filter({ has: page.getByRole('link', { name: 'Buy', exact: true }) }).last();
        await product.getByRole('link', { name: 'Buy', exact: true }).click();
        await addToShoppingList(page);
        await page.goto('/cart');
        await selectPickupStore(page, 'Vic');
        await confirmOrder(page);
        await expect(page).toHaveURL(/\/orders\/[^/]+$/);
        const orderId = new URL(page.url()).pathname.split('/').pop();
        if (!orderId) {
            throw new Error('The confirmed order has no identifier');
        }

        await page.locator('#main-content').getByRole('link', { name: 'Purchase history' }).click();
        await expect(page.locator('article').filter({ hasText: orderId })).toContainText('Awaiting collection');
        await adminPage.goto('/dashboard');
        await adminPage.getByRole('link', { name: 'Pending collections' }).click();
        const pending = adminPage.locator('article').filter({ hasText: orderId });
        await expect(pending).toContainText('Chromebook');
        await pending.getByRole('button', { name: 'Mark as collected' }).click();
        await expect(adminPage.locator('article').filter({ hasText: orderId })).toHaveCount(0);

        await page.reload();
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
        await addToShoppingList(page);
        await page.getByRole('link', { name: 'Shopping list', exact: true }).click();
        await expect(page).toHaveURL(/\/cart$/);

        const row = page.locator('[data-test="cart-line"]').filter({ hasText: 'IPhone 15' });
        await expect(row.getByRole('spinbutton')).toHaveValue('1');
        await row.getByRole('button', { name: 'Increase quantity of IPhone 15' }).click();
        await expect(row.getByRole('spinbutton')).toHaveValue('2');
        await expect(page.locator('select[name="store_id"] option:checked')).not.toHaveText('Roda de Ter');
        await selectPickupStore(page, 'Roda de Ter');

        await page.reload();
        await expect(row.getByRole('spinbutton')).toHaveValue('2');
        await expect(page.locator('select[name="store_id"] option:checked')).toHaveText('Roda de Ter');
        await expect(page.getByText('Shopping list total: 2999.98€')).toBeVisible();

        await confirmOrder(page);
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

    test('administrator creates a hidden product and publishes it to the catalog', async ({ adminPage: page }) => {
        await page.goto('/dashboard/products/create');

        const name = `Browser product ${randomUUID()}`;
        for (const locale of ['ca', 'es', 'en']) {
            await page.locator(`input[name="name_${locale}"]`).fill(name);
            await page.locator(`input[name="description_${locale}"]`).fill('Browser test product');
        }
        await page.locator('input[name="price"]').fill('12.50');
        await page.locator('select[name="section_id"]').selectOption({ label: 'Mobile telephony' });
        await page.locator('input[type="file"]').setInputFiles(['first.png', 'second.png'].map(file => ({
            name: file,
            mimeType: 'image/png',
            buffer: Buffer.from(tinyPng, 'base64'),
        })));
        const previews = page.locator('[data-test="new-image"] img');
        await expect(previews).toHaveCount(2);
        await expect(previews.first()).toHaveJSProperty('naturalWidth', 2);
        await saveAdminForm(page);
        await expect(page).toHaveURL(/\/dashboard\/products$/);
        await expect(page.getByRole('link').filter({ hasText: name })).toContainText('(currently hidden)');

        await page.goto(`/?q=${encodeURIComponent(name)}`);
        await expect(page.getByText(name, { exact: true })).toHaveCount(0);

        await page.goto('/dashboard/products');
        await openEditForm(page, name);
        await expect(page.locator('[data-test="gallery-image"]')).toHaveCount(2);
        await page.locator('input[name="is_visible"]').check();
        await saveAdminForm(page);
        await expect(page.getByRole('link').filter({ hasText: name })).toContainText('(currently visible)');

        await page.goto(`/?q=${encodeURIComponent(name)}`);
        await expect(page.getByText(name, { exact: true })).toBeVisible();
    });

    test('hiding a product warns the administrator and removes it from a customer cart', async ({ adminPage: page, page: customer }) => {
        await page.goto('/dashboard/products/create');
        // The admin list is paginated and sorted by name, so the digit keeps it on the first page.
        const name = `0 Hidden cart product ${randomUUID()}`;
        for (const locale of ['ca', 'es', 'en']) {
            await page.locator(`input[name="name_${locale}"]`).fill(name);
            await page.locator(`input[name="description_${locale}"]`).fill('Browser test product');
        }
        await page.locator('input[name="price"]').fill('12.50');
        await page.locator('select[name="section_id"]').selectOption({ label: 'Mobile telephony' });
        await saveAdminForm(page);
        await openEditForm(page, name);
        const editUrl = page.url();
        await expect(page.getByText('Hiding this product or moving it to a hidden section removes it from all open shopping lists. Confirmed orders are not changed.')).toBeVisible();
        await page.locator('input[name="is_visible"]').check();
        await saveAdminForm(page);
        await selectEnglish(customer);
        await registerCustomer(customer);
        await customer.goto(`/?q=${encodeURIComponent(name)}`);
        const product = customer.locator('div').filter({ has: customer.getByText(name, { exact: true }) })
            .filter({ has: customer.getByRole('link', { name: 'Buy', exact: true }) }).last();
        await product.getByRole('link', { name: 'Buy', exact: true }).click();
        await addToShoppingList(customer);
        await customer.goto('/cart');
        await expect(customer.locator('[data-test="cart-line"]').filter({ hasText: name })).toBeVisible();
        await page.goto(editUrl);
        await page.locator('input[name="is_visible"]').uncheck();
        await saveAdminForm(page);
        await customer.reload();
        await expect(customer).toHaveURL(/\/cart$/);
        await expect(customer.getByText('There are no products in your shopping list at the moment.')).toBeVisible();
    });

    test('concurrent cart additions cannot retain hidden products or products in hidden sections', async ({ adminPage: page, browser }) => {
        const sectionName = `Concurrent section ${randomUUID()}`;
        await page.goto('/dashboard/sections/create');
        for (const locale of ['ca', 'es', 'en']) {
            await page.locator(`input[name="name_${locale}"]`).fill(sectionName);
            await page.locator(`input[name="description_${locale}"]`).fill('Browser test section');
        }
        await saveAdminForm(page);
        await openEditForm(page, sectionName);
        const sectionEditUrl = page.url();
        await page.locator('input[name="is_visible"]').check();
        await saveAdminForm(page);
        await page.goto('/dashboard/products/create');
        const name = `Concurrent cart product ${randomUUID()}`;
        for (const locale of ['ca', 'es', 'en']) {
            await page.locator(`input[name="name_${locale}"]`).fill(name);
            await page.locator(`input[name="description_${locale}"]`).fill('Browser test product');
        }
        await page.locator('input[name="price"]').fill('12.50');
        await page.locator('select[name="section_id"]').selectOption({ label: sectionName });
        await saveAdminForm(page);
        await openEditForm(page, name);
        const editUrl = page.url();
        const productId = new URL(editUrl).pathname.split('/').at(-2);
        if (!productId) {
            throw new Error('The product has no identifier');
        }

        const customerContext = await browser.newContext({ baseURL, ignoreHTTPSErrors });
        try {
            const customer = await customerContext.newPage();
            await selectEnglish(customer);
            await registerCustomer(customer);
            for (const hideUrl of [editUrl, sectionEditUrl]) {
                const listed = page.getByRole('link').filter({ hasText: hideUrl === editUrl ? name : sectionName });
                for (let i = 0; i < 5; i++) {
                    await page.goto(hideUrl);
                    await page.locator('input[name="is_visible"]').check();
                    await saveAdminForm(page);
                    await expect(listed).toBeVisible();
                    await customer.goto(`/products/${productId}`);
                    await page.goto(hideUrl);
                    await page.locator('input[name="is_visible"]').uncheck();
                    await Promise.all([
                        customer.waitForResponse(isLivewireUpdate),
                        customer.getByRole('button', { name: 'Add to shopping list' }).click(),
                        saveAdminForm(page),
                    ]);
                    await expect(listed).toBeVisible();
                    await customer.goto('/cart');
                    await expect(customer.getByText('There are no products in your shopping list at the moment.')).toBeVisible();
                }
                await page.goto(hideUrl);
                await page.locator('input[name="is_visible"]').check();
                await saveAdminForm(page);
                await expect(listed).toBeVisible();
            }
        } finally {
            await customerContext.close();
        }
    });

    test('concurrent confirmation and hiding preserves an order only if confirmation wins', async ({ adminPage: page, browser }) => {
        await page.goto('/');
        const product = page.locator('div').filter({ has: page.getByText('IPhone 15', { exact: true }) })
            .filter({ has: page.getByRole('link', { name: 'Buy', exact: true }) }).last();
        const productUrl = await product.getByRole('link', { name: 'Buy', exact: true }).getAttribute('href');
        if (!productUrl) {
            throw new Error('The product has no URL');
        }
        const productId = new URL(productUrl, page.url()).pathname.split('/').pop();
        if (!productId) {
            throw new Error('The product has no identifier');
        }
        const editUrl = `/dashboard/products/${productId}/edit`;
        const customerContext = await browser.newContext({ baseURL, ignoreHTTPSErrors });
        try {
            const customer = await customerContext.newPage();
            await selectEnglish(customer);
            await registerCustomer(customer);
            for (let i = 0; i < 4; i++) {
                await page.goto(editUrl);
                await page.locator('input[name="is_visible"]').check();
                await saveAdminForm(page);
                await customer.goto(productUrl);
                await addToShoppingList(customer);
                await customer.goto('/cart');
                await selectPickupStore(customer, 'Vic');
                await page.goto(editUrl);
                await page.locator('input[name="is_visible"]').uncheck();
                await customer.getByRole('button', { name: 'Confirm order', exact: true }).click();
                await Promise.all([
                    customer.waitForResponse(isLivewireUpdate),
                    customer.locator('[data-test="confirm-order-button"]').click(),
                    saveAdminForm(page),
                ]);

                const confirmed = customer.getByRole('row').filter({ hasText: 'IPhone 15' });
                const emptied = customer.getByText('There are no products in your shopping list at the moment.');
                await expect(confirmed.or(emptied)).toBeVisible();
                await expect(customer).toHaveURL(await confirmed.isVisible() ? /\/orders\/[^/]+$/ : /\/cart$/);
            }
        } finally {
            await customerContext.close();
            await page.goto(editUrl);
            await page.locator('input[name="is_visible"]').check();
            await saveAdminForm(page);
        }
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
