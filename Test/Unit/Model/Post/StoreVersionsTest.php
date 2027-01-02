<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Model\Post;

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Phrase;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\Post\StoreVersions;
use MageOS\Blog\Model\StoreVisibility;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class StoreVersionsTest extends TestCase
{
    #[Test]
    public function a_store_view_gets_its_own_version_before_the_shared_post(): void
    {
        $shared = $this->post(7, [0], [8, 9]);
        $versions = $this->versions([8 => $this->post(8, [2, 3]), 9 => $this->post(9, [2])]);

        self::assertSame(7, $versions->getForStore($shared, 1)?->getPostId());
        self::assertSame(9, $versions->getForStore($shared, 2)?->getPostId());
        self::assertSame(8, $versions->getForStore($shared, 3)?->getPostId());
    }

    #[Test]
    public function a_store_view_can_be_without_the_post(): void
    {
        self::assertNull($this->versions([])->getForStore($this->post(7, [1]), 2));
    }

    #[Test]
    public function a_post_for_one_store_view_is_not_shared(): void
    {
        $versions = $this->versions([]);

        self::assertFalse($versions->isShared($this->post(7, [1])));
        self::assertTrue($versions->isShared($this->post(7, [1, 2])));
        self::assertTrue($versions->isShared($this->post(7, [0])));
        self::assertTrue($versions->isShared($this->post(7, [])));
    }

    #[Test]
    public function a_deleted_translation_is_skipped_and_the_group_is_loaded_once(): void
    {
        $post = $this->post(7, [1], [8, 9]);
        $repository = $this->createMock(PostRepositoryInterface::class);
        $repository->expects(self::exactly(2))->method('getById')->willReturnCallback(
            fn (int $id): PostInterface => $id === 9
                ? $this->post(9, [2])
                : throw new NoSuchEntityException(new Phrase('gone'))
        );
        $versions = new StoreVersions($repository, new StoreVisibility());

        $ids = static fn (PostInterface $item): ?int => $item->getPostId();
        self::assertSame([7, 9], array_map($ids, $versions->getGroup($post)));
        self::assertSame([7, 9], array_map($ids, $versions->getGroup($post)));
    }

    /**
     * @param array<int, PostInterface> $posts
     */
    private function versions(array $posts): StoreVersions
    {
        $repository = $this->createMock(PostRepositoryInterface::class);
        $repository->method('getById')->willReturnCallback(static fn (int $id): PostInterface => $posts[$id]);

        return new StoreVersions($repository, new StoreVisibility());
    }

    /**
     * @param int[] $storeIds
     * @param int[] $translationIds
     */
    private function post(int $id, array $storeIds, array $translationIds = []): PostInterface
    {
        $post = $this->createMock(PostInterface::class);
        $post->method('getPostId')->willReturn($id);
        $post->method('getStoreIds')->willReturn($storeIds);
        $post->method('getTranslationIds')->willReturn($translationIds);

        return $post;
    }
}
