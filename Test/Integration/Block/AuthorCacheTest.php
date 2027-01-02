<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Block;

use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\PageCache\Model\Cache\Type as PageCache;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\AbstractController;
use MageOS\Blog\Api\AuthorRepositoryInterface;
use MageOS\Blog\Api\Data\AuthorInterfaceFactory;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\Data\TagInterfaceFactory;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Api\TagRepositoryInterface;
use MageOS\Blog\Model\BlogPostStatus;
use MageOS\Blog\Model\Config;

/**
 * A page shows the names of authors and tags, so a new name has to clear it.
 *
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoCache full_page enabled
 */
final class AuthorCacheTest extends AbstractController
{
    private const CACHE_ID = 'mageos_blog_test_author_page';

    protected function tearDown(): void
    {
        $this->_objectManager->get(PageCache::class)->remove(self::CACHE_ID);
        parent::tearDown();
    }

    public function test_renaming_an_author_or_tag_clears_the_post_page(): void
    {
        [$postId, $authorId, $tagId] = $this->savePost();
        $tags = $this->tagsOf('blog/post/view/id/' . $postId);

        $this->assertPageIsCleared($tags, fn () => $this->rename(AuthorRepositoryInterface::class, $authorId, 'setName'));
        $this->assertPageIsCleared(
            // The tag cloud carries a tag of its own; the post must not depend on it.
            array_diff($tags, ['mageos_blog_tag_list']),
            fn () => $this->rename(TagRepositoryInterface::class, $tagId, 'setTitle')
        );
    }

    public function test_renaming_an_author_clears_the_lists_with_their_posts(): void
    {
        [, $authorId] = $this->savePost();

        $this->assertPageIsCleared(
            $this->tagsOf('blog/index/index'),
            fn () => $this->rename(AuthorRepositoryInterface::class, $authorId, 'setName')
        );
    }

    /**
     * @param string[] $tags
     */
    private function assertPageIsCleared(array $tags, callable $change): void
    {
        $cache = $this->_objectManager->get(PageCache::class);
        $cache->save('page', self::CACHE_ID, $tags);
        $change();

        self::assertFalse($cache->load(self::CACHE_ID));
    }

    /**
     * @return string[]
     */
    private function tagsOf(string $path): array
    {
        $this->_objectManager->get(MutableScopeConfigInterface::class)
            ->setValue(Config::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE);
        $this->dispatch($path);
        self::assertSame(200, $this->getResponse()->getHttpResponseCode());

        return explode(',', (string) $this->getResponse()->getHeader('X-Magento-Tags')->getFieldValue());
    }

    private function rename(string $repository, int $id, string $setter): void
    {
        $repository = Bootstrap::getObjectManager()->get($repository);
        $repository->save($repository->getById($id)->$setter('Another name'));
    }

    /**
     * @return array{int, int, int} post, author and tag id
     */
    private function savePost(): array
    {
        $authorId = (int) $this->_objectManager->get(AuthorRepositoryInterface::class)->save(
            $this->_objectManager->get(AuthorInterfaceFactory::class)->create()->setName('Writer')->setSlug('writer')
        )->getAuthorId();
        $tagId = (int) $this->_objectManager->get(TagRepositoryInterface::class)->save(
            $this->_objectManager->get(TagInterfaceFactory::class)->create()->setTitle('Coffee')->setUrlKey('coffee')
        )->getTagId();
        $post = $this->_objectManager->get(PostInterfaceFactory::class)->create()
            ->setTitle('Post')
            ->setUrlKey('author-cache')
            ->setStatus(BlogPostStatus::Published->value)
            ->setStoreIds([0])
            ->setAuthorId($authorId)
            ->setTagIds([$tagId]);

        return [
            (int) $this->_objectManager->get(PostRepositoryInterface::class)->save($post)->getPostId(),
            $authorId,
            $tagId,
        ];
    }
}
