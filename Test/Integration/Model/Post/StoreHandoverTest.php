<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Model\Post;

use Magento\TestFramework\Helper\Bootstrap;
use Magento\UrlRewrite\Model\UrlFinderInterface;
use Magento\UrlRewrite\Service\V1\Data\UrlRewrite;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\PostManagementInterface;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\BlogPostStatus;
use MageOS\Blog\Test\Integration\SecondStoreTrait;
use PHPUnit\Framework\TestCase;

/**
 * A store view keeps the shared post until its own translation is published.
 *
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 * @magentoDataFixture Magento/Store/_files/store.php
 */
final class StoreHandoverTest extends TestCase
{
    use SecondStoreTrait;

    public function test_publishing_a_translation_takes_its_store_view_over(): void
    {
        $shared = $this->post('shared', [0]);
        $draft = $this->post('local', [$this->secondStoreId()], BlogPostStatus::Draft, [$shared]);
        self::assertSame([0], $this->storesOf($shared), 'a draft changes nothing');
        self::assertSame(0, $this->rewrite('blog/shared')?->getRedirectType());
        self::assertNull($this->repository()->getById($draft)->getPublishDate());

        Bootstrap::getObjectManager()->get(PostManagementInterface::class)->publish($draft);

        self::assertNotNull($this->repository()->getById($draft)->getPublishDate(), 'or it would be last in the lists');
        self::assertNotContains(0, $this->storesOf($shared));
        self::assertNotContains($this->secondStoreId(), $this->storesOf($shared));
        self::assertContains(1, $this->storesOf($shared));
        $this->assertRedirects('blog/shared', 'blog/local');
        self::assertSame(0, $this->rewrite('blog/shared', 1)?->getRedirectType(), 'the other store view');
    }

    public function test_linking_two_published_posts_from_either_side_does_the_same(): void
    {
        $shared = $this->post('shared', [0]);
        $local = $this->post('local', [$this->secondStoreId()]);

        $this->repository()->save($this->repository()->getById($shared)->setTranslationIds([$local]));

        self::assertNotContains($this->secondStoreId(), $this->storesOf($shared));
        $this->assertRedirects('blog/shared', 'blog/local');
    }

    public function test_the_redirect_follows_the_translation(): void
    {
        $shared = $this->post('shared', [0]);
        $local = $this->post('local', [$this->secondStoreId()], BlogPostStatus::Published, [$shared]);

        $this->repository()->save($this->repository()->getById($local)->setUrlKey('renamed'));

        $this->assertRedirects('blog/shared', 'blog/renamed');
        $this->assertRedirects('blog/local', 'blog/renamed');
    }

    public function test_the_shared_post_gets_its_url_back_with_the_store_view(): void
    {
        $shared = $this->post('shared', [0]);
        $local = $this->post('local', [$this->secondStoreId()], BlogPostStatus::Published, [$shared]);

        $this->repository()->deleteById($local);
        $this->repository()->save($this->repository()->getById($shared)->setStoreIds([0]));

        self::assertSame(0, $this->rewrite('blog/shared')?->getRedirectType());
    }

    private function assertRedirects(string $from, string $to): void
    {
        $rewrite = $this->rewrite($from);
        self::assertNotNull($rewrite, $from);
        self::assertSame([301, $to], [(int) $rewrite->getRedirectType(), $rewrite->getTargetPath()]);
    }

    private function rewrite(string $path, ?int $storeId = null): ?UrlRewrite
    {
        $rewrite = Bootstrap::getObjectManager()->get(UrlFinderInterface::class)->findOneByData([
            UrlRewrite::REQUEST_PATH => $path,
            UrlRewrite::STORE_ID => $storeId ?? $this->secondStoreId(),
        ]);
        $rewrite?->setRedirectType((int) $rewrite->getRedirectType());

        return $rewrite;
    }

    /**
     * @return int[]
     */
    private function storesOf(int $postId): array
    {
        return $this->repository()->getById($postId)->getStoreIds();
    }

    /**
     * @param int[] $storeIds
     * @param int[] $translationIds
     */
    private function post(
        string $urlKey,
        array $storeIds,
        BlogPostStatus $status = BlogPostStatus::Published,
        array $translationIds = []
    ): int {
        $post = Bootstrap::getObjectManager()->create(PostInterfaceFactory::class)->create();
        self::assertInstanceOf(PostInterface::class, $post);
        $post->setTitle($urlKey)
            ->setUrlKey($urlKey)
            ->setStatus($status->value)
            ->setStoreIds($storeIds)
            ->setTranslationIds($translationIds);

        return (int) $this->repository()->save($post)->getPostId();
    }

    private function repository(): PostRepositoryInterface
    {
        return Bootstrap::getObjectManager()->get(PostRepositoryInterface::class);
    }
}
