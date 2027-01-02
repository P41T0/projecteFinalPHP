import { defineConfig, devices } from '@playwright/test';

const baseURL = process.env.E2E_BASE_URL || 'https://localhost:8443';

export default defineConfig({
    testDir: './tests/e2e',
    fullyParallel: false,
    workers: 1,
    reporter: [['list']],
    use: {
        ...devices['Desktop Chrome'],
        baseURL,
        ignoreHTTPSErrors: process.env.E2E_INSECURE_TLS === '1',
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
    },
});
