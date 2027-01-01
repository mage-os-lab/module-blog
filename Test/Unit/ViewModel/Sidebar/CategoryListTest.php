<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\ViewModel\Sidebar;

use Magento\Framework\Api\SearchCriteria;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SortOrder;
use Magento\Framework\Api\SortOrderBuilder;
use Magento\Framework\UrlInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Api\CategoryRepositoryInterface;
use MageOS\Blog\Api\Data\CategoryInterface;
use MageOS\Blog\Api\Data\CategorySearchResultsInterface;
use MageOS\Blog\Model\Post\PostsByAssignmentProvider;
use MageOS\Blog\Test\Unit\Model\Url\PermalinkFixture;
use MageOS\Blog\ViewModel\Sidebar\CategoryList;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CategoryListTest extends TestCase
{
    #[Test]
    public function categories_are_nested_with_their_number_of_posts(): void
    {
        $tree = $this->list([$this->category(1, 'News'), $this->category(2, 'Events', 1)], [2 => 4])->getTree();

        self::assertSame([[
            'title' => 'News',
            'url' => 'https://shop.test/blog/category/news',
            'count' => 0,
            'children' => [[
                'title' => 'Events',
                'url' => 'https://shop.test/blog/category/events',
                'count' => 4,
                'children' => [],
            ]],
        ]], $tree);
    }

    #[Test]
    public function a_category_below_a_hidden_one_moves_to_the_first_level(): void
    {
        $tree = $this->list([$this->category(2, 'Events', 99), $this->category(3, 'Tips')])->getTree();

        self::assertSame(['Events', 'Tips'], array_column($tree, 'title'));
    }

    #[Test]
    public function without_categories_there_is_no_list(): void
    {
        self::assertSame([], $this->list([])->getTree());
    }

    #[Test]
    public function a_new_category_and_a_new_post_refresh_the_list(): void
    {
        self::assertSame(
            ['mageos_blog_category_list', 'mageos_blog_post_list'],
            $this->list([])->getIdentities()
        );
    }

    /**
     * @param CategoryInterface[] $categories
     * @param array<int, int> $counts
     */
    private function list(array $categories, array $counts = []): CategoryList
    {
        $results = $this->createStub(CategorySearchResultsInterface::class);
        $results->method('getItems')->willReturn($categories);
        $repository = $this->createStub(CategoryRepositoryInterface::class);
        $repository->method('getList')->willReturn($results);
        $criteriaBuilder = $this->createStub(SearchCriteriaBuilder::class);
        $criteriaBuilder->method('addFilter')->willReturnSelf();
        $criteriaBuilder->method('create')->willReturn(new SearchCriteria());
        $sortOrderBuilder = $this->createStub(SortOrderBuilder::class);
        $sortOrderBuilder->method('setField')->willReturnSelf();
        $sortOrderBuilder->method('setDirection')->willReturnSelf();
        $sortOrderBuilder->method('create')->willReturn(new SortOrder());
        $provider = $this->createStub(PostsByAssignmentProvider::class);
        $provider->method('countsByCategory')->willReturn($counts);

        return new CategoryList(
            $repository,
            $criteriaBuilder,
            $sortOrderBuilder,
            $provider,
            $this->storeManager(),
            $this->urlBuilder(),
            PermalinkFixture::create()
        );
    }

    private function category(int $id, string $title, ?int $parentId = null): CategoryInterface
    {
        $category = $this->createStub(CategoryInterface::class);
        $category->method('getCategoryId')->willReturn($id);
        $category->method('getTitle')->willReturn($title);
        $category->method('getUrlKey')->willReturn(strtolower($title));
        $category->method('getParentId')->willReturn($parentId);

        return $category;
    }

    private function storeManager(): StoreManagerInterface
    {
        $store = $this->createStub(StoreInterface::class);
        $store->method('getId')->willReturn(3);
        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);

        return $storeManager;
    }

    private function urlBuilder(): UrlInterface
    {
        $urlBuilder = $this->createStub(UrlInterface::class);
        $urlBuilder->method('getUrl')->willReturnCallback(
            static fn (string $route, array $params): string => 'https://shop.test/' . $params['_direct']
                . (isset($params['_query']) ? '?' . http_build_query($params['_query']) : '')
        );

        return $urlBuilder;
    }
}
