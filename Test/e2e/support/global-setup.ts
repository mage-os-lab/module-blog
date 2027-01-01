import type { FullConfig } from '@playwright/test';
import { BlogApi } from './api';
import { createBlogData } from './data';

export default async function globalSetup(config: FullConfig): Promise<() => Promise<void>> {
    const api = await BlogApi.login(config.projects[0].use.baseURL as string);
    const { data, remove } = await createBlogData(api);
    process.env.BLOG_E2E_DATA = JSON.stringify(data);

    return async () => {
        await remove();
        await api.dispose();
    };
}
