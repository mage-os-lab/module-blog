<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\ViewModel\Sidebar;

use Magento\Framework\UrlInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Api\AuthorRepositoryInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\Post\PostsByAssignmentProvider;
use MageOS\Blog\Test\Unit\Model\Url\PermalinkFixture;
use MageOS\Blog\Test\Unit\ViewModel\TimezoneFixture;
use MageOS\Blog\ViewModel\Sidebar\RecentPosts;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class RecentPostsTest extends TestCase
{
    #[Test]
    public function the_setting_limits_the_posts_of_the_store_view(): void
    {
        $post = $this->createStub(PostInterface::class);
        $post->method('getPostId')->willReturn(8);
        $provider = $this->createMock(PostsByAssignmentProvider::class);
        $provider->expects(self::once())->method('recent')->with(3, 5)->willReturn([$post]);
        $viewModel = $this->viewModel($provider, 5);

        self::assertSame([$post], $viewModel->getPosts());
        self::assertContains('mageos_blog_post_8', $viewModel->getIdentities());
        self::assertContains('mageos_blog_post_list', $viewModel->getIdentities());
    }

    #[Test]
    public function no_posts_are_loaded_for_zero(): void
    {
        $provider = $this->createMock(PostsByAssignmentProvider::class);
        $provider->expects(self::never())->method('recent');

        self::assertSame([], $this->viewModel($provider, 0)->getPosts());
    }

    private function viewModel(PostsByAssignmentProvider $provider, int $count): RecentPosts
    {
        $config = $this->createStub(Config::class);
        $config->method('getRecentPostsCount')->willReturn($count);

        return new RecentPosts(
            $provider,
            $this->storeManager(),
            $this->createStub(UrlInterface::class),
            $this->createStub(AuthorRepositoryInterface::class),
            $config,
            PermalinkFixture::create(),
            TimezoneFixture::create()
        );
    }

    private function storeManager(): StoreManagerInterface
    {
        $store = $this->createStub(StoreInterface::class);
        $store->method('getId')->willReturn(3);
        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);

        return $storeManager;
    }
}
