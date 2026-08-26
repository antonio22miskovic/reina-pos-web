import { defineConfig, devices } from '@playwright/test'

/**
 * Configuración Playwright para apps/marketing.
 *
 * Asume que el dev server corre en http://127.0.0.1:3000.
 * Se ejecuta con: npx playwright test
 */
export default defineConfig({
    testDir: './tests/e2e',
    timeout: 30_000,
    expect: { timeout: 5_000 },
    fullyParallel: true,
    retries: 0,
    workers: 1,
    reporter: [['list']],
    use: {
        baseURL: 'http://127.0.0.1:3000',
        trace: 'off',
        screenshot: 'only-on-failure',
        video: 'off',
    },
    projects: [
        { name: 'chromium', use: { ...devices['Desktop Chrome'] } },
    ],
})