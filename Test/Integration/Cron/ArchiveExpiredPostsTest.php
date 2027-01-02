<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Cron;

use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\Exception\InputException;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Helper\Bootstrap;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\Data\TagInterfaceFactory;
use MageOS\Blog\Api\PostManagementInterface;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Api\TagRepositoryInterface;
use MageOS\Blog\Cron\ArchiveExpiredPosts;
use MageOS\Blog\Cron\PublishScheduledPosts;
use MageOS\Blog\Model\BlogPostStatus;
use MageOS\Blog\Model\Config;
use PHPUnit\Framework\TestCase;

/**
 * @magentoAppArea crontab
 * @magentoDbIsolation enabled
 */
final class ArchiveExpiredPostsTest extends TestCase
{
    protected function setUp(): void
    {
        Bootstrap::getObjectManager()->get(MutableScopeConfigInterface::class)
            ->setValue(Config::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE);
    }

    public function test_cron_archives_a_post_and_keeps_its_links(): void
    {
        $tagId = (int) Bootstrap::getObjectManager()->get(TagRepositoryInterface::class)->save(
            Bootstrap::getObjectManager()->get(TagInterfaceFactory::class)->create()->setTitle('Sale')->setUrlKey('sale')
        )->getTagId();
        $expired = $this->post(BlogPostStatus::Published, -7200, -60, [$tagId]);
        $running = $this->post(BlogPostStatus::Published, -7200, 3600);
        $endless = $this->post(BlogPostStatus::Published, -7200, null);
        $draft = $this->post(BlogPostStatus::Draft, -7200, -60);

        $this->archive();

        self::assertSame(BlogPostStatus::Archived->value, $this->statusOf($expired));
        self::assertSame([$tagId], $this->repository()->getById($expired)->getTagIds());
        self::assertSame([1], $this->repository()->getById($expired)->getStoreIds());
        self::assertSame(BlogPostStatus::Published->value, $this->statusOf($running));
        self::assertSame(BlogPostStatus::Published->value, $this->statusOf($endless));
        self::assertSame(BlogPostStatus::Draft->value, $this->statusOf($draft));
    }

    public function test_a_post_whose_time_passed_while_cron_was_down_never_goes_online(): void
    {
        $missed = $this->post(BlogPostStatus::Scheduled, -7200, -3600);

        Bootstrap::getObjectManager()->get(PublishScheduledPosts::class)->execute();
        self::assertSame(BlogPostStatus::Scheduled->value, $this->statusOf($missed));

        $this->archive();
        self::assertSame(BlogPostStatus::Archived->value, $this->statusOf($missed));
    }

    public function test_a_post_that_is_published_again_stays_online(): void
    {
        $post = $this->post(BlogPostStatus::Published, -7200, -60);
        $this->archive();

        Bootstrap::getObjectManager()->get(PostManagementInterface::class)->publish($post);
        $this->archive();

        self::assertSame(BlogPostStatus::Published->value, $this->statusOf($post));
        self::assertNull($this->repository()->getById($post)->getUnpublishDate());
    }

    public function test_the_dates_cannot_be_the_wrong_way_round(): void
    {
        $this->expectException(InputException::class);

        $this->post(BlogPostStatus::Scheduled, 7200, 3600);
    }

    private function archive(): void
    {
        Bootstrap::getObjectManager()->get(ArchiveExpiredPosts::class)->execute();
    }

    /**
     * An expired post was published before its date: it gets the date in a second save.
     *
     * @param int[] $tagIds
     */
    private function post(BlogPostStatus $status, int $publishIn, ?int $unpublishIn, array $tagIds = []): int
    {
        $post = Bootstrap::getObjectManager()->get(PostInterfaceFactory::class)->create()
            ->setTitle('Post')
            ->setUrlKey('post-' . uniqid())
            ->setStatus($status->value)
            ->setPublishDate(gmdate('Y-m-d H:i:s', time() + $publishIn))
            ->setStoreIds([1])
            ->setTagIds($tagIds);
        $post = $this->repository()->save($post);
        $post->setUnpublishDate($unpublishIn === null ? null : gmdate('Y-m-d H:i:s', time() + $unpublishIn));

        return (int) $this->repository()->save($post)->getPostId();
    }

    private function statusOf(int $postId): int
    {
        return $this->repository()->getById($postId)->getStatus();
    }

    private function repository(): PostRepositoryInterface
    {
        return Bootstrap::getObjectManager()->get(PostRepositoryInterface::class);
    }
}
