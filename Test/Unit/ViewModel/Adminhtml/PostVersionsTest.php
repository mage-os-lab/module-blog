<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\ViewModel\Adminhtml;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Registry;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\BlogPostStatus;
use MageOS\Blog\Model\Post\StoreVersions;
use MageOS\Blog\Model\Post\VersionLinker;
use MageOS\Blog\Model\StoreVisibility;
use MageOS\Blog\ViewModel\Adminhtml\PostVersions;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PostVersionsTest extends TestCase
{
    #[Test]
    public function every_store_view_says_what_it_uses(): void
    {
        $viewModel = $this->viewModel($this->post(7, [1, 3], [8]), [8 => $this->post(8, [2], [], BlogPostStatus::Draft)]);

        self::assertSame(['shared', 'Shared: Post 7'], [$viewModel->getState(1), $viewModel->getStateLabel(1)]);
        self::assertSame(['own', 'Own version (Draft)'], [$viewModel->getState(2), $viewModel->getStateLabel(2)]);
        self::assertSame(['missing', 'Not available'], [$viewModel->getState(4), $viewModel->getStateLabel(4)]);
    }

    #[Test]
    public function the_button_names_the_store_views_of_the_post(): void
    {
        self::assertSame('Store 2', $this->viewModel($this->post(7, [2]))->getSelectionLabel());
        self::assertSame('2 store views', $this->viewModel($this->post(7, [1, 2]))->getSelectionLabel());
        self::assertSame('All Store Views', $this->viewModel($this->post(7, [0]))->getSelectionLabel());
        self::assertSame('All Store Views', $this->viewModel($this->post(7, []))->getSelectionLabel());
    }

    #[Test]
    public function the_chosen_store_view_comes_before_the_one_of_the_post(): void
    {
        self::assertSame(3, $this->viewModel($this->post(7, [2]), [], 3)->getStoreId());
        self::assertSame(2, $this->viewModel($this->post(7, [2]))->getStoreId());
        self::assertSame(0, $this->viewModel($this->post(7, [0]))->getStoreId());
    }

    #[Test]
    public function a_new_post_has_no_versions(): void
    {
        $viewModel = $this->viewModel(null);

        self::assertNull($viewModel->getPost());
        self::assertNull($viewModel->getVersion(1));
        self::assertSame([], $viewModel->getLinkCandidates());
    }

    /**
     * @param array<int, PostInterface> $translations
     */
    private function viewModel(?PostInterface $post, array $translations = [], int $storeId = 0): PostVersions
    {
        $registry = $this->createMock(Registry::class);
        $registry->method('registry')->willReturn($post);
        $request = $this->createMock(RequestInterface::class);
        $request->method('getParam')->willReturn($storeId > 0 ? (string) $storeId : null);
        $repository = $this->createMock(PostRepositoryInterface::class);
        $repository->method('getById')->willReturnCallback(static fn (int $id): PostInterface => $translations[$id]);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturnCallback(function (int $id): StoreInterface {
            $store = $this->createMock(StoreInterface::class);
            $store->method('getName')->willReturn('Store ' . $id);

            return $store;
        });

        return new PostVersions(
            $registry,
            $request,
            $storeManager,
            new StoreVersions($repository, new StoreVisibility()),
            $this->createMock(VersionLinker::class)
        );
    }

    /**
     * @param int[] $storeIds
     * @param int[] $translationIds
     */
    private function post(
        int $id,
        array $storeIds,
        array $translationIds = [],
        BlogPostStatus $status = BlogPostStatus::Published
    ): PostInterface {
        $post = $this->createMock(PostInterface::class);
        $post->method('getPostId')->willReturn($id);
        $post->method('getTitle')->willReturn('Post ' . $id);
        $post->method('getStoreIds')->willReturn($storeIds);
        $post->method('getTranslationIds')->willReturn($translationIds);
        $post->method('getStatus')->willReturn($status->value);

        return $post;
    }
}
