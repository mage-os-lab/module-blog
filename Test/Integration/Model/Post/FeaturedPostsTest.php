<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Model\Post;

use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Helper\Bootstrap;
use MageOS\Blog\Api\CategoryRepositoryInterface;
use MageOS\Blog\Api\Data\CategoryInterfaceFactory;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\Data\TagInterfaceFactory;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Api\TagRepositoryInterface;
use MageOS\Blog\Model\BlogPostStatus;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\Post\PostsByAssignmentProvider;
use MageOS\Blog\ViewModel\Post\Listing;
use PHPUnit\Framework\TestCase;

/**
 * Featured posts come first on the blog home and in a category. Everything else stays newest first.
 *
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 * @magentoDbIsolation enabled
 */
final class FeaturedPostsTest extends TestCase
{
    private int $categoryId;
    private int $tagId;

    protected function setUp(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $category = $objectManager->create(CategoryInterfaceFactory::class)->create();
        $category->setTitle('News')->setUrlKey('news')->setIsActive(true)->setStoreIds([0]);
        $this->categoryId = (int) $objectManager->get(CategoryRepositoryInterface::class)
            ->save($category)->getCategoryId();
        $tag = $objectManager->create(TagInterfaceFactory::class)->create();
        $tag->setTitle('Topic')->setUrlKey('topic')->setStoreIds([0]);
        $this->tagId = (int) $objectManager->get(TagRepositoryInterface::class)->save($tag)->getTagId();

        $this->createPost('featured-old', '2023-01-01 10:00:00', true);
        $this->createPost('plain-new', '2025-01-01 10:00:00', false);
        $this->createPost('featured-new', '2024-01-01 10:00:00', true);
        $this->createPost('plain-old', '2022-01-01 10:00:00', false);
    }

    public function test_the_blog_home_starts_with_featured_posts_across_pages(): void
    {
        Bootstrap::getObjectManager()->get(MutableScopeConfigInterface::class)
            ->setValue(Config::XML_PATH_POSTS_PER_PAGE, '3', ScopeInterface::SCOPE_STORE);

        self::assertSame(['featured-new', 'featured-old', 'plain-new'], $this->homePage(1));
        self::assertSame(['plain-old'], $this->homePage(2));
    }

    public function test_a_category_starts_with_featured_posts_across_pages(): void
    {
        $provider = $this->provider();

        self::assertSame(
            ['featured-new', 'featured-old', 'plain-new'],
            $this->urlKeys($provider->byCategory($this->categoryId, 1, 3))
        );
        self::assertSame(['plain-old'], $this->urlKeys($provider->byCategory($this->categoryId, 1, 3, 2)));
        self::assertSame(4, $provider->countByCategory($this->categoryId, 1));
    }

    public function test_a_tag_stays_newest_first(): void
    {
        self::assertSame(
            ['plain-new', 'featured-new', 'featured-old', 'plain-old'],
            $this->urlKeys($this->provider()->byTag($this->tagId, 1))
        );
    }

    private function createPost(string $urlKey, string $publishDate, bool $featured): void
    {
        $post = Bootstrap::getObjectManager()->create(PostInterfaceFactory::class)->create();
        $post->setTitle($urlKey)
            ->setUrlKey($urlKey)
            ->setStatus(BlogPostStatus::Published->value)
            ->setPublishDate($publishDate)
            ->setIsFeatured($featured)
            ->setStoreIds([0])
            ->setCategoryIds([$this->categoryId])
            ->setTagIds([$this->tagId]);
        Bootstrap::getObjectManager()->get(PostRepositoryInterface::class)->save($post);
    }

    /**
     * @return string[]
     */
    private function homePage(int $page): array
    {
        Bootstrap::getObjectManager()->get(RequestInterface::class)->setParam('p', $page);

        // A new instance each time: the listing remembers its results.
        return $this->urlKeys(Bootstrap::getObjectManager()->create(Listing::class)->getItems());
    }

    private function provider(): PostsByAssignmentProvider
    {
        return Bootstrap::getObjectManager()->get(PostsByAssignmentProvider::class);
    }

    /**
     * @param PostInterface[] $posts
     *
     * @return string[]
     */
    private function urlKeys(array $posts): array
    {
        return array_map(static fn (PostInterface $post): string => $post->getUrlKey(), array_values($posts));
    }
}
