<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Model\Post;

use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\Post\PreviewStores;
use MageOS\Blog\Model\StoreVisibility;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PreviewStoresTest extends TestCase
{
    /**
     * Stores: 1 and 2 usable, 3 without the blog, 4 inactive. The default store view is 2.
     *
     * @param int[] $postStoreIds
     * @param int[] $expected
     */
    #[Test]
    #[DataProvider('posts')]
    public function only_usable_store_views_of_the_post_are_offered(array $postStoreIds, array $expected): void
    {
        $stores = [];
        foreach ([1 => true, 2 => true, 3 => true, 4 => false] as $id => $active) {
            $store = $this->createStub(StoreInterface::class);
            $store->method('getId')->willReturn($id);
            $store->method('getIsActive')->willReturn((int) $active);
            $stores[$id] = $store;
        }
        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStores')->willReturn($stores);
        $storeManager->method('getDefaultStoreView')->willReturn($stores[2]);
        $config = $this->createStub(Config::class);
        $config->method('isEnabled')->willReturnCallback(static fn (?int $storeId): bool => $storeId !== 3);
        $post = $this->createStub(PostInterface::class);
        $post->method('getStoreIds')->willReturn($postStoreIds);

        $offered = (new PreviewStores($storeManager, $config, new StoreVisibility()))->forPost($post);

        self::assertSame($expected, array_keys($offered));
    }

    /**
     * @return array<string, array{int[], int[]}>
     */
    public static function posts(): array
    {
        return [
            'all store views, the default first' => [[0], [2, 1]],
            'one store view' => [[1], [1]],
            'only store views that cannot show it' => [[3, 4], []],
        ];
    }
}
