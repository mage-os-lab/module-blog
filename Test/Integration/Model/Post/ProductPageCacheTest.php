<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Model\Post;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\PageCache\Model\Cache\Type as PageCache;
use Magento\TestFramework\Helper\Bootstrap;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\BlogPostStatus;
use MageOS\Blog\Model\Post\ProductPageCache;
use PHPUnit\Framework\TestCase;

/**
 * Saving a post clears the cached pages of the products linked to it, and of no other product.
 *
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 * @magentoCache full_page enabled
 * @magentoDataFixture Magento/Catalog/_files/product_simple.php
 */
final class ProductPageCacheTest extends TestCase
{
    private const OTHER_PRODUCT_ID = 999999;

    protected function tearDown(): void
    {
        $this->cache()->remove($this->pageOf($this->productId()));
        $this->cache()->remove($this->pageOf(self::OTHER_PRODUCT_ID));
    }

    public function test_linking_and_unlinking_a_published_post_clears_the_product_page(): void
    {
        $post = $this->post(BlogPostStatus::Published);
        $this->cachePages();
        $this->repository()->save($post);
        self::assertTrue($this->isCached($this->productId()), 'a post without products');

        $post = $this->repository()->getByUrlKey('post', 1)->setRelatedProductIds([$this->productId()]);
        $this->repository()->save($post);
        self::assertFalse($this->isCached($this->productId()), 'linking');
        self::assertTrue($this->isCached(self::OTHER_PRODUCT_ID), 'a product that is not linked');

        $this->cachePages();
        $this->repository()->save($this->repository()->getByUrlKey('post', 1)->setRelatedProductIds([]));
        self::assertFalse($this->isCached($this->productId()), 'unlinking');
    }

    public function test_a_draft_clears_the_product_page_only_when_it_is_published(): void
    {
        $this->cachePages();
        $this->repository()->save($this->post(BlogPostStatus::Draft)->setRelatedProductIds([$this->productId()]));
        self::assertTrue($this->isCached($this->productId()), 'saving a draft');

        $post = $this->repository()->getByUrlKey('post', 1)->setStatus(BlogPostStatus::Published->value);
        $this->repository()->save($post);
        self::assertFalse($this->isCached($this->productId()), 'publishing');
    }

    private function post(BlogPostStatus $status): PostInterface
    {
        return Bootstrap::getObjectManager()->create(PostInterfaceFactory::class)->create()
            ->setTitle('Post')
            ->setUrlKey('post')
            ->setStatus($status->value)
            ->setStoreIds([0]);
    }

    private function cachePages(): void
    {
        foreach ([$this->productId(), self::OTHER_PRODUCT_ID] as $productId) {
            $this->cache()->save(
                'page',
                $this->pageOf($productId),
                [ProductPageCache::CACHE_TAG . '_' . $productId]
            );
        }
    }

    private function isCached(int $productId): bool
    {
        return $this->cache()->load($this->pageOf($productId)) !== false;
    }

    private function pageOf(int $productId): string
    {
        return 'mageos_blog_test_product_page_' . $productId;
    }

    private function productId(): int
    {
        return (int) Bootstrap::getObjectManager()->get(ProductRepositoryInterface::class)->get('simple')->getId();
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
