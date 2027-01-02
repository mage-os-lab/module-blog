<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Model\Post;

use Magento\Framework\Api\SearchCriteria;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\Data\PostSearchResultsInterface;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\Post\Link\StoreLinkManager;
use MageOS\Blog\Model\Post\Link\TranslationLinkManager;
use MageOS\Blog\Model\Post\Translations;
use MageOS\Blog\Model\StoreVisibility;
use MageOS\Blog\Model\Url\Permalink;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class TranslationsTest extends TestCase
{
    /**
     * The store manager lists the current store first. Pages that disagree on the order would give
     * different URLs for a language that two store views share.
     */
    #[Test]
    public function the_order_does_not_depend_on_the_current_store_view(): void
    {
        self::assertSame([2, 1, 3], $this->storesOf([3, 1, 2]));
        self::assertSame([2, 1, 3], $this->storesOf([1, 2, 3]));
    }

    #[Test]
    public function inactive_store_views_and_store_views_without_the_blog_are_left_out(): void
    {
        self::assertSame([2, 1], $this->storesOf([1, 2, 3, 4], inactive: 3, withoutBlog: 4));
    }

    /**
     * @param int[] $storeOrder
     * @return int[]
     */
    private function storesOf(array $storeOrder, int $inactive = 0, int $withoutBlog = 0): array
    {
        $links = $this->createMock(TranslationLinkManager::class);
        $links->method('getLinkedIds')->willReturn([8]);
        $storeLinks = $this->createMock(StoreLinkManager::class);
        $storeLinks->method('getLinkedIdsForMany')->willReturn([7 => [0], 8 => [1]]);

        $results = $this->createMock(PostSearchResultsInterface::class);
        $results->method('getItems')->willReturn([$this->post(8), $this->post(7)]);
        $repository = $this->createMock(PostRepositoryInterface::class);
        $repository->method('getList')->willReturn($results);
        $criteriaBuilder = $this->createMock(SearchCriteriaBuilder::class);
        $criteriaBuilder->method('addFilter')->willReturnSelf();
        $criteriaBuilder->method('create')->willReturn($this->createMock(SearchCriteria::class));

        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStores')->willReturn(
            array_map(fn (int $id): Store => $this->store($id, $id !== $inactive), $storeOrder)
        );
        $storeManager->method('getDefaultStoreView')->willReturn($this->store(2, true));

        $config = $this->createMock(Config::class);
        $config->method('isEnabled')->willReturnCallback(static fn (?int $id): bool => $id !== $withoutBlog);

        return array_keys((new Translations(
            $links,
            $storeLinks,
            $repository,
            $criteriaBuilder,
            $storeManager,
            new StoreVisibility(),
            $config,
            $this->createMock(Permalink::class)
        ))->getByStore(7));
    }

    private function post(int $id): PostInterface
    {
        $post = $this->createMock(PostInterface::class);
        $post->method('getPostId')->willReturn($id);

        return $post;
    }

    private function store(int $id, bool $active): Store
    {
        $store = $this->createMock(Store::class);
        $store->method('getId')->willReturn($id);
        $store->method('getIsActive')->willReturn($active);

        return $store;
    }
}
