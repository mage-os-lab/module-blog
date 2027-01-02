import { randomBytes } from 'node:crypto';
import { BlogApi } from './api';

/** What the tests need to know about the posts made for this run. */
export interface BlogData {
    author: { id: number; slug: string };
    categoryId: number;
    categoryKey: string;
    tagKey: string;
    /** Found by the search page, and only on posts of this run. */
    searchWord: string;
    plainPostKey: string;
    widePostKey: string;
    /** YYYY-MM */
    month: string;
}

/** Longer than a phone is wide at heading size. */
const LONG_WORD = 'Donaudampfschifffahrtsgesellschaftskapitaen';
const MIN_PAGES = 6;

const WIDE_CONTENT = [
    '<p>A short paragraph.</p>',
    `<table><tr>${'<th>Column</th>'.repeat(14)}</tr><tr>${'<td>Some value</td>'.repeat(14)}</tr></table>`,
    `<pre><code>${'a_long_line_of_code(); '.repeat(20)}</code></pre>`,
    `<p>https://example.com/${'longaddress'.repeat(12)}</p>`,
].join('');

/**
 * Makes an author, a category, a tag and enough posts for six pages. The returned function deletes them again.
 */
export async function createBlogData(api: BlogApi): Promise<{ data: BlogData; remove: () => Promise<void> }> {
    const run = `e2e${randomBytes(4).toString('hex')}`;
    const created: Array<[path: string, id: number]> = [];
    const make = async (path: string, key: string, idField: string, entity: Record<string, unknown>) => {
        const id = Number((await api.create(path, key, entity))[idField]);
        created.push([path, id]);
        return id;
    };
    const remove = async () => {
        for (const [path, id] of created.reverse()) {
            await api.delete(path, id);
        }
    };

    try {
        const authorId = await make('authors', 'author', 'author_id', {
            name: `Author ${run}`,
            slug: `${run}-author`,
            bio: '<p>Writes about everything.</p>',
            website: 'https://example.com/',
            is_active: true,
        });
        const categoryId = await make('categories', 'category', 'category_id', {
            title: `${LONG_WORD} ${run}`,
            url_key: `${run}-category`,
            is_active: true,
            include_in_sidebar: true,
            include_in_menu: true,
            store_ids: [0],
        });
        const tagId = await make('tags', 'tag', 'tag_id', {
            title: `${LONG_WORD} ${run}`,
            url_key: `${run}-tag`,
            is_active: true,
            store_ids: [0],
        });

        const now = new Date();
        const post = (title: string, key: string, content: string, minutesAgo: number) =>
            make('posts', 'post', 'post_id', {
                title,
                url_key: key,
                content,
                short_content: `<p>Excerpt ${run}</p>`,
                status: 2,
                publish_date: new Date(now.getTime() - minutesAgo * 60_000).toISOString().slice(0, 19).replace('T', ' '),
                author_id: authorId,
                store_ids: [0],
                category_ids: [categoryId],
                tag_ids: [tagId],
            });

        const plainPostKey = `${run}-plain`;
        const plainId = await post(`A plain post ${run}`, plainPostKey, '<p>Just a paragraph.</p>', 1);
        const widePostKey = `${run}-wide`;
        const wideId = await post(`${LONG_WORD} ${run}`, widePostKey, WIDE_CONTENT, 2);
        await api.update('posts', wideId, 'post', { related_post_ids: [plainId] });

        let count = 2;
        const fill = async (until: number) => {
            for (; count < until; count++) {
                await post(`Post ${count} ${run}`, `${run}-${count}`, '<p>Just a paragraph.</p>', count + 1);
            }
        };
        // The number of posts per page is a setting of the shop: with no second page yet, add posts until there is one.
        const category = `blog/category/${run}-category`;
        let pageSize = 0;
        while (pageSize === 0) {
            await fill(count + 10);
            const cards = (await api.html(`${category}?_=${count}`)).match(/<article[^>]*class="[^"]*mageos-blog-card[ "]/g)?.length ?? 0;
            if (cards === 0) {
                throw new Error(`No posts on ${category}.`);
            }
            pageSize = cards < count ? cards : 0;
        }
        await fill(pageSize * (MIN_PAGES - 1) + 1);

        return {
            data: {
                author: { id: authorId, slug: `${run}-author` },
                categoryId,
                categoryKey: `${run}-category`,
                tagKey: `${run}-tag`,
                searchWord: run,
                plainPostKey,
                widePostKey,
                month: now.toISOString().slice(0, 7),
            },
            remove,
        };
    } catch (error) {
        await remove();
        throw error;
    }
}
