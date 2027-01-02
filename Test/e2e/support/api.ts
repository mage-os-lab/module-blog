import { request, type APIRequestContext } from '@playwright/test';

export type Entity = Record<string, unknown>;

/** The admin REST API of the shop under test. */
export class BlogApi {
    private constructor(private readonly http: APIRequestContext) {}

    static async login(baseURL: string): Promise<BlogApi> {
        const anonymous = await request.newContext({ baseURL, ignoreHTTPSErrors: true });
        const response = await anonymous.post('rest/all/V1/integration/admin/token', {
            data: {
                username: process.env.MAGENTO_ADMIN_USER ?? 'admin',
                password: process.env.MAGENTO_ADMIN_PASSWORD ?? 'admin123',
            },
        });
        if (!response.ok()) {
            throw new Error(`Admin login failed (${response.status()}): ${await response.text()}`);
        }
        const token = (await response.json()) as string;
        await anonymous.dispose();

        return new BlogApi(
            await request.newContext({
                baseURL,
                ignoreHTTPSErrors: true,
                extraHTTPHeaders: { Authorization: `Bearer ${token}` },
            })
        );
    }

    create(path: string, key: string, entity: Entity): Promise<Entity> {
        return this.send('post', path, { [key]: entity });
    }

    update(path: string, id: number, key: string, entity: Entity): Promise<Entity> {
        return this.send('put', `${path}/${id}`, { [key]: entity });
    }

    async delete(path: string, id: number): Promise<void> {
        await this.send('delete', `${path}/${id}`);
    }

    async html(path: string): Promise<string> {
        const response = await this.http.get(path);
        if (!response.ok()) {
            throw new Error(`GET ${path} answered ${response.status()}. Is the blog enabled?`);
        }

        return response.text();
    }

    dispose(): Promise<void> {
        return this.http.dispose();
    }

    private async send(method: 'post' | 'put' | 'delete', path: string, data?: Entity): Promise<Entity> {
        const response = await this.http[method](`rest/all/V1/blog/${path}`, { data });
        if (!response.ok()) {
            throw new Error(`${method} ${path} answered ${response.status()}: ${await response.text()}`);
        }

        return (await response.json()) as Entity;
    }
}
