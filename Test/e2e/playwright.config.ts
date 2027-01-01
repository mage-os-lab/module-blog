import { defineConfig } from '@playwright/test';

const baseURL = (process.env.PLAYWRIGHT_BASE_URL ?? 'http://localhost/').replace(/\/*$/, '/');

const phone = { width: 375, height: 740 };
const tablet = { width: 768, height: 1024 };
const desktop = { width: 1280, height: 900 };

export default defineConfig({
    testDir: './storefront',
    globalSetup: './support/global-setup.ts',
    outputDir: './test-results',
    // The tests share their posts, and one of them renames the author.
    workers: 1,
    timeout: 60_000,
    expect: { timeout: 15_000 },
    forbidOnly: !!process.env.CI,
    retries: process.env.CI ? 1 : 0,
    reporter: [
        ['list'],
        ['html', { open: 'never', outputFolder: './playwright-report' }],
        ...(process.env.CI ? [['github'] as const] : []),
    ],
    use: {
        baseURL,
        actionTimeout: 15_000,
        ignoreHTTPSErrors: true,
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
    },
    projects: [
        { name: 'desktop', use: { viewport: desktop } },
        { name: 'tablet', use: { viewport: tablet } },
        { name: 'phone', use: { viewport: phone, isMobile: true, hasTouch: true } },
    ],
});
