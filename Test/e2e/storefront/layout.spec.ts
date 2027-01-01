import type { BlogData } from '../support/data';
import { expect, expectNoSidewaysScroll, test } from '../support/test';

const pages: Record<string, (blog: BlogData) => string> = {
    'blog home': () => 'blog',
    'plain post': (blog) => `blog/${blog.plainPostKey}`,
    'post with wide content': (blog) => `blog/${blog.widePostKey}`,
    category: (blog) => `blog/category/${blog.categoryKey}`,
    'middle page of a category': (blog) => `blog/category/${blog.categoryKey}?p=2`,
    tag: (blog) => `blog/tag/${blog.tagKey}?p=2`,
    author: (blog) => `blog/author/${blog.author.slug}?p=2`,
    search: (blog) => `blog/search?q=${blog.searchWord}&p=2`,
    'search without a result': () => 'blog/search?q=zzzzqqqq',
    archive: () => 'blog/archive',
    'month of the archive': (blog) => `blog/archive?month=${blog.month}`,
};

for (const [name, path] of Object.entries(pages)) {
    test(`${name} fits the screen`, async ({ page, blog }) => {
        const response = await page.goto(path(blog));

        expect(response?.status()).toBe(200);
        await expect(page.locator('h1:visible')).toHaveCount(1);
        await expectNoSidewaysScroll(page);
    });
}

test('the sidebar is next to the posts on a large screen and below them on a small one', async ({ page }) => {
    await page.goto('blog');

    const posts = await page.locator('.mageos-blog-container').first().boundingBox();
    const sidebar = await page.locator('.mageos-blog-sidebar').boundingBox();
    if (!posts || !sidebar) {
        throw new Error('The posts or the sidebar are not visible.');
    }
    if ((page.viewportSize()?.width ?? 0) >= 1024) {
        expect(sidebar.x).toBeGreaterThanOrEqual(posts.x + posts.width);
        expect(sidebar.y).toBeLessThan(posts.y + 100);
    } else {
        expect(sidebar.y).toBeGreaterThanOrEqual(posts.y + posts.height - 1);
    }
});

test('a wide table scrolls on its own', async ({ page, blog }) => {
    await page.goto(`blog/${blog.widePostKey}`);

    // Small screens scroll the table itself, large ones the text around it.
    const scrolls = await page.locator('.mageos-blog-post__content table').evaluate((table) =>
        [table, table.parentElement as Element].some(
            (box) => box.scrollWidth > box.clientWidth && getComputedStyle(box).overflowX === 'auto'
        )
    );
    expect(scrolls).toBe(true);
});

test('every page number can be reached', async ({ page, blog }) => {
    await page.goto(`blog/category/${blog.categoryKey}?p=2`);
    const width = page.viewportSize()?.width ?? 0;
    const links = page.locator('.mageos-blog-pagination a');

    // Previous, next and five of the six numbers.
    expect(await links.count()).toBeGreaterThanOrEqual(7);
    for (const link of await links.all()) {
        const box = await link.boundingBox();
        expect(box?.x ?? -1).toBeGreaterThanOrEqual(0);
        expect((box?.x ?? 0) + (box?.width ?? 0)).toBeLessThanOrEqual(width + 1);
    }
});
