# Changelog

All notable changes to this project are documented here.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.0.1](https://github.com/mage-os-lab/module-blog/compare/v2.0.0...v2.0.1) (2027-01-01)


### Bug Fixes

* **graphql:** keep the catalog and CMS URL providers when the blog adds its own ([a18db16](https://github.com/mage-os-lab/module-blog/commit/a18db16bd470df2c6a857a3a61edb9b6d60f3677))
* **graphql:** keep the catalog and CMS URL providers when the blog adds its own ([815a82b](https://github.com/mage-os-lab/module-blog/commit/815a82b7d34a303fc4b3fb0b7381cc04ca17cf87))


### Miscellaneous Chores

* **deps:** bump the graycore-actions group with 2 updates ([08157d3](https://github.com/mage-os-lab/module-blog/commit/08157d3dea8748fe300d22cc163a4697e06d8b85))
* **deps:** bump the graycore-actions group with 2 updates ([5d45289](https://github.com/mage-os-lab/module-blog/commit/5d45289a5e45d90d8a8508e9099588f61e57b781))

## [2.0.0](https://github.com/mage-os-lab/module-blog/compare/v1.7.0...v2.0.0) (2026-12-13)


### ⚠ BREAKING CHANGES

* **graphql:** Blog id fields now return ID! with a type prefix in the encoded value. Migrate numeric and uid lookups, raw relation fields, legacy filter keys, store IDs and views_count before upgrading.

### Features

* **graphql:** API improvements from [#23](https://github.com/mage-os-lab/module-blog/issues/23) (uid, filters, posts field, routable types, deprecations) ([71c9dd7](https://github.com/mage-os-lab/module-blog/commit/71c9dd7fa662ff9f1fedbe550690b7e58627bae1))
* **graphql:** route the blog home and search pages ([c1b2467](https://github.com/mage-os-lab/module-blog/commit/c1b2467352fe324e95d1823f8b1c45fb61c16dee))
* **graphql:** use type-prefixed IDs for blog reads and writes ([75432db](https://github.com/mage-os-lab/module-blog/commit/75432dbec4d88ace54e351db48e17ceca1b3d26d))
* **rest:** add admin CRUD endpoints for blog entities ([0d0ca28](https://github.com/mage-os-lab/module-blog/commit/0d0ca28fc77a01e2846afecc2768c3bc14dbd4ed))


### Bug Fixes

* **graphql:** decode the full range of unsigned blog IDs ([5812b4b](https://github.com/mage-os-lab/module-blog/commit/5812b4be43b245a2f476d1caeab061803df084f9))
* **graphql:** default missing cache identity maps on minimal installs ([b1a3558](https://github.com/mage-os-lab/module-blog/commit/b1a3558dbddb2e94eeda9458d45a9c5c22cf7f0d))
* **graphql:** preserve relation and date filter semantics on blog lists ([1761000](https://github.com/mage-os-lab/module-blog/commit/17610009049e6ab24c87259583c37a4483c38a4f))
* **graphql:** require the store context for blog URL resolution ([4afa00d](https://github.com/mage-os-lab/module-blog/commit/4afa00df2bc92ad1450d087363afcdb710951e2b))
* **graphql:** resolve the default blog pages before the first permalink rebuild ([1e70e61](https://github.com/mage-os-lab/module-blog/commit/1e70e61967c8757c1a222b64b00a0a27c4506094))
* **graphql:** support authenticated blog mutations on minimal installs ([fa59e74](https://github.com/mage-os-lab/module-blog/commit/fa59e74dbb8cfbda08b2237d43e77d89a5a05eb0))

## [Unreleased]

### Added

* Admin REST clients can list, read, create, update and delete posts, categories, tags and authors under `/V1/blog` using the existing Blog permissions.
* GraphQL clients can query a category's `parent` and fetch paginated posts on categories, tags and authors.
* `route` supports blog entities, the blog home page, search and redirects.

### Changed

* **Breaking in 2.0** — GraphQL reads, filters and admin mutations use type-prefixed `id: ID!` values. Use nested relations and store codes in place of numeric IDs. Removed `uid`, legacy `*_id` filter names, `store_ids`, raw relation fields and `views_count` from the blog schema.
* GraphQL and REST share write validation. Partial updates preserve omitted links and failed link writes roll back the entire save.
* List queries require positive pagination values and cap pages at 100 items. See the [GraphQL upgrade guide](docs/graphql-upgrade.md) for examples and migration steps.

### Fixed

* GraphQL filters respect category, tag and store assignments, top-level categories and both bounds of publication date ranges.
* The blog now requires `Magento_StoreGraphQl` so URL resolvers have a store context on minimal installations.
* GraphQL recognizes authenticated admins on minimal installations without `Magento_CustomerGraphQl`. Each operation still requires its Blog permission.

## [1.7.0](https://github.com/mage-os-lab/module-blog/compare/v1.6.0...v1.7.0) (2026-12-03)


### Features

* **url:** configurable blog route and search segment per store view ([861520e](https://github.com/mage-os-lab/module-blog/commit/861520edd9e74b52ae5c92db4cd9251fc89da5e0))


### Bug Fixes

* **url:** guard blog route and page paths, resolve them in GraphQL ([256bb9a](https://github.com/mage-os-lab/module-blog/commit/256bb9aa59426757b4d61478733e6bad6a9fcc60))


### Miscellaneous Chores

* ignore the parse_url() phpcs warning in the EntityUrl plugin, as core does ([9b6fcc8](https://github.com/mage-os-lab/module-blog/commit/9b6fcc8599b3ff46d528e3b304c710061e1a6a2f))

## [1.6.0](https://github.com/mage-os-lab/module-blog/compare/v1.5.2...v1.6.0) (2026-12-02)


### Features

* **url:** configurable category, tag and author URL segments per store view ([60edabf](https://github.com/mage-os-lab/module-blog/commit/60edabf25cca3b29c22bf5a2c97dc4486a6e5618))


### Bug Fixes

* **url:** refuse permalink segments that collide on lower store views ([415e61e](https://github.com/mage-os-lab/module-blog/commit/415e61e351c9c65ce471d1d9fe80f7ddc50b12f6))

## [1.5.2](https://github.com/mage-os-lab/module-blog/compare/v1.5.1...v1.5.2) (2026-12-01)


### Bug Fixes

* **url-rewrite:** redirect a changed URL key to the new URL and keep the redirect ([acb4faf](https://github.com/mage-os-lab/module-blog/commit/acb4fafd95fa397ac2ec4a1609f5a66ebe73416b))

## [1.5.1](https://github.com/mage-os-lab/module-blog/compare/v1.5.0...v1.5.1) (2026-11-17)


### Bug Fixes

* **admin:** require ACL resource on blog form data sources ([2869875](https://github.com/mage-os-lab/module-blog/commit/286987583269e38963d577737d27238359473d80))
* **admin:** require ACL resource on blog form data sources ([e580de1](https://github.com/mage-os-lab/module-blog/commit/e580de1aac6f8673017da031a9d28c3a55dc06a4))
* **console:** escape user and exception text in rewrite regenerate output ([4ea99ce](https://github.com/mage-os-lab/module-blog/commit/4ea99ce4b5c29b62b8a95cd47f4be3c6e3ac03ec))
* **console:** escape user and exception text in rewrite regenerate output ([06ad9fa](https://github.com/mage-os-lab/module-blog/commit/06ad9fa0e4c3fed87ab240a59c7f5508014ac93b))
* **frontend:** wrap long unbroken words in post content ([951c276](https://github.com/mage-os-lab/module-blog/commit/951c276809713808949aebe26ae851c0c3724f0f))
* **frontend:** wrap long unbroken words in post content ([36c6227](https://github.com/mage-os-lab/module-blog/commit/36c6227cda7df2e6d40811bf2f6f92cbf8afcf76))
* **search:** ignore array-valued q param instead of erroring ([2b0af62](https://github.com/mage-os-lab/module-blog/commit/2b0af627f9c6ef6123928c8291065cfc633036e1))
* **search:** ignore array-valued q param instead of erroring ([48c10fb](https://github.com/mage-os-lab/module-blog/commit/48c10fb7bf0a991c6b5120d7bf8ffe8beb582daf))
* **sitemap:** skip blog items when the blog is disabled ([237d42c](https://github.com/mage-os-lab/module-blog/commit/237d42ce253423b6a134137947c42664d5c4646d))
* **sitemap:** skip blog items when the blog is disabled ([8c14ca9](https://github.com/mage-os-lab/module-blog/commit/8c14ca9e76fbf913d60fa1649ba2692b409ffc89))

## [1.5.0](https://github.com/mage-os-lab/module-blog/compare/v1.4.5...v1.5.0) (2026-11-02)


### Features

* add a show_author setting to hide authors on the storefront ([985da79](https://github.com/mage-os-lab/module-blog/commit/985da793ff128540f78c46424511c9965b979601))
* add show_author setting to hide authors on the storefront ([19be2a1](https://github.com/mage-os-lab/module-blog/commit/19be2a1a77ffbcbc09c3e2f29cac3a7aeda50752))
* **storefront:** register breadcrumbs on blog pages ([eef4f5b](https://github.com/mage-os-lab/module-blog/commit/eef4f5b965df3b747f4f95afdc52ae11a95ff65a))
* **storefront:** register breadcrumbs on blog pages ([4adbd89](https://github.com/mage-os-lab/module-blog/commit/4adbd89eb17a2b745d45fc1644f5515e505eae56))


### Bug Fixes

* **breadcrumbs:** hydrate store links before checking category visibility ([d8f774b](https://github.com/mage-os-lab/module-blog/commit/d8f774b576995617920b98551db7ab46c7631ba7))
* **breadcrumbs:** tag the post page with every category that can change its trail ([3bf5679](https://github.com/mage-os-lab/module-blog/commit/3bf5679eca60513a04873969b1f516bd50787fdd))
* delete url rewrites on stores a post, category or tag was removed from ([62d613b](https://github.com/mage-os-lab/module-blog/commit/62d613b9e442fb62b99f8a65d213c35b88be1060))
* delete url rewrites on stores a post, category or tag was removed from ([b9af6b5](https://github.com/mage-os-lab/module-blog/commit/b9af6b59bb61ed085d8de2f908dfba8c254599fb))

## [1.4.5](https://github.com/mage-os-lab/module-blog/compare/v1.4.4...v1.4.5) (2026-11-02)


### Bug Fixes

* **graphql:** fail closed when the urlResolver plugin cannot load an entity or read the context ([f35e22d](https://github.com/mage-os-lab/module-blog/commit/f35e22db6d74dfd5055ef6207fce7e1b5e66a745))
* **graphql:** stop leaking hidden blog entities through urlResolver, route and the enabled flag ([7cf52a0](https://github.com/mage-os-lab/module-blog/commit/7cf52a07a5685111f5e8f546799e861e7563782e))
* **graphql:** stop leaking hidden blog entities through urlResolver, route and the enabled flag ([57408b4](https://github.com/mage-os-lab/module-blog/commit/57408b48fa87f01a96542da74ea98ccb7e54b180))

## [1.4.4](https://github.com/mage-os-lab/module-blog/compare/v1.4.3...v1.4.4) (2026-11-02)


### Bug Fixes

* **graphql:** only return published and visible blog content to non-admin callers ([adc6b2d](https://github.com/mage-os-lab/module-blog/commit/adc6b2d192b6c4da2fb014300241ec54c1645126))
* **graphql:** only return published and visible blog content to non-admin callers ([268fdbd](https://github.com/mage-os-lab/module-blog/commit/268fdbdf8f14922262d1282c920236a84c923bdf))

## [1.4.3](https://github.com/mage-os-lab/module-blog/compare/v1.4.2...v1.4.3) (2026-10-23)


### Bug Fixes

* **collection:** filter store scope with EXISTS instead of joining store_ids ([fb52d5a](https://github.com/mage-os-lab/module-blog/commit/fb52d5a65dd757e6dde791a0adccc3763a564644)), closes [#43](https://github.com/mage-os-lab/module-blog/issues/43)
* **storefront:** show entities assigned to no store on their id routes ([6208776](https://github.com/mage-os-lab/module-blog/commit/6208776b997c9e4f5dd18ce4c021d67ca7815ce0))

## [1.4.2](https://github.com/mage-os-lab/module-blog/compare/v1.4.1...v1.4.2) (2026-10-15)


### Bug Fixes

* admin image preview & image size not showing on admin forms. Issue [#36](https://github.com/mage-os-lab/module-blog/issues/36) ([ffc1909](https://github.com/mage-os-lab/module-blog/commit/ffc19091debc058b36f6e2bf9d9ebdbac79c321f))
* phpstan docblock error ([95ad14d](https://github.com/mage-os-lab/module-blog/commit/95ad14d7c37aac10b72d0db01cdb9cee5f3c9b9a))
* phpstan docblock error ([ac9ff5d](https://github.com/mage-os-lab/module-blog/commit/ac9ff5de39fb9015e78b45579b72cc0bed398284))
* phpstan errors ([d112c2a](https://github.com/mage-os-lab/module-blog/commit/d112c2a55fde39b5331687afde790634a7cb8fef))
* remove the trailing / that makes all blog links 301, Issuue [#31](https://github.com/mage-os-lab/module-blog/issues/31) ([211133d](https://github.com/mage-os-lab/module-blog/commit/211133d655ed5a7bc7c3bb274d53e79ebf535a5e))
* remove the trailing / that makes all blog links 301, Issuue [#31](https://github.com/mage-os-lab/module-blog/issues/31) ([e7c9648](https://github.com/mage-os-lab/module-blog/commit/e7c9648a84c0698f974a017f9ea93203c2b9f5f0))
* Store linkages for Post, Tag & Category collections ([9f621cd](https://github.com/mage-os-lab/module-blog/commit/9f621cd13362c84baa117098b1dedfed5bca2f33))
* update DetailTest ([998650f](https://github.com/mage-os-lab/module-blog/commit/998650f03ab7ef7e2fc6164f7482e8e0251be56e))

## [1.4.1](https://github.com/mage-os-lab/module-blog/compare/v1.4.0...v1.4.1) (2026-10-12)


### Bug Fixes

* add store filter to category & tag routes ([0e37aad](https://github.com/mage-os-lab/module-blog/commit/0e37aad5108c4b183a8cfbb54893956d426b6020))
* coding standard errors ([4e10888](https://github.com/mage-os-lab/module-blog/commit/4e10888a898ccc2cfbe1bcb74cf06217789cab3d))

## [1.4.0](https://github.com/mage-os-lab/module-blog/compare/v1.3.2...v1.4.0) (2026-10-12)


### Features

* Filter all page builder & tinymce content ([011a8c2](https://github.com/mage-os-lab/module-blog/commit/011a8c2ae8bb3deedd18de12f23b5e118db100b7))


### Bug Fixes

* coding standard errors ([9a0920f](https://github.com/mage-os-lab/module-blog/commit/9a0920f429259f817c15f13dd5e9ab181438b073))
* magento coding standard errors ([e3804a1](https://github.com/mage-os-lab/module-blog/commit/e3804a16ddcab579e59becb52d456c24f7034aaf))

## [1.3.2](https://github.com/mage-os-lab/module-blog/compare/v1.3.1...v1.3.2) (2026-09-18)


### Miscellaneous Chores

* Remove the confusing storefront.md ([7a47bcd](https://github.com/mage-os-lab/module-blog/commit/7a47bcd254c29f1457f88c268c7615dc298dfeaa))

## [1.3.1](https://github.com/mage-os-lab/module-blog/compare/v1.3.0...v1.3.1) (2026-08-28)


### Miscellaneous Chores

* **actions:** Update ci to use the latest versions ([28fe7f2](https://github.com/mage-os-lab/module-blog/commit/28fe7f26fd4d1458ef31bd679dceec7d2b798026))
* **ci:** Update Check Extension CI to the test versions ([04179ec](https://github.com/mage-os-lab/module-blog/commit/04179ec87cb6dd7adc26e3d1aed6907539511fec))

## [1.3.0](https://github.com/mage-os-lab/module-blog/compare/v1.2.0...v1.3.0) (2026-08-25)


### Features

* **blog:** resolve published posts linked to a product ([b04aa93](https://github.com/mage-os-lab/module-blog/commit/b04aa93a11dfa3dd8236194d629b7aac9348fff5))
* **config:** add related-posts config group, disabled by default ([1689f50](https://github.com/mage-os-lab/module-blog/commit/1689f504cf2d648387dee169df8acf7c8dbc8647)), closes [#20](https://github.com/mage-os-lab/module-blog/issues/20)
* **viewmodel:** add PDP related-posts view model ([3396caf](https://github.com/mage-os-lab/module-blog/commit/3396cafe9e9b1d1f4e75f819e8d1e248f7c129c5)), closes [#20](https://github.com/mage-os-lab/module-blog/issues/20)


### Bug Fixes

* **blog:** filter related posts by published status and store scope ([87d8c64](https://github.com/mage-os-lab/module-blog/commit/87d8c64352caca3abf1b7a0033acea546d2424fb))
* **cache:** declare cache identities on storefront blog blocks ([e8b7264](https://github.com/mage-os-lab/module-blog/commit/e8b726473cef199521bd8f7cd9d3c8d552f45168)), closes [#20](https://github.com/mage-os-lab/module-blog/issues/20)
* **pdp:** replace related-posts placeholder with working block ([5b823c5](https://github.com/mage-os-lab/module-blog/commit/5b823c59873195162186e4d04bfa21eaafb470ec)), closes [#20](https://github.com/mage-os-lab/module-blog/issues/20)
* **styling:** move away from css layout declarations to the luma styles generation ([92af6f3](https://github.com/mage-os-lab/module-blog/commit/92af6f34cfeb2922eebf15990ce25692dabeaba9))

## [Unreleased]

### Fixed

- **Product pages no longer show a developer placeholder** ([#20](https://github.com/mage-os-lab/module-blog/issues/20)). 1.1.0 injected an unimplemented "Related Posts" block into every product detail page, rendering the text *"Related posts for products — scoped ViewModel lands in v1.1."* to customers, with no way to switch it off short of a theme layout override. The block is now a working feature and is **disabled by default**.
- **Related posts no longer leak drafts or other stores' content.** `Model\RelatedPostsProvider\ManualRelationLoader` selected on the pivot alone, with no status or store-scope filter, so unpublished drafts and posts assigned to a different store view could appear in the related-posts section of any post detail page. `AlgorithmicLoader` filtered status but had the same store-scope gap. Both now apply the predicates the storefront listings already used.
- **Blog pages are now invalidated in the full-page cache.** No block in the module implemented `IdentityInterface`, so blog pages carried no blog cache tags and editing a post left them stale. This also meant `Cron\PublishScheduledPosts` could not do the one thing it exists for — re-saving a post to invalidate FPC invalidates nothing when nothing is tagged. Ten storefront blocks and content widgets now declare identities.
- **22 storefront and admin strings were untranslatable**, missing from `i18n/en_US.csv`. Pagination labels, "Related posts", the reading time, the search heading and all four empty-state messages were among them, so a translated store still showed English on those pages. Admin gained `All Store Views`, `Parent Category`, `Related Products` and the image field help texts.

### Added

- **Related posts on product detail pages.** Posts linked to a product through the post form's Related Products field are shown in a product information tab, store-scoped and published-only. Controlled by `mageos_blog/related_posts/*` — `enabled` (**default `0`**), `limit` (default 3) and `title`. The section renders nothing at all when the module is off, the feature is off, or a product has no linked posts, so no empty tab appears.
- Screenshots of every storefront page, desktop and mobile, in [`docs/storefront.md`](docs/storefront.md).

### Changed

- `view/frontend/web/css/blog.css` split: design tokens, base typography and the post-card component moved to `blog-cards.css`, so product pages can load the card styles without the blog page layout. `blog.css` now requires `blog-cards.css` to be loaded first; `blog_default.xml` does so.
- `i18n/en_US.csv` is sorted deterministically, so regenerating it produces a readable diff. Nothing was removed, including 14 strings left over from earlier versions that no longer appear in the code.
- Removed five retired placeholder strings from `i18n/en_US.csv`, including the one shown by the #20 block.
- README now points at the Hyvä companion package instead of promising it for a future release. It also explains what happens on a Hyvä theme without it: the pages render, but unstyled.
- Improved the look and feel of the blog on Luma so it fits the theme's own design. Blog text was rendering much smaller than the rest of the store, and in a different font.

### Removed

- Unused Hyvä template-swap code — `Api/HyvaThemeDetectionInterface`, `Model\HyvaThemeDetection` and the `TemplateEngine\Php` plugin. It looked for templates in a `hyva/` directory that has never existed in any release, so it never did anything. Hyvä support now comes from `mage-os/module-blog-hyva`.

No public `Api/` signature changed, apart from `HyvaThemeDetectionInterface` above, which had no callers.

## [1.2.0](https://github.com/mage-os-lab/module-blog/compare/v1.1.0...v1.2.0) (2026-08-12)


### Features

* add url rewrite regenerate command ([7a2be85](https://github.com/mage-os-lab/module-blog/commit/7a2be85b76ec3f42aaa25b1a6afea94c244dee93))


### Bug Fixes

* Exception on NULL URL Key Value ([3db2f76](https://github.com/mage-os-lab/module-blog/commit/3db2f76d483a2d2c4408f68c9d60c27c5ab5f556))
* resolve url_key instead of nulling it on save ([9850042](https://github.com/mage-os-lab/module-blog/commit/9850042e1d0510fe2427dda175a94746cad4975f))
* TypeError on post, category, tag, author save with empty URL key ([3db2f76](https://github.com/mage-os-lab/module-blog/commit/3db2f76d483a2d2c4408f68c9d60c27c5ab5f556))
* write url rewrites for posts, categories and tags ([4e144bd](https://github.com/mage-os-lab/module-blog/commit/4e144bdc9658c40593688288b99962a23dc93ddf))

## [1.1.0] - 2026-06-25

Admin usability and storefront-design release. No schema or API breaking changes; safe upgrade from 1.0.0.

### Added

- **Admin "no raw IDs" pickers.** The post form now uses real pickers instead of hand-typed entity IDs: author, category, tag, related-post, and related-product. The category form gains a hierarchical parent-category picker. Backed by new option sources under `Ui/Component/Form/{Authors,Categories,Tags,ParentCategory,RelatedPosts,RelatedProducts}/Options.php`. Related-post and related-product assignments now actually persist on save (`Model\Post\Link\RelatedPostLinkManager`, `RelatedProductLinkManager`, `Model\Post\PostsByAssignmentProvider`).
- **Human-readable admin listings.** Linked author-name column on the post grid and a parent-category column on the category grid (`Ui/Component/Listing/Column/{AuthorName,ParentCategoryName}.php`).
- **Storefront redesign.** New `view/frontend/web/css/blog.css` with a typography scale, layout primitives, and card components. Shared `post/card.phtml` (replacing `post/item.phtml`), hero-on-top post cards with pagination, a redesigned post-detail page (hero, tag chips, related posts), and context headers on category / tag / author / search pages.
- **API surface.** Additional data fields and interface docblocks on `Api\Data\{Author,Category,Post,Tag}Interface` (cleans up `setup:di:compile`).
- **Project docs & CI.** `CONTRIBUTING.md`, `CODE_OF_CONDUCT.md`, `SECURITY.md`, GitHub issue/PR templates, and a GitHub Actions CI workflow.

### Changed

- **Naming.** Module name references aligned to the `mage-os` naming convention (PR #12).
- **Layout.** Blog storefront switched to a 1-column layout; Luma sidebar bleed removed. Body / heading / post-content type scale bumped; `.mageos-blog-container` left-aligned.
- **Compatibility.** Widened the `magento/framework` constraint to support Magento 2.4.6-p15.

### Fixed

- Double `<h1>` on category / tag / author / search pages (removed redundant `page.main.title`).
- Author avatar upload (dropped an invalid nested `xsi:type="string"` param).
- Admin form rendering and category / tag / author storefront post listings; flattened per-entity DataProvider row shapes and stringified IDs for ui-select.
- `setStringify`/escaping fixes and numerous PHPCS warnings cleared; integration and unit test suites updated for 2.4.6-p15, 2.4.7-p10, 2.4.8-p5 & 2.4.9 & Equivilent MageOS versions.

### Deferred

The following items were listed under "Deferred to v1.1" in the 1.0.0 release but are not included in 1.1.0. They remain planned for a future release:

- Comments (native, moderation, spam, email).
- Content importers from Mageplaza, Magefan, Aheadworks, Mirasvit, WordPress (planned as a separate `mage-os/module-blog-migration` package).
- OpenSearch / `Magento_Search` indexer + mview + `etc/search_request.xml`.
- PageBuilder content editing.
- Hyvä-native `.phtml` set (detection plugin is in place; the companion `mage-os/module-blog-hyva` package remains pending — see README).
- Configurable URL prefix, custom per-page CSS, preview-token model, Commerce-only AdminGWS plugin, MFTF tests, gravatar autofetch, per-post multi-language content variants.
- Infection MSI ≥ 75% / Covered MSI ≥ 80%.

## [1.0.0] - 2026-04-20

First release of the greenfield rewrite. No migration path from pre-v1 forks.

### Added

- **Content model.** Four entities (`blog_post`, `blog_category`, `blog_tag`, `blog_author`) with DB-level foreign keys and cascading deletes. Store-view scoping via pivot tables. Fulltext indexes on post and category content for search.
- **Admin UI.** UI-component grids and forms for posts, categories, tags, authors. Image upload (featured image, OG image, gallery) via a single `MageOS\Blog\ImageUpload` virtualType. Related-posts and related-products pickers on the post form.
- **Storefront.** Custom router with URL-rewrite integration. Post detail, category detail, tag detail, author detail, blog index, search, pagination. Luma template set under `view/frontend/templates/`; Hyvä template set ships in the companion package `mageos/module-blog-hyva`.
- **Scheduled publishing.** `Cron\PublishScheduledPosts` runs every minute, finds posts whose `publish_date` just passed, and re-saves them to invalidate FPC. Gated by `mageos_blog/general/enabled`.
- **SEO.** `meta title`, `meta description`, `meta keywords`, `meta robots`, canonical link, Open Graph, Twitter Cards, and `Article` JSON-LD on post detail pages. Configurable defaults under `mageos_blog/seo/*`.
- **RSS.** `/blog/rss` emits RSS 2.0 XML. Limit configurable via `mageos_blog/rss/limit`.
- **Sitemap.** Three `ItemProvider`s (post, category, tag) wired into `Magento\Sitemap\Model\ItemProvider\Composite`. Per-entity enable / frequency / priority under `mageos_blog/sitemap/*`.
- **Search.** DB-fulltext-backed search against the `MAGEOS_BLOG_POST_FULLTEXT` index. Controller at `/blog/search?q=...`. OpenSearch / Magento_Search integration deferred to v1.1.
- **Widgets.** 6 storefront widgets: recent posts, featured post, post list, post link, category link, tag link. Admin chooser blocks for picking a post / category / tag from grids.
- **GraphQL.** Queries (`blogPost`, `blogPosts`, `blogCategory`, `blogCategories`, `blogTag`, `blogTags`, `blogAuthor`, `blogAuthors`). Mutations (`create` / `update` / `delete` for all four entities). URL resolver integration: `urlResolver(url:"/blog/my-post")` returns `type: BLOG_POST`. Mutations require admin token plus ACL.
- **Hyvä support.** A `Plugin\Magento\Framework\View\TemplateEngine\Php` plugin injects a `HyvaThemeDetection` helper into every `.phtml` scope. `Plugin\Magento\Framework\View\Element\TemplateRewrite` remaps `MageOS_Blog::X` paths to `MageOS_Blog::hyva/X` on Hyvä themes.
- **i18n.** Seed `i18n/en_US.csv` with 236 phrases.
- **Quality gates.** PHPStan level 8, PHPCS (Magento2 ruleset), PHP-CS-Fixer, PHPUnit unit suite (57 tests), Infection mutation testing (baselines: MSI 54%, Covered MSI 70%).

### Notes on design

Design inspired by [Magefan Blog](https://magefan.com/magento2-blog-extension) (OSL-3.0). v1 is an independent implementation with no shared code.

### Deferred to v1.1

- Comments (native, moderation, spam, email).
- Content importers from Mageplaza, Magefan, Aheadworks, Mirasvit, WordPress. Will ship as a separate `mageos/module-blog-migration` package.
- OpenSearch / `Magento_Search` indexer + mview + `etc/search_request.xml`.
- PageBuilder content editing.
- Hyvä-native `.phtml` set (detection plugin is in place; the companion package is empty until v1.1).
- Configurable URL prefix, custom per-page CSS, preview-token model, Commerce-only AdminGWS plugin, MFTF tests, gravatar autofetch, per-post multi-language content variants.
- Infection MSI ≥ 75% / Covered MSI ≥ 80%. v1.0 ships at 54% / 70% respectively; raising the floor depends on expanding unit-test coverage into `ViewModel/Post/Detail` (JSON-LD shape edge cases) and `Model/HyvaThemeDetection` (theme-chain walking).

[1.1.0]: https://github.com/mage-os/module-blog/releases/tag/v1.1.0
[1.0.0]: https://github.com/mage-os/module-blog/releases/tag/v1.0.0
