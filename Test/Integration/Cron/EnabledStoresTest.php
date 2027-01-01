<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Cron;

use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Helper\Bootstrap;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\PostRepositoryInterface;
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
    #[TestWith(['1', BlogPostStatus::Published])]
    #[TestWith(['0', BlogPostStatus::Scheduled])]
    public function test_cron_runs_when_one_store_view_uses_the_blog(
        string $onOtherStoreView,
        BlogPostStatus $scheduledBecomes,
    ): void {
        $config = Bootstrap::getObjectManager()->get(MutableScopeConfigInterface::class);
        $config->setValue(Config::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, 'default');
        $config->setValue(Config::XML_PATH_ENABLED, $onOtherStoreView, ScopeInterface::SCOPE_STORE, 'test');
        $scheduled = $this->scheduledPost();

        Bootstrap::getObjectManager()->get(PublishScheduledPosts::class)->execute();

        self::assertSame($scheduledBecomes->value, $this->repository()->getById($scheduled)->getStatus());
    }

    private function scheduledPost(): int
    {
        $post = Bootstrap::getObjectManager()->get(PostInterfaceFactory::class)->create()
            ->setTitle('Post')
            ->setUrlKey('post-' . uniqid())
            ->setStatus(BlogPostStatus::Scheduled->value)
            ->setPublishDate(gmdate('Y-m-d H:i:s', time() - 7200))
            ->setStoreIds([0]);

        return (int) $this->repository()->save($post)->getPostId();
    }

    private function repository(): PostRepositoryInterface
    {
        return Bootstrap::getObjectManager()->get(PostRepositoryInterface::class);
    }
}
