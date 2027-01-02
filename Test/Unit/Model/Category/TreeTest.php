<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Model\Category;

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
use MageOS\Blog\Model\Category\Tree;
use MageOS\Blog\Test\Unit\Model\Url\PermalinkFixture;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class TreeTest extends TestCase
{
    /** @var array<int, mixed[]> */
    private array $filters = [];

    #[Test]
    public function categories_are_nested_below_their_parent(): void
    {
        $tree = $this->tree([$this->category(1, 'News'), $this->category(2, 'Events', 1), $this->category(3, 'Talks', 2)]);

        self::assertSame([[
            'id' => 1,
            'title' => 'News',
            'url' => 'https://shop.test/blog/category/news',
            'children' => [[
                'id' => 2,
                'title' => 'Events',
                'url' => 'https://shop.test/blog/category/events',
                'children' => [[
                    'id' => 3,
                    'title' => 'Talks',
                    'url' => 'https://shop.test/blog/category/talks',
                    'children' => [],
                ]],
            ]],
        ]], $tree->get(CategoryInterface::INCLUDE_IN_MENU));
    }

    #[Test]
    public function a_category_below_a_hidden_one_moves_to_the_first_level(): void
    {
        $tree = $this->tree([$this->category(2, 'Events', 99), $this->category(3, 'Tips')]);

        self::assertSame(['Events', 'Tips'], array_column($tree->get(CategoryInterface::INCLUDE_IN_MENU), 'title'));
    }

    #[Test]
    public function only_active_categories_of_the_store_view_with_the_flag_are_read(): void
    {
        self::assertSame([], $this->tree([])->get(CategoryInterface::INCLUDE_IN_MENU));
        self::assertSame([
            [CategoryInterface::IS_ACTIVE, 1, 'eq'],
            [CategoryInterface::INCLUDE_IN_MENU, 1, 'eq'],
            [CategoryInterface::STORE_IDS, [3, 0], 'in'],
        ], $this->filters);
    }

    /**
     * @param CategoryInterface[] $categories
     */
    private function tree(array $categories): Tree
    {
        $results = $this->createStub(CategorySearchResultsInterface::class);
        $results->method('getItems')->willReturn($categories);
        $repository = $this->createStub(CategoryRepositoryInterface::class);
        $repository->method('getList')->willReturn($results);
        $criteriaBuilder = $this->createStub(SearchCriteriaBuilder::class);
        $criteriaBuilder->method('addFilter')->willReturnCallback(
            function (mixed ...$filter) use ($criteriaBuilder): SearchCriteriaBuilder {
                $this->filters[] = $filter;

                return $criteriaBuilder;
            }
        );
        $criteriaBuilder->method('create')->willReturn(new SearchCriteria());
        $sortOrderBuilder = $this->createStub(SortOrderBuilder::class);
        $sortOrderBuilder->method('setField')->willReturnSelf();
        $sortOrderBuilder->method('setDirection')->willReturnSelf();
        $sortOrderBuilder->method('create')->willReturn(new SortOrder());

        return new Tree(
            $repository,
            $criteriaBuilder,
            $sortOrderBuilder,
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
