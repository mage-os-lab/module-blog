# Upgrading the Blog GraphQL API to 2.0

Regenerate your client types from the [schema](../etc/schema.graphqls), update saved queries and clear cached blog IDs before switching traffic. The database IDs and existing URLs stay the same.

## IDs and relationships

Every post, category, tag and author has one public `id: ID!`. Pass it back unchanged in lookups, filters and writes. The value is base64 of the entity type and key, for example `blogpost/42`. The four prefixes are `blogpost/`, `blogcategory/`, `blogtag/` and `blogauthor/`. The same database key on two entity types gives different IDs.

To migrate a saved numeric ID or 1.x `uid`, fetch the entity by URL key, author slug or `route` and store its new `id`. When migrating data offline, prefix the original decimal key with the corresponding type and slash before encoding. A 1.x `uid` must first be decoded.

| 1.x | 2.0 |
| --- | --- |
| Numeric `id` or `uid` on a blog entity | `id` with GraphQL type `ID!` |
| Detail argument `id: Int` or `uid: ID` | `id: ID`, or use `url_key` (`slug` for authors) |
| `author_id`, `category_ids`, `tag_ids`, `parent_id` | `author { id }`, `categories { id }`, `tags { id }`, `parent { id }` |
| Numeric filters and `*_id` aliases | `id`, `category`, `tag`, `author`, `parent` with typed IDs |
| `parent: {eq: "0"}` | `parent: {include_root: true}` |
| `store_id` or `store` with numeric values | `store` with a store view code |
| `store_ids` | Choose the current view with the `Store` header. Admin REST reads return assignments. |
| `views_count` field and sort | Removed from GraphQL. Storefront view counting is unchanged. |
| `urlResolver { id }` | Use `route` and select `id` on the concrete type. For blog entities, `urlResolver.entity_uid` contains the same typed ID and its nullable integer `id` is null. |

## Lookups and filters

Supply exactly one lookup argument. An invalid ID, including one for the wrong entity type, gives the same detail error as a hidden or missing entity. Such values match nothing in filters. For example, fetch the category ID from a storefront URL first.

```graphql
{
  route(url: "blog/category/news") {
    type
    relative_url
    redirect_code
    ... on BlogCategory { id title parent { id title } }
  }
}
```

Use the returned ID as the `category` variable. The root and nested lists below use the same post filters and visibility rules.

```graphql
query News($category: ID!) {
  blogPosts(filter: {category: {eq: $category}}, pageSize: 5) {
    items { id title }
    page_info { current_page total_pages }
  }
  blogCategory(id: $category) {
    posts(pageSize: 5) {
      items { id title author { id name } tags { id title } }
      total_count
    }
  }
}
```

- `eq` and `in` are alternatives within one filter. ID and store filters accept up to 50 entries in `in`. Different filters narrow the result. A nested filter cannot widen the parent constraint.
- `parent: {include_root: true, in: [$category]}` selects top-level categories and the requested category's children. Children of hidden parents stay children.
- `store` uses the public code from `storeConfig.store_code`. Visitors can filter only by the current view. An authorized admin can select another view. An unknown code or empty list matches nothing.
- `publish_date` accepts inclusive `from` and `to` bounds. Page numbers and sizes must be positive. Page size is capped at 100. Nested lists share a 1,000-row budget per request, counted per parent after the cap. A field over budget returns null with an input error.

Visitors see published posts and active relations visible in the current store. The blog must be enabled. An admin with the corresponding entity permission can also read unpublished or inactive data. Only an admin with author permission can read author email. The storefront `show_author` setting leaves GraphQL bylines available.

## Admin writes

All twelve create, update and delete mutations remain available. Send an admin token with the matching Blog permission. Update and delete arguments use `ID!`. In post inputs use `author: ID`, `categories: [ID!]` and `tags: [ID!]`. Category inputs use `parent: ID`. Use `stores: [ID!]` with store view codes for posts, categories and tags.

```graphql
mutation Assign($post: ID!, $category: ID!, $author: ID!) {
  updateBlogPost(
    id: $post
    input: {categories: [$category], author: $author, stores: ["default"]}
  ) {
    id
    author { id name }
    categories { id title }
  }
}
```

Omit a field to keep its value. Set `author` or `parent` to null to remove that relation. Send `categories: []` or `tags: []` to unlink all entries. **An empty `stores` list makes the entity visible on all store views.** Wrong-type IDs and unknown store codes fail the mutation.

The [admin REST API](../README.md#admin-rest-api) uses numeric IDs and the same entity permissions. The same validation and partial-update rules apply to both write paths.
