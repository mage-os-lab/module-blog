# GraphQL upgrade guide

The 1.x release keeps all existing fields, arguments and types. Check the new pagination and
filter limits and the [visibility changes](#behaviour-changes) before upgrading.

Use `includeDeprecated: true` in introspection to see deprecated object fields and their
replacements. The descriptions of arguments and input fields explain which keys to use instead.

## What is new

### uid

`BlogPost`, `BlogCategory`, `BlogTag` and `BlogAuthor` have `uid: ID!`. Read `uid` on the concrete
type returned by `route` or `entity_uid` on `urlResolver`. Both use Magento's base64 encoding of
the numeric ID. Keep the entity type with the value because IDs can repeat across types.

`blogPost`, `blogCategory`, `blogTag` and `blogAuthor` accept exactly one lookup argument.
Use `uid`, `id` or `url_key` (`slug` for authors). Empty strings count as omitted. A malformed
non-empty UID, a hidden entity and an unknown UID give the same missing-entity error.

### Filter keys

Use `author`, `category`, `tag` and `store` on posts, `store` on categories and tags, and `parent`
on categories. The old `*_id` spellings still work. Send one spelling per filter. Both spellings
take decimal IDs as strings. Keep requesting the numeric `id` if you need it for a filter.

* `in` accepts up to 50 entries for `author`, `category`, `tag` and `parent`, including their legacy
  spellings. Unreadable and missing IDs match nothing. Combining `eq` and `in` matches either.
* `parent: {eq: "0"}` selects top-level categories. A child of a hidden parent remains a child.
* `store` matches assignments to the requested store, all store views or no store. An empty
  list or a list with no valid IDs matches nothing. Visitor queries still require visibility
  on the current store view.
* `publish_date` applies both `from` and `to` inclusively, including on nested lists.

### posts on categories, tags and authors

`BlogCategory.posts`, `BlogTag.posts` and `BlogAuthor.posts` take `filter`, `sort`, `pageSize` and
`currentPage` and return `BlogPosts`. Filters can narrow the parent's posts. Every resolved parent
uses the requested page size, after clamping, from a shared budget of 1,000 rows per request.
For example, 20 categories with `posts(pageSize: 5)` use 100 rows even if some have no posts.
An over-budget `posts` field returns `null` and a GraphQL input error. The root `blogPosts` list
does not count toward this budget.

### Routable types

The four types implement core's `RoutableInterface` (`relative_url`, `redirect_code`, `type`), so
core's `route(url:)` query returns them. Core already deprecates `urlResolver` in favour of `route`.
The blog home and search pages have no entity, so `route` returns them as `BlogIndexPage` and
`BlogSearchPage`, which only carry the `RoutableInterface` fields. A redirect to either page, such
as `/blog` after the route changed, returns that page with its `redirect_code`. The default paths
`/blog` and `/blog/search?q=coffee` also work before the first permalink rebuild.

### pageSize cap

The list queries (`blogPosts`, `blogCategories`, `blogTags`, `blogAuthors`) and the nested `posts`
fields clamp `pageSize` to 100. Read the effective size from `page_info.page_size`. The defaults
are 20 items and page 1. Values below 1 for either argument now produce an input error.

### BlogCategory.parent

`BlogCategory.parent: BlogCategory` is the parent category. It is null for a top-level category and
when the caller may not read the parent.

## What is deprecated

| Deprecated | Use instead |
| --- | --- |
| `id` on `BlogPost`, `BlogCategory`, `BlogTag`, `BlogAuthor` | `uid` |
| `BlogPost.author_id` | `BlogPost.author { uid }` |
| `BlogPost.category_ids` | `BlogPost.categories { uid }` |
| `BlogPost.tag_ids` | `BlogPost.tags { uid }` |
| `BlogCategory.parent_id` | `BlogCategory.parent { uid }` |
| Filter key `author_id` (posts) | `author` |
| Filter key `category_id` (posts) | `category` |
| Filter key `tag_id` (posts) | `tag` |
| Filter key `store_id` (posts, categories, tags) | `store` |
| Filter key `parent_id` (categories) | `parent` |
| `id` argument of `blogPost`, `blogCategory`, `blogTag`, `blogAuthor` (documented "Prefer uid") | `uid` |
| `urlResolver` (core deprecation) | `route` |

`store_ids` remains available on posts, categories and tags. It lists all assignments of a
visible entity, including other store views. The `id` filter and sort key, integer mutation
inputs and `views_count` remain available in 1.x.

## Behaviour changes

List items now include their stored links, just like detail queries. The following visibility
rules apply to guests, customers and admins without the relevant entity permission.

* `BlogPost.category_ids` and `tag_ids` list only categories and tags that are active and visible on the current store view.
* `BlogPost.author_id` is null when the author is inactive.
* `BlogCategory.parent_id` is null when the parent is inactive or not visible on the current store view. A top-level category keeps its stored value (0 or null).
* Ids of entities that were deleted are left out or null as well, so a hidden entity cannot be told from a missing one.

An admin token with the corresponding ACL resource can still read that entity while the blog
is disabled. The home and search pages require an enabled blog for every caller. The storefront
`show_author` setting leaves GraphQL author data available. Headless clients control their own bylines.

Magento DI supplies the new dependencies for resolvers, mappers and URL plugins. Update any
custom code that constructs them directly or calls their parent constructors.

## Before and after

Reading a post with its relations.

```graphql
# Before
{
  blogPost(id: 5) {
    id
    author_id
    category_ids
    tag_ids
  }
}
```

```graphql
# After
{
  blogPost(uid: "NQ==") {
    uid
    author { uid name }
    categories { uid title }
    tags { uid title }
  }
}
```

Filtering.

```graphql
# Before
{ blogPosts(filter: { category_id: { eq: "3" }, store_id: { eq: "1" } }) { items { title } } }
```

```graphql
# After
{ blogPosts(filter: { category: { eq: "3" }, store: { eq: "1" } }) { items { title } } }
```

Category tree and posts in one query.

```graphql
# Before: two requests, parent_id then a second query for the parent
{ blogCategory(id: 7) { title parent_id } }
```

```graphql
# After
{
  blogCategory(uid: "Nw==") {
    title
    parent { uid title }
    posts(pageSize: 5) { items { title } total_count }
  }
}
```

Routing.

```graphql
# Before
{ urlResolver(url: "blog/my-post") { type id relative_url } }
```

```graphql
# After
{
  route(url: "blog/my-post") {
    type
    redirect_code
    ... on BlogPost { uid title }
  }
}
```

## Proposed for 2.0

The following removals are under discussion in [issue #23](https://github.com/mage-os-lab/module-blog/issues/23).

* `id` on `BlogPost`, `BlogCategory`, `BlogTag`, `BlogAuthor`.
* `BlogPost.author_id`, `category_ids`, `tag_ids` and `BlogCategory.parent_id`.
* Filter keys `author_id`, `category_id`, `tag_id`, `store_id`, `parent_id`.
* The `id` argument of the four detail queries (`uid`, `url_key` and `slug` remain).

Before removing numeric IDs, settle how filters and mutations will accept UIDs. The future
of admin mutations, `store_ids` and `views_count` is also open.
