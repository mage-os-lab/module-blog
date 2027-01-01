# MageOS Blog

A blog module for Mage-OS and Magento 2. Posts, categories, tags, authors, scheduled publishing, RSS, sitemap, 6 storefront widgets, SEO (meta tags, Open Graph, Twitter Cards, JSON-LD), GraphQL, and an admin REST API. Works with Luma and Hyvä themes.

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
| `mageos_blog/general/show_in_menu` | Blog link and categories in the main menu, off by default. See [Main menu](#main-menu). |
| `mageos_blog/index/{title,intro,meta_title,meta_description}` | Heading, intro text and meta tags of the blog home, per store view. The title also names the blog in breadcrumbs and the RSS feed. |
| `mageos_blog/post/posts_per_page` | Listing pagination size. |
| `mageos_blog/post/default_robots` | Fallback `meta robots` value for posts that don't override it. |
| `mageos_blog/seo/og_default_type` | Default `og:type`, one of the [global types](https://ogp.me/#types). Usually `article`. |
| `mageos_blog/seo/json_ld_enabled` | Emit `Article` JSON-LD on post detail pages. |
| `mageos_blog/seo/twitter_site` | Twitter handle used for `twitter:site`. |
| `mageos_blog/permalink/{route,search,archive,category,tag,author}` | Blog route and the URL segments of the search, archive, category, tag and author pages, per store view. See [Storefront URLs](#storefront-urls). |
| `mageos_blog/sidebar/*` | Switch and position of each sidebar widget, and the number of recent posts. See [Sidebar](#sidebar). |
| `mageos_blog/sitemap/{post,category,tag,author,index}/*` | Per-entity sitemap enable + `changefreq` + `priority`. |
| `mageos_blog/rss/enabled`, `mageos_blog/rss/limit` | RSS feed at `/blog/rss`, with the posts of the store view. |

## Publishing for a limited time

Set an **Unpublish Date** in the post form, and cron changes the post to **Archived** at that time. It leaves the lists, the sitemap and the feed, and its URL gives a 404. The date has to be after the publish date. Publishing an archived post again clears a past date. REST and GraphQL expose the field as `unpublish_date`, in UTC.

## Duplicating a post

**Duplicate** in the post form or in the grid opens a copy as a draft, with its own URL key. It keeps the texts, images, categories, tags, related items and store views. Dates, views, translations and **Featured** are not copied.

## Changing many posts at once

Select posts in the grid and use **Actions** to publish or unpublish them, add them to a category, remove them from one or change their author. Adding a category keeps the others.

## Main menu

Switch on **Stores → Configuration → Blog → Blog → General → Show in Main Menu** to add a **Blog** link to the main menu. It is off by default and can differ per store view. The blog categories with **Include in Menu** come below it, nested like in the admin and sorted by position. A category whose parent is not in the menu moves up to the first level.

It works on Luma, and on Hyvä with the companion package. Hyvä's standard menu shows one level below **Blog**.

## Sidebar

Every blog page has a sidebar with a search box, the recent posts, the categories, a tag cloud and the archive. Switch each one off or move it under **Stores → Configuration → Blog → Blog → Sidebar**. With all of them off there is no sidebar. On small screens it comes below the content.

- **Categories** lists the ones with **Include in Sidebar**, with the number of posts.
- **Tag cloud** shows the 30 most used tags. Tags without posts are left out.
- **Archive** links the 12 newest months with posts. `/blog/archive` lists all of them.

To add a block of your own, put it into `mageos_blog.sidebar` in `blog_default.xml` and give it a `sort_order` argument.

## Featured posts

Switch on **Featured** in the post form, or edit the column in the post grid. Featured posts come first on the blog home and on their category pages, newest first, with a "Featured" label. Tag, author and search pages keep their order. GraphQL and REST expose the field as `is_featured`.

## Previewing a post

**Preview** in the post form opens the last saved version on the storefront, whatever its status. With several store views, the arrow next to the button lists them. **Save and Continue Edit** saves without leaving the form, here and in the category, tag and author forms.

The link is signed and works for one hour, for anyone who has it, so it can be sent to a colleague for review. The page is never cached, tells search engines not to index it and does not count views. Rotating the encryption key ends all links at once.

## Translations

To give a store view its own post, open a post and choose the store view at the top of the form. The list shows what each store view uses: its own version, a shared post or nothing.

- **Create version** copies the post as a draft for that store view. The storefront keeps the shared post until you publish the draft.
- **Link existing post** is for translations you already have. **Stores > Translations** in the form does the same for several posts at once.

The link works in both directions. Then:

- the pages of all of them get `hreflang` tags, with `x-default` for the default store view
- Magento's language switcher opens the translation instead of the home page

A store view shows one post of the group. When a translation is published, its store view is taken off the shared post, and the old URL redirects to the translation. "All Store Views" then becomes a list of the other store views, so a store view you add later has to be selected. Unpublished translations are left out until they are published. When store views share a locale, the `hreflang` tag points to the first one, starting with the default store view. REST exposes the field as `translation_ids`.

To print the tags with another module, remove the block `mageos_blog.post.hreflang`.

## Authors

A post can have no author. Inactive authors can't be picked, but a post keeps the one it has. The Twitter, LinkedIn and website fields of an author take a full `https://` address; the form, REST and GraphQL refuse anything else. Values saved before this check stay until they are changed.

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

GraphQL routing requires `Magento_UrlRewriteGraphQl` and `Magento_StoreGraphQl`. The admin REST API requires `Magento_Webapi`. Composer installs all three packages.
On Mage-OS Minimal 4.1.0, also run `composer require "spomky-labs/aes-key-wrap:^7.0"` for the
[missing token dependency](https://github.com/mage-os/generate-mirror-repo-js/issues/394).

## Storefront URLs

By default:

- Post: `/blog/{url-key}`
- Category: `/blog/category/{url-key}`
- Tag: `/blog/tag/{url-key}`
- Author: `/blog/author/{slug}`
- RSS: `/blog/rss`
- Search: `/blog/search?q=...`
- Archive: `/blog/archive`, one month: `/blog/archive?month=2026-12`

The route (`blog`) and the `search`, `archive`, `category`, `tag` and `author` segments are configurable per store view under **Stores → Configuration → Blog → Blog → Permalinks**, e.g. `/nieuws/categorie/{url-key}` on a Dutch store. Saving a new value in the admin rebuilds the URL rewrites of the affected pages and 301-redirects the old URLs. On a store with its own route, `/blog`, `/blog/search` and `/blog/archive` redirect to the configured paths. The RSS feed stays at `/blog/rss`. `bin/magento config:set` triggers the same rebuild. A value imported with `app:config:import` (from `config.php`) does not: run `bin/magento mageos:blog:url-rewrite:regenerate` after the import. Configured segments are reserved: no post, category, tag or author can take one as its URL key. A post that already has the URL key `archive` keeps its URL: change the key or the archive segment to reach the archive page.

Two page types can never share a segment on a store view. The check covers every store view below the scope you save, including store views that set another segment themselves. A segment is also refused on a store view where pages of another type are still served under it. To swap two segments, save them one at a time through a temporary value: `tag` → `tmp`, then `category` → `tag`, then `tag` → `category`. The redirects left on the old segment give way to the pages that move onto it.

URL rewrites are populated on save by the repository plugins in `Plugin/Repository/`, which read every path from `MageOS\Blog\Model\Url\Permalink`. When a URL key changes, the old URL 301-redirects to the new one, and keeps doing so on later saves.

## GraphQL

The 2.0 schema uses opaque, type-prefixed `id: ID!` values for posts, categories, tags and authors. Use the ID returned by a query in detail lookups, filters and mutations. Clients upgrading from 1.x should follow the [GraphQL migration guide](docs/graphql-upgrade.md).

`blogPosts`, `blogCategories`, `blogTags` and `blogAuthors` accept `filter`, `sort`, `pageSize` and `currentPage`. Each returns `items`, `page_info` and `total_count`. A category, tag or author also exposes a paginated `posts` field. Visitors only see published posts on the current store view.

```graphql
{
  blogCategory(url_key: "news") {
    id
    title
    posts(pageSize: 5, sort: {publish_date: DESC}) {
      items { id title author { id name } tags { id title } }
      total_count
    }
  }
}
```

`route(url: "/blog/my-post")` resolves a post, category, tag, author, blog home page, search page or archive page. Redirects include the destination and its `redirect_code`. Hidden and unknown URLs return `null`.

Admin tokens can create, update and delete all four entity types. Each mutation requires the corresponding Blog ACL permission. See the [schema](etc/schema.graphqls) for the complete list of operations and input fields.

## Admin REST API

The [REST endpoints](etc/webapi.xml) use Magento's numeric IDs and the same write services as GraphQL. All operations require the matching Blog permission, including reads of drafts, store assignments and author emails.

| Collection under `/rest/<store_code>/V1/blog/` | JSON body key | ACL resource |
| --- | --- | --- |
| `posts` | `post` | `MageOS_Blog::post` |
| `categories` | `category` | `MageOS_Blog::category` |
| `tags` | `tag` | `MageOS_Blog::tag` |
| `authors` | `author` | `MageOS_Blog::author` |

Use `GET` with Magento search criteria or `POST` on a collection. Append `/{id}` for `GET`, `PUT` or `DELETE` on one record. For example, `GET /rest/default/V1/blog/posts?searchCriteria[pageSize]=10` returns the first ten posts. Send the following body to `POST /rest/default/V1/blog/posts` to create a draft.

```json
{"post": {"title": "Summer news", "status": 0, "store_ids": [1]}}
```

Supply the ID in the URL on update. Omitted fields and links are preserved. Send `null` for `author_id` or `parent_id` to remove that relation. An empty `category_ids` or `tag_ids` list clears the corresponding links.

**Store visibility** defaults to all views on creation. Sending `store_ids: []` or `store_ids: [0]` makes content global, including on update. Post status values are `0` for draft, `1` for scheduled, `2` for published and `3` for archived.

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

Integration tests live under `Test/Integration/` and run in CI against a live Magento install via `graycoreio/github-actions-magento2`. The Playwright tests in [`Test/e2e/`](Test/e2e/README.md) run there on Luma, and on your own shop with any theme.

## Contributing

Issues and PRs welcome at https://github.com/mage-os-lab/module-blog. Full workflow, quality bar, and review expectations in [`CONTRIBUTING.md`](CONTRIBUTING.md). Participation governed by the [Contributor Covenant 2.1](CODE_OF_CONDUCT.md).

## Security

Security vulnerabilities: please don't open a public issue. See [`SECURITY.md`](SECURITY.md) for the private advisory flow.

## License

OSL-3.0. See `LICENSE`.

## Attribution

Design inspired by [Magefan Blog](https://magefan.com/magento2-blog-extension) (OSL-3.0). v1 is an independent implementation with no shared code.
