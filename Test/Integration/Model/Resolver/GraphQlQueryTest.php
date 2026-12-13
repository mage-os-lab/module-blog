<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Model\Resolver;

use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\GraphQl\Query\Fields;
use Magento\Framework\GraphQl\Query\QueryProcessor;
use Magento\Framework\GraphQl\Schema\SchemaGeneratorInterface;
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

    public function test_zero_in_a_parent_filter_includes_only_real_roots_and_the_requested_children(): void
    {
        $root = $this->category('root-a');
        $this->category('root-b');
        $this->category('child', $root);
        $this->category('child-of-inactive', $this->category('inactive', null, false));

        $data = $this->query(<<<'GRAPHQL'
            query Tree($parent: String!) {
                roots: blogCategories(filter: {parent: {eq: "0"}}) { total_count items { url_key } }
                mixed: blogCategories(filter: {parent_id: {in: ["0", $parent]}}) { total_count items { url_key } }
            }
            GRAPHQL, ['parent' => (string) $root]);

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
                blogPosts(filter: {publish_date: $range}) { total_count items { uid url_key } }
                route(url: "blog/category/journal") {
                    __typename
                    ... on BlogCategory {
                        posts(filter: {publish_date: $range}) { total_count items { uid url_key } }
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
            GRAPHQL, ['filter' => ['category' => ['eq' => (string) $first, 'in' => [(string) $second]]]]);

        self::assertEqualsCanonicalizing(['one', 'two'], array_column($data['blogPosts']['items'], 'url_key'));
        self::assertSame(['one'], array_column($data['blogCategory']['posts']['items'], 'url_key'));
    }

    public function test_empty_or_malformed_filters_do_not_select_global_posts(): void
    {
        $id = $this->category('journal');
        $this->post('global-post', $id);

        $data = $this->query(<<<'GRAPHQL'
            query Posts($invalid: String!) {
                emptyStores: blogPosts(filter: {store: {in: []}}) { total_count }
                badStore: blogPosts(filter: {store_id: {eq: "bad"}}) { total_count }
                badCategory: blogPosts(filter: {category: {eq: $invalid}}) { total_count }
                allStores: blogPosts(filter: {store: {eq: "0"}}) { total_count }
            }
            GRAPHQL, ['invalid' => $id . '.5']);

        self::assertSame(0, $data['emptyStores']['total_count']);
        self::assertSame(0, $data['badStore']['total_count']);
        self::assertSame(0, $data['badCategory']['total_count']);
        self::assertSame(1, $data['allStores']['total_count']);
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

    private function post(string $key, int $category, string $date = '2022-01-01'): void
    {
        $post = $this->objectManager->get(PostInterfaceFactory::class)->create();
        $post->setTitle($key)->setUrlKey($key)->setCategoryIds([$category])->setStoreIds([0])
            ->setStatus(BlogPostStatus::Published->value)->setPublishDate($date . ' 00:00:00');
        $this->objectManager->get(PostRepositoryInterface::class)->save($post);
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
    private function execute(string $query, array $variables = []): array
    {
        $this->objectManager->get(Fields::class)->setQuery($query, $variables);

        return $this->objectManager->get(QueryProcessor::class)->process(
            $this->objectManager->get(SchemaGeneratorInterface::class)->generate(),
            $query,
            $this->objectManager->get(ContextFactoryInterface::class)->create(),
            $variables,
        );
    }
}
