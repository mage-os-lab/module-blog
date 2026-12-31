<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Model\Post;

use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Model\BlogPostStatus;
use MageOS\Blog\Model\Post\StoreHandover;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class StoreHandoverTest extends TestCase
{
    /**
     * @param array<int, array{int[], BlogPostStatus}> $posts
     * @param array<int, array<int, int>> $expected
     */
    #[Test]
    #[DataProvider('translationGroups')]
    public function the_more_specific_published_post_takes_the_store_view(array $posts, array $expected): void
    {
        $mocks = [];
        foreach ($posts as $id => [$storeIds, $status]) {
            $post = $this->createMock(PostInterface::class);
            $post->method('getPostId')->willReturn($id);
            $post->method('getStoreIds')->willReturn($storeIds);
            $post->method('getStatus')->willReturn($status->value);
            $mocks[] = $post;
        }

        self::assertSame($expected, $this->handover()->resolve($mocks));
    }

    /**
     * @return array<string, array{array<int, array{int[], BlogPostStatus}>, array<int, array<int, int>>}>
     */
    public static function translationGroups(): array
    {
        $published = BlogPostStatus::Published;

        return [
            'all store views and one of them' => [[7 => [[0], $published], 8 => [[2], $published]], [7 => [2 => 8]]],
            'no store view counts as all' => [[7 => [[], $published], 8 => [[2], $published]], [7 => [2 => 8]]],
            'a list and one of them' => [[7 => [[1, 2], $published], 8 => [[2], $published]], [7 => [2 => 8]]],
            'two versions' => [
                [7 => [[0], $published], 8 => [[2], $published], 9 => [[3], $published]],
                [7 => [2 => 8, 3 => 9]],
            ],
            'the most specific one wins' => [
                [7 => [[0], $published], 8 => [[1, 2], $published], 9 => [[2], $published]],
                [8 => [2 => 9], 7 => [1 => 8, 2 => 9]],
            ],
            'a draft takes nothing' => [[7 => [[0], $published], 8 => [[2], BlogPostStatus::Draft]], []],
            'a draft gives nothing' => [[7 => [[0], BlogPostStatus::Draft], 8 => [[2], $published]], []],
            'the same store views' => [[7 => [[2], $published], 8 => [[2], $published]], []],
            'different store views' => [[7 => [[1], $published], 8 => [[2], $published]], []],
            'never the last store view' => [
                [7 => [[1, 2], $published], 8 => [[1], $published], 9 => [[2], $published]],
                [],
            ],
        ];
    }

    #[Test]
    public function all_store_views_becomes_a_list(): void
    {
        self::assertSame([1, 3], $this->handover()->remaining([0], [2]));
        self::assertSame([1, 3], $this->handover()->remaining([], [2]));
        self::assertSame([3], $this->handover()->remaining([2, 3], [2]));
    }

    private function handover(): StoreHandover
    {
        $stores = [];
        foreach ([3, 1, 2] as $id) {
            $store = $this->createMock(StoreInterface::class);
            $store->method('getId')->willReturn($id);
            $stores[] = $store;
        }
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStores')->willReturn($stores);

        return new StoreHandover($storeManager);
    }
}
