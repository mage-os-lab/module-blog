<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Model;

use Magento\PageCache\Model\Cache\Type as PageCache;
use Magento\TestFramework\Helper\Bootstrap;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\BlogPostStatus;
use MageOS\Blog\Model\Post;
use PHPUnit\Framework\TestCase;

/**
 * Saving a post must clear the cached pages that list posts, also when the post is not on them yet.
 *
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 * @magentoCache full_page enabled
 */
final class PostCacheTagsTest extends TestCase
{
    private const CACHE_ID = 'mageos_blog_test_list_page';

    protected function tearDown(): void
    {
        $this->cache()->remove(self::CACHE_ID);
    }

    public function test_only_a_change_to_a_published_post_clears_the_lists(): void
    {
        $post = Bootstrap::getObjectManager()->create(PostInterfaceFactory::class)->create();
        $post->setTitle('Post')->setUrlKey('post')->setStatus(BlogPostStatus::Draft->value)->setStoreIds([0]);

        self::assertTrue($this->listIsCachedAfterSaving($post), 'saving a draft');

        $post = $this->reload($post);
        $post->setStatus(BlogPostStatus::Published->value);
        self::assertFalse($this->listIsCachedAfterSaving($post), 'publishing');

        $post = $this->reload($post);
        $post->setTitle('Another title');
        self::assertFalse($this->listIsCachedAfterSaving($post), 'editing a published post');

        $post = $this->reload($post);
        $post->setStatus(BlogPostStatus::Archived->value);
        self::assertFalse($this->listIsCachedAfterSaving($post), 'unpublishing');
    }

    private function listIsCachedAfterSaving(PostInterface $post): bool
    {
        $this->cache()->save('page', self::CACHE_ID, [Post::LIST_CACHE_TAG]);
        $this->repository()->save($post);

        return $this->cache()->load(self::CACHE_ID) !== false;
    }

    private function reload(PostInterface $post): PostInterface
    {
        return $this->repository()->getById((int) $post->getPostId());
    }

    private function repository(): PostRepositoryInterface
    {
        return Bootstrap::getObjectManager()->get(PostRepositoryInterface::class);
    }

    private function cache(): PageCache
    {
        return Bootstrap::getObjectManager()->get(PageCache::class);
    }
}
