<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\ViewModel\Sidebar;

use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Api\Data\CategoryInterface;
use MageOS\Blog\Model\Category\Tree;
use MageOS\Blog\Model\Post\PostsByAssignmentProvider;
use MageOS\Blog\ViewModel\Sidebar\CategoryList;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CategoryListTest extends TestCase
{
    #[Test]
    public function every_category_has_its_number_of_posts(): void
    {
        $events = ['id' => 2, 'title' => 'Events', 'url' => '/events', 'children' => []];
        $tree = $this->list([['id' => 1, 'title' => 'News', 'url' => '/news', 'children' => [$events]]], [2 => 4])->getTree();

        self::assertSame([[
            'title' => 'News',
            'url' => '/news',
            'count' => 0,
            'children' => [['title' => 'Events', 'url' => '/events', 'count' => 4, 'children' => []]],
        ]], $tree);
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
     * @param array<int, array<string, mixed>> $categories
     * @param array<int, int> $counts
     */
    private function list(array $categories, array $counts = []): CategoryList
    {
        $tree = $this->createStub(Tree::class);
        $tree->method('get')->willReturnMap([[CategoryInterface::INCLUDE_IN_SIDEBAR, $categories]]);
        $provider = $this->createStub(PostsByAssignmentProvider::class);
        $provider->method('countsByCategory')->willReturnMap([[3, $counts]]);
        $store = $this->createStub(StoreInterface::class);
        $store->method('getId')->willReturn(3);
        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);

        return new CategoryList($tree, $provider, $storeManager);
    }
}
