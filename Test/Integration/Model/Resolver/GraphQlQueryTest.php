<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Model\Resolver;

use Magento\Authorization\Model\UserContextInterface;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\GraphQl\Query\Fields;
use Magento\Framework\GraphQl\Query\QueryProcessor;
use Magento\Framework\GraphQl\Schema\SchemaGeneratorInterface;
use Magento\Framework\Module\Manager as ModuleManager;
use Magento\Framework\ObjectManagerInterface;
use Magento\GraphQl\Model\Query\ContextFactoryInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Helper\Bootstrap;
use MageOS\Blog\Api\CategoryRepositoryInterface;
use MageOS\Blog\Api\Data\CategoryInterfaceFactory;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\BlogPostStatus;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\Resolver\AdminAuthorization;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Exercise the merged schema and the same query processor and context as the GraphQL controller.
 *
 * @magentoAppArea graphql
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
final class GraphQlQueryTest extends TestCase
{
    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $this->enableBlog(true);
    }

    public function test_default_pages_resolve_before_the_first_permalink_rebuild(): void
    {
        $data = $this->query(<<<'GRAPHQL'
            {
                home: route(url: "/blog") { __typename relative_url type redirect_code }
                search: route(url: "/blog/search?q=coffee") { __typename relative_url type redirect_code }
                archive: route(url: "/blog/archive?month=2026-12") { __typename relative_url type redirect_code }
                legacy: urlResolver(url: "/blog/search?q=coffee") { type relative_url redirectCode }
                unknown: route(url: "/blog/no-such-page") { __typename }
            }
            GRAPHQL);

        self::assertNotNull($data['home']);
        self::assertNotNull($data['search']);
        self::assertNotNull($data['legacy']);
        self::assertSame('BlogIndexPage', $data['home']['__typename']);
        self::assertSame('BLOG_INDEX', $data['home']['type']);
        self::assertSame('blog', $data['home']['relative_url']);
        self::assertSame(0, $data['home']['redirect_code']);
        self::assertSame('BlogSearchPage', $data['search']['__typename']);
        self::assertSame('BLOG_SEARCH', $data['search']['type']);
        self::assertSame('blog/search?q=coffee', $data['search']['relative_url']);
        self::assertSame(0, $data['search']['redirect_code']);
        self::assertNotNull($data['archive']);
        self::assertSame('BlogArchivePage', $data['archive']['__typename']);
        self::assertSame('BLOG_ARCHIVE', $data['archive']['type']);
        self::assertSame('blog/archive?month=2026-12', $data['archive']['relative_url']);
        self::assertSame($data['search']['type'], $data['legacy']['type']);
        self::assertSame($data['search']['relative_url'], $data['legacy']['relative_url']);
        self::assertSame(0, $data['legacy']['redirectCode']);
        self::assertNull($data['unknown']);
    }

    public function test_default_pages_remain_hidden_while_disabled(): void
    {
        $this->enableBlog(false);
        $data = $this->query('{ route(url: "blog") { type } urlResolver(url: "blog/search?q=test") { type } }');

        self::assertNull($data['route']);
        self::assertNull($data['urlResolver']);
    }

    /**
     * @magentoDataFixture Magento/Catalog/_files/product_simple.php
     */
    public function test_product_and_home_page_urls_still_resolve(): void
    {
        $modules = $this->objectManager->get(ModuleManager::class);
        if (!$modules->isEnabled('Magento_CatalogUrlRewriteGraphQl') || !$modules->isEnabled('Magento_CmsUrlRewriteGraphQl')) {
            self::markTestSkipped('The catalog and CMS URL resolvers are not installed.');
        }

        $data = $this->query(<<<'GRAPHQL'
            {
                product: route(url: "simple-product.html") { __typename type }
                home: urlResolver(url: "/") { type }
            }
            GRAPHQL);

        self::assertSame(['__typename' => 'SimpleProduct', 'type' => 'PRODUCT'], $data['product']);
        self::assertSame(['type' => 'CMS_PAGE'], $data['home']);
    }

    public function test_include_root_in_a_parent_filter_includes_only_real_roots_and_the_requested_children(): void
    {
        $root = $this->category('root-a');
        $this->category('root-b');
        $this->category('child', $root);
        $this->category('child-of-inactive', $this->category('inactive', null, false));

        $data = $this->query(<<<'GRAPHQL'
            query Tree($parent: ID!) {
                roots: blogCategories(filter: {parent: {include_root: true}}) { total_count items { url_key } }
                mixed: blogCategories(filter: {parent: {include_root: true, in: [$parent]}}) { total_count items { url_key } }
            }
            GRAPHQL, ['parent' => base64_encode('blogcategory/' . $root)]);

        self::assertSame(2, $data['roots']['total_count']);
        self::assertEqualsCanonicalizing(['root-a', 'root-b'], array_column($data['roots']['items'], 'url_key'));
        self::assertSame(3, $data['mixed']['total_count']);
        self::assertEqualsCanonicalizing(['root-a', 'root-b', 'child'], array_column($data['mixed']['items'], 'url_key'));
    }

    public function test_a_publish_date_range_applies_both_bounds_at_the_root_and_inside_a_route(): void
    {
        $category = $this->category('journal');
        $this->post('before', $category, '2022-01-01');
        $this->post('inside', $category, '2022-02-01');
        $this->post('after', $category, '2022-03-01');

        $data = $this->query(<<<'GRAPHQL'
            query Archive($range: FilterRangeTypeInput!) {
                blogPosts(filter: {publish_date: $range}) { total_count items { id url_key } }
                route(url: "blog/category/journal") {
                    __typename
                    ... on BlogCategory {
                        posts(filter: {publish_date: $range}) { total_count items { id url_key } }
                    }
                }
            }
            GRAPHQL, ['range' => ['from' => '2022-02-01', 'to' => '2022-02-28']]);

        self::assertSame('BlogCategory', $data['route']['__typename']);
        self::assertSame(1, $data['blogPosts']['total_count']);
        self::assertSame(['inside'], array_column($data['blogPosts']['items'], 'url_key'));
        self::assertSame($data['blogPosts'], $data['route']['posts']);
    }

    public function test_equality_and_membership_are_alternatives_within_one_filter_only(): void
    {
        $first = $this->category('first');
        $second = $this->category('second');
        $this->post('one', $first);
        $this->post('two', $second);
        $this->post('three', $this->category('third'));

        $data = $this->query(<<<'GRAPHQL'
            query Posts($filter: BlogPostFilterInput!) {
                blogPosts(filter: $filter) { items { url_key } }
                blogCategory(url_key: "first") { posts(filter: $filter) { items { url_key } } }
            }
            GRAPHQL, ['filter' => ['category' => ['eq' => base64_encode('blogcategory/' . $first), 'in' => [base64_encode('blogcategory/' . $second)]]]]);

        self::assertEqualsCanonicalizing(['one', 'two'], array_column($data['blogPosts']['items'], 'url_key'));
        self::assertSame(['one'], array_column($data['blogCategory']['posts']['items'], 'url_key'));
    }

    public function test_empty_or_malformed_filters_do_not_select_global_posts(): void
    {
        $id = $this->category('journal');
        $this->post('global-post', $id);

        $data = $this->query(<<<'GRAPHQL'
            query Posts($invalid: ID!, $store: String!) {
                emptyStores: blogPosts(filter: {store: {in: []}}) { total_count }
                badStore: blogPosts(filter: {store: {eq: "missing-store"}}) { total_count }
                badCategory: blogPosts(filter: {category: {eq: $invalid}}) { total_count }
                currentStore: blogPosts(filter: {store: {eq: $store}}) { total_count }
            }
            GRAPHQL, [
                'invalid' => $id . '.5',
                'store' => $this->objectManager->get(StoreManagerInterface::class)->getStore()->getCode(),
            ]);

        self::assertSame(0, $data['emptyStores']['total_count']);
        self::assertSame(0, $data['badStore']['total_count']);
        self::assertSame(0, $data['badCategory']['total_count']);
        self::assertSame(1, $data['currentStore']['total_count']);
    }

    public function test_a_nested_list_over_budget_preserves_the_other_results(): void
    {
        for ($i = 1; $i <= 11; $i++) {
            $this->category('section-' . $i);
        }

        $result = $this->execute(<<<'GRAPHQL'
            {
                blogCategories(pageSize: 11, sort: {id: ASC}) {
                    items { url_key posts(pageSize: 100) { total_count } }
                }
            }
            GRAPHQL);

        self::assertCount(1, $result['errors']);
        self::assertSame(['blogCategories', 'items', 10, 'posts'], $result['errors'][0]['path']);
        self::assertSame('graphql-input', $result['errors'][0]['extensions']['category']);
        $items = $result['data']['blogCategories']['items'];
        self::assertSame(0, $items[9]['posts']['total_count']);
        self::assertSame('section-11', $items[10]['url_key']);
        self::assertNull($items[10]['posts']);
    }

    public function test_typed_ids_round_trip_across_route_detail_and_nested_filters(): void
    {
        $category = $this->category('round-trip');
        $post = $this->post('round-trip-post', $category);
        $postId = base64_encode('blogpost/' . $post);
        $categoryId = base64_encode('blogcategory/' . $category);
        $data = $this->query(<<<'GRAPHQL'
            query Read($post: ID!, $category: ID!) {
                route(url: "blog/round-trip-post") { ... on BlogPost { id categories { id } } }
                urlResolver(url: "blog/round-trip-post") { id entity_uid }
                blogPost(id: $post) { id }
                blogCategory(id: $category) {
                    posts(filter: {id: {eq: $post}, category: {in: [$category]}}) { items { id } }
                }
                wrongType: blogPosts(filter: {id: {eq: $category}}) { total_count }
                raw: blogPosts(filter: {id: {in: ["1", "MQ=="]}}) { total_count }
            }
            GRAPHQL, ['post' => $postId, 'category' => $categoryId]);

        self::assertSame($categoryId, $data['route']['categories'][0]['id']);
        self::assertSame($postId, $data['route']['id']);
        self::assertSame($postId, $data['urlResolver']['entity_uid']);
        self::assertNull($data['urlResolver']['id']);
        self::assertSame($postId, $data['blogPost']['id']);
        self::assertSame([['id' => $postId]], $data['blogCategory']['posts']['items']);
        self::assertSame(0, $data['wrongType']['total_count']);
        self::assertSame(0, $data['raw']['total_count']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function removedFields(): iterable
    {
        foreach (['uid', 'author_id', 'category_ids', 'tag_ids', 'store_ids', 'views_count'] as $name) {
            yield $name => ['{blogPosts{items{' . $name . '}}}'];
        }
        yield 'category parent' => ['{blogCategories{items{parent_id}}}'];
        yield 'category stores' => ['{blogCategories{items{store_ids}}}'];
        yield 'tag stores' => ['{blogTags{items{store_ids}}}'];
        yield 'legacy filter' => ['{blogPosts(filter:{category_id:{eq:"1"}}){total_count}}'];
        yield 'uid argument' => ['{blogPost(uid:"MQ=="){id}}'];
    }

    #[DataProvider('removedFields')]
    public function test_legacy_fields_and_filter_keys_are_absent_from_the_merged_schema(string $query): void
    {
        $result = $this->execute($query);
        self::assertNotEmpty($result['errors']);
        self::assertArrayNotHasKey('data', $result);
    }

    public function test_admin_mutations_use_typed_ids_and_preserve_links_on_partial_updates(): void
    {
        $category = $this->category('existing-category');
        $post = $this->post('existing-post', $category);
        $postId = base64_encode('blogpost/' . $post);
        $categoryId = base64_encode('blogcategory/' . $category);
        $query = <<<'GRAPHQL'
            mutation Edit($post: ID!, $category: ID!, $store: ID!) {
                created: createBlogPost(input: {
                    title: "New entry", status: PUBLISHED, categories: [$category], stores: [$store]
                }) { id categories { id } }
                updated: updateBlogPost(id: $post, input: {title: "Updated"}) { id title categories { id } }
                mismatch: deleteBlogPost(id: $category)
                wrongRelation: updateBlogPost(id: $post, input: {tags: [$category]}) { id }
                cleared: updateBlogPost(id: $post, input: {categories: []}) { categories { id } }
                removed: deleteBlogPost(id: $post)
            }
            GRAPHQL;
        $result = $this->execute($query, [
            'post' => $postId,
            'category' => $categoryId,
            'store' => $this->objectManager->get(StoreManagerInterface::class)->getStore()->getCode(),
        ], true);
        $data = $result['data'];
        self::assertSame([['mismatch'], ['wrongRelation']], array_column($result['errors'], 'path'));
        self::assertSame('graphql-input', $result['errors'][0]['extensions']['category']);
        self::assertSame('graphql-input', $result['errors'][1]['extensions']['category']);
        self::assertStringStartsWith('blogpost/', base64_decode($data['created']['id'], true));
        self::assertSame([['id' => $categoryId]], $data['created']['categories']);
        self::assertSame(['id' => $postId, 'title' => 'Updated', 'categories' => [['id' => $categoryId]]], $data['updated']);
        self::assertSame([], $data['cleared']['categories']);
        self::assertTrue($data['removed']);
    }

    public function test_a_mutation_sets_and_clears_the_unpublish_date(): void
    {
        $post = $this->post('post', $this->category('some-category'));

        $result = $this->execute(
            'mutation Limit($id: ID!) {
                set: updateBlogPost(id: $id, input: {unpublish_date: "2099-01-31 10:00:00"}) { unpublish_date }
                kept: updateBlogPost(id: $id, input: {title: "Changed"}) { unpublish_date }
                cleared: updateBlogPost(id: $id, input: {unpublish_date: null}) { unpublish_date }
                refused: updateBlogPost(id: $id, input: {unpublish_date: "1999-01-31 10:00:00"}) { unpublish_date }
            }',
            ['id' => base64_encode('blogpost/' . $post)],
            true
        );

        self::assertSame('2099-01-31 10:00:00', $result['data']['set']['unpublish_date']);
        self::assertSame('2099-01-31 10:00:00', $result['data']['kept']['unpublish_date']);
        self::assertSame([['refused']], array_column($result['errors'], 'path'));
        self::assertSame('graphql-input', $result['errors'][0]['extensions']['category']);
        self::assertNull($result['data']['cleared']['unpublish_date']);
    }

    public function test_a_mutation_can_feature_a_post(): void
    {
        $post = $this->post('post', $this->category('some-category'));

        $result = $this->execute(
            'mutation Feature($id: ID!) {
                updateBlogPost(id: $id, input: {is_featured: true}) { is_featured }
                createBlogPost(input: {title: "Draft"}) { is_featured }
            }',
            ['id' => base64_encode('blogpost/' . $post)],
            true
        );

        self::assertTrue($result['data']['updateBlogPost']['is_featured']);
        self::assertFalse($result['data']['createBlogPost']['is_featured']);
    }

    public function test_posts_can_be_sorted_and_filtered_by_featured(): void
    {
        $category = $this->category('some-category');
        $this->post('new', $category, '2023-01-01');
        $repository = $this->objectManager->get(PostRepositoryInterface::class);
        $repository->save($repository->getById($this->post('old', $category, '2021-01-01'))->setIsFeatured(true));

        $data = $this->execute('{
            sorted: blogPosts(sort: {is_featured: DESC, publish_date: DESC}) { items { url_key } }
            featured: blogPosts(filter: {is_featured: {eq: "1"}}) { items { url_key } }
        }')['data'];

        self::assertSame(['old', 'new'], array_column($data['sorted']['items'], 'url_key'));
        self::assertSame(['old'], array_column($data['featured']['items'], 'url_key'));
    }

    public function test_admin_granted_only_post_access_cannot_manage_categories(): void
    {
        $result = $this->execute('mutation {createBlogCategory(input: {title: "Forbidden"}) {id}}', [], true);
        self::assertSame('graphql-authorization', $result['errors'][0]['extensions']['category']);
        self::assertSame('Not authorized to access MageOS_Blog::category.', $result['errors'][0]['message']);
    }

    public function test_guest_cannot_write_even_with_an_invalid_id(): void
    {
        $result = $this->execute('mutation {deleteBlogPost(id: "1")}');
        self::assertSame('graphql-authorization', $result['errors'][0]['extensions']['category']);
        self::assertSame('Admin authentication required.', $result['errors'][0]['message']);
    }

    private function enableBlog(bool $enabled): void
    {
        $store = $this->objectManager->get(StoreManagerInterface::class)->getStore();
        $this->objectManager->get(MutableScopeConfigInterface::class)->setValue(
            Config::XML_PATH_ENABLED,
            $enabled ? '1' : '0',
            ScopeInterface::SCOPE_STORE,
            $store->getCode(),
        );
    }

    private function category(string $key, ?int $parentId = null, bool $active = true): int
    {
        $category = $this->objectManager->get(CategoryInterfaceFactory::class)->create();
        $category->setTitle($key)->setUrlKey($key)->setIsActive($active)->setStoreIds([0])->setParentId($parentId);

        return (int) $this->objectManager->get(CategoryRepositoryInterface::class)->save($category)->getCategoryId();
    }

    private function post(string $key, int $category, string $date = '2022-01-01'): int
    {
        $post = $this->objectManager->get(PostInterfaceFactory::class)->create();
        $post->setTitle($key)->setUrlKey($key)->setCategoryIds([$category])->setStoreIds([0])
            ->setStatus(BlogPostStatus::Published->value)->setPublishDate($date . ' 00:00:00');

        return (int) $this->objectManager->get(PostRepositoryInterface::class)->save($post)->getPostId();
    }

    /**
     * @param array<string, mixed> $variables
     * @return array<string, mixed>
     */
    private function query(string $query, array $variables = []): array
    {
        $result = $this->execute($query, $variables);
        self::assertSame([], $result['errors'] ?? []);

        return $result['data'];
    }

    /**
     * @param array<string, mixed> $variables
     * @return array<string, mixed>
     */
    private function execute(string $query, array $variables = [], bool $admin = false): array
    {
        $user = null;
        if ($admin) {
            $acl = $this->createStub(AuthorizationInterface::class);
            $acl->method('isAllowed')->willReturnCallback(static fn (string $resource): bool => $resource === 'MageOS_Blog::post');
            Bootstrap::getObjectManager()->addSharedInstance(new AdminAuthorization($acl), AdminAuthorization::class);
            $user = $this->createStub(UserContextInterface::class);
            $user->method('getUserType')->willReturn(UserContextInterface::USER_TYPE_ADMIN);
            $user->method('getUserId')->willReturn(1);
        }

        $this->objectManager->get(Fields::class)->setQuery($query, $variables);

        return $this->objectManager->get(QueryProcessor::class)->process(
            $this->objectManager->get(SchemaGeneratorInterface::class)->generate(),
            $query,
            $this->objectManager->get(ContextFactoryInterface::class)->create($user),
            $variables,
        );
    }
}
