# MageOS Blog

A blog module for Mage-OS and Magento 2. Posts, categories, tags, authors, scheduled publishing, RSS, sitemap, 6 storefront widgets, SEO (meta tags, Open Graph, Twitter Cards, JSON-LD), and a full GraphQL API. Works with Luma and Hyvä themes.

**[See what it looks like →](docs/storefront.md)** — every page, desktop and mobile.

## Install

```bash
composer require mage-os/module-blog
bin/magento module:enable MageOS_Blog
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento cache:clean
```

### Hyvä storefronts

The templates here are plain semantic HTML with no Luma JavaScript, so they render on a Hyvä
theme as-is — but unstyled, because their CSS is delivered through Luma's LESS pipeline, which
Hyvä does not run.

Install the companion package for Hyvä-native templates, a Tailwind port of the same stylesheet
and a blog entry in the Hyvä main menu:

```bash
composer require mage-os/module-blog-hyva
```

See [its README](https://github.com/mage-os-lab/module-blog-hyva) for the extra build step Hyvä
needs — templates work on a cache flush, styling does not.

## Enable

The module ships disabled. Turn it on under **Stores → Configuration → MageOS → Blog → General → Enabled** (or set `mageos_blog/general/enabled = 1`).

## Key admin settings

All settings live under **Stores → Configuration → Blog → Blog**.

| Path | Purpose |
| --- | --- |
| `mageos_blog/general/enabled` | Master kill switch. Router and cron both short-circuit when off. |
| `mageos_blog/post/posts_per_page` | Listing pagination size. |
| `mageos_blog/post/default_robots` | Fallback `meta robots` value for posts that don't override it. |
| `mageos_blog/seo/og_default_type` | Default `og:type`. Usually `article`. |
| `mageos_blog/seo/json_ld_enabled` | Emit `Article` JSON-LD on post detail pages. |
| `mageos_blog/seo/twitter_site` | Twitter handle used for `twitter:site`. |
| `mageos_blog/permalink/{route,search,category,tag,author}` | Blog route and the URL segments of the search, category, tag and author pages, per store view. See [Storefront URLs](#storefront-urls). |
| `mageos_blog/sidebar/*` | Per-widget toggles for search, recent posts, category list, tag cloud, archive. |
| `mageos_blog/sitemap/{post,category,tag}/*` | Per-entity sitemap enable + `changefreq` + `priority`. |
| `mageos_blog/rss/enabled`, `mageos_blog/rss/limit` | RSS feed at `/blog/rss`. |

## Compatibility

| | PHP 8.2 | PHP 8.3 | PHP 8.4 |
| --- | --- | --- | --- |
| Magento 2.4.6 | yes | yes | — |
| Magento 2.4.7 | yes | yes | — |
| Magento 2.4.8 | — | yes | yes |
| Magento 2.4.9 | — | yes | yes |
| Hyvä 1.3+ | yes | yes | yes |
| Luma | yes | yes | yes |

Tested against Magento 2.4.6-p15, 2.4.7-p10, 2.4.8-p5, and 2.4.9, plus the equivalent Mage-OS releases.

Requires `magento/module-url-rewrite-graph-ql` for the GraphQL URL resolver integration.

## Storefront URLs

By default:

- Post: `/blog/{url-key}`
- Category: `/blog/category/{url-key}`
- Tag: `/blog/tag/{url-key}`
- Author: `/blog/author/{slug}`
- RSS: `/blog/rss`
- Search: `/blog/search?q=...`

The route (`blog`) and the `search`, `category`, `tag` and `author` segments are configurable per store view under **Stores → Configuration → Blog → Blog → Permalinks**, e.g. `/nieuws/categorie/{url-key}` on a Dutch store. Saving a new value in the admin rebuilds the URL rewrites of the affected pages and 301-redirects the old URLs. On a store with its own route, `/blog` and `/blog/search` redirect to the configured paths. The RSS feed stays at `/blog/rss`. `bin/magento config:set` triggers the same rebuild. A value imported with `app:config:import` (from `config.php`) does not: run `bin/magento mageos:blog:url-rewrite:regenerate` after the import. Configured segments are reserved: no post, category, tag or author can take one as its URL key.

Two page types can never share a segment on a store view. The check covers every store view below the scope you save, including store views that set another segment themselves. A segment is also refused on a store view where pages of another type are still served under it. To swap two segments, save them one at a time through a temporary value: `tag` → `tmp`, then `category` → `tag`, then `tag` → `category`. The redirects left on the old segment give way to the pages that move onto it.

URL rewrites are populated on save by the repository plugins in `Plugin/Repository/`, which read every path from `MageOS\Blog\Model\Url\Permalink`. When a URL key changes, the old URL 301-redirects to the new one, and keeps doing so on later saves.

## GraphQL

Queries: `blogPost`, `blogPosts`, `blogCategory`, `blogCategories`, `blogTag`, `blogTags`, `blogAuthor`, `blogAuthors`. Each list query accepts `filter`, `sort`, `pageSize`, `currentPage` and returns `items` + `page_info` + `total_count`.

Post filters: `category`, `tag`, `author`, `store` (the older `category_id`, `tag_id`, `author_id`, `store_id` keep working; sending both spellings of one filter is an error). Category and tag lists accept `store`, categories also `parent`. Filtering by a category, tag, author or parent you may not read matches nothing, exactly like an id that does not exist.

A `BlogCategory`, `BlogTag` or `BlogAuthor` also has a `posts(filter, sort, pageSize, currentPage)` field returning `BlogPosts`, so a page can load a parent and its posts in one query. It applies the same read rules as `blogPosts` (visitors only see published posts on the current store view) and the parent constraint cannot be widened by `filter`. Each nested `posts` costs a query of its own. Because `posts` closes a cycle (posts, categories, posts, ...), the page sizes of all nested `posts` fields in one request are added up and the request is rejected once they exceed 1000 posts (`NestedPostsBudget::MAX_ROWS`). The root `blogPosts` list and its own `pageSize` cap are not counted.

Mutations: `createBlogPost`, `updateBlogPost`, `deleteBlogPost` (and the equivalent for category / tag / author). Every mutation requires an admin token and passes through `Magento\Framework\AuthorizationInterface` against the entity's ACL resource (`MageOS_Blog::post`, `MageOS_Blog::category`, `MageOS_Blog::tag`, `MageOS_Blog::author`).

`urlResolver(url: "/blog/my-post")` returns `{ type: BLOG_POST, id, relative_url }`. Supported types: `BLOG_POST`, `BLOG_CATEGORY`, `BLOG_TAG`, `BLOG_AUTHOR`, and `BLOG_INDEX` / `BLOG_SEARCH` (id always 0) for the home and search pages.

`route(url: "/blog/my-post")` returns the page itself: a `BlogPost`, `BlogCategory`, `BlogTag` or `BlogAuthor` with its fields, or a `BlogIndexPage` / `BlogSearchPage` for the home and search pages. A redirect returns the page it leads to, with its `redirect_code`. Both queries answer a URL the caller may not read, such as a draft or any blog page while the blog is disabled, with null, like an unknown URL.

Full schema: `etc/schema.graphqls`. Deprecated fields, their replacements and what 2.0 removes: [docs/graphql-upgrade.md](docs/graphql-upgrade.md).

## Upgrade notes

v1.0.0 is a greenfield rewrite. There is no migration path from any v0.x fork, including the original Magefan-derived codebase that lived under this package name before the rewrite. To move off a v0 install, export content from the old admin, fresh-install v1, and re-import via the admin or GraphQL.

## Development

```bash
composer install
vendor/bin/phpunit --testsuite unit
vendor/bin/phpstan analyse --memory-limit=1G
vendor/bin/phpcs --standard=phpcs.xml.dist
vendor/bin/php-cs-fixer fix --dry-run --diff --allow-risky=yes
XDEBUG_MODE=coverage vendor/bin/infection --threads=4
```

Integration tests live under `Test/Integration/` and run in CI against a live Magento install via `graycoreio/github-actions-magento2`.

## Contributing

Issues and PRs welcome at https://github.com/mage-os-lab/module-blog. Full workflow, quality bar, and review expectations in [`CONTRIBUTING.md`](CONTRIBUTING.md). Participation governed by the [Contributor Covenant 2.1](CODE_OF_CONDUCT.md).

## Security

Security vulnerabilities: please don't open a public issue. See [`SECURITY.md`](SECURITY.md) for the private advisory flow.

## License

OSL-3.0. See `LICENSE`.

## Attribution

Design inspired by [Magefan Blog](https://magefan.com/magento2-blog-extension) (OSL-3.0). v1 is an independent implementation with no shared code.
