<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Cron;

use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Helper\Bootstrap;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Cron\ArchiveExpiredPosts;
use MageOS\Blog\Cron\PublishScheduledPosts;
use MageOS\Blog\Model\BlogPostStatus;
use MageOS\Blog\Model\Config;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/**
 * Cron runs in the default store view, also when the blog is only used on another one.
 *
 * @magentoAppArea crontab
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 * @magentoDataFixture Magento/Store/_files/store.php
 */
final class EnabledStoresTest extends TestCase
{
    #[TestWith(['1', BlogPostStatus::Published, BlogPostStatus::Archived])]
    #[TestWith(['0', BlogPostStatus::Scheduled, BlogPostStatus::Published])]
    public function test_cron_runs_when_one_store_view_uses_the_blog(
        string $onOtherStoreView,
        BlogPostStatus $scheduledBecomes,
        BlogPostStatus $expiredBecomes,
    ): void {
        $config = Bootstrap::getObjectManager()->get(MutableScopeConfigInterface::class);
        $config->setValue(Config::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, 'default');
        $config->setValue(Config::XML_PATH_ENABLED, $onOtherStoreView, ScopeInterface::SCOPE_STORE, 'test');
        $scheduled = $this->post(BlogPostStatus::Scheduled, null);
        $expired = $this->post(BlogPostStatus::Published, gmdate('Y-m-d H:i:s', time() - 60));

        Bootstrap::getObjectManager()->get(PublishScheduledPosts::class)->execute();
        Bootstrap::getObjectManager()->get(ArchiveExpiredPosts::class)->execute();

        self::assertSame($scheduledBecomes->value, $this->repository()->getById($scheduled)->getStatus());
        self::assertSame($expiredBecomes->value, $this->repository()->getById($expired)->getStatus());
    }

    private function post(BlogPostStatus $status, ?string $unpublishDate): int
    {
        $post = Bootstrap::getObjectManager()->get(PostInterfaceFactory::class)->create()
            ->setTitle('Post')
            ->setUrlKey('post-' . uniqid())
            ->setStatus($status->value)
            ->setPublishDate(gmdate('Y-m-d H:i:s', time() - 7200))
            ->setStoreIds([0]);
        $post = $this->repository()->save($post);
        // In a second save: publishing a post clears a date that is already over.
        $post->setUnpublishDate($unpublishDate);

        return (int) $this->repository()->save($post)->getPostId();
    }

    private function repository(): PostRepositoryInterface
    {
        return Bootstrap::getObjectManager()->get(PostRepositoryInterface::class);
    }
}
