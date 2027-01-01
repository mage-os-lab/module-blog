import { expect, test as base, type Page } from '@playwright/test';
import type { BlogData } from './data';

/** Gives the tests the posts of this run, and fails a test when a script on the page throws. */
export const test = base.extend<{ blog: BlogData; noScriptErrors: void }>({
    blog: async ({}, use) => {
        await use(JSON.parse(process.env.BLOG_E2E_DATA as string) as BlogData);
    },
    noScriptErrors: [
        async ({ page }, use) => {
            const errors: string[] = [];
            page.on('pageerror', (error) => errors.push(error.message));
            await use();
            expect(errors).toEqual([]);
        },
        { auto: true },
    ],
});

export { expect };

export async function expectNoSidewaysScroll(page: Page): Promise<void> {
    const { content, screen } = await page.evaluate(() => ({
        content: document.documentElement.scrollWidth,
        screen: document.documentElement.clientWidth,
    }));
    expect(content, 'width of the page').toBeLessThanOrEqual(screen + 1);
}
