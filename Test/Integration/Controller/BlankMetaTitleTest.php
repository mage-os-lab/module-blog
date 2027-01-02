<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Controller;

use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\TestCase\AbstractController;
use MageOS\Blog\Api\CategoryRepositoryInterface;
use MageOS\Blog\Api\Data\CategoryInterfaceFactory;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\Data\TagInterfaceFactory;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Api\TagRepositoryInterface;
use MageOS\Blog\Model\BlogPostStatus;
use MageOS\Blog\Model\Config;

/**
 * A meta title of only spaces must not leave the page without a title.
 *
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
class BlankMetaTitleTest extends AbstractController
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->_objectManager->get(MutableScopeConfigInterface::class)
            ->setValue(Config::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE);
    }

    public function test_a_post_uses_its_title(): void
    {
        $post = $this->_objectManager->get(PostInterfaceFactory::class)->create();
        $post->setTitle('A title')
            ->setUrlKey('blank-meta-title')
            ->setMetaTitle('  ')
            ->setStatus(BlogPostStatus::Published->value)
            ->setPublishDate('2026-01-01 00:00:00')
            ->setStoreIds([0]);
        $saved = $this->_objectManager->get(PostRepositoryInterface::class)->save($post);

        $this->assertTitle('/blog/post/view/id/' . $saved->getPostId());
    }

    public function test_a_category_uses_its_title(): void
    {
        $category = $this->_objectManager->get(CategoryInterfaceFactory::class)->create();
        $category->setTitle('A title')
            ->setUrlKey('blank-meta-title')
            ->setMetaTitle('  ')
            ->setIsActive(true)
            ->setStoreIds([0]);
        $saved = $this->_objectManager->get(CategoryRepositoryInterface::class)->save($category);

        $this->assertTitle('/blog/category/view/id/' . $saved->getCategoryId());
    }

    public function test_a_tag_uses_its_title(): void
    {
        $tag = $this->_objectManager->get(TagInterfaceFactory::class)->create();
        $tag->setTitle('A title')
            ->setUrlKey('blank-meta-title')
            ->setMetaTitle('  ')
            ->setIsActive(true)
            ->setStoreIds([0]);
        $saved = $this->_objectManager->get(TagRepositoryInterface::class)->save($tag);

        $this->assertTitle('/blog/tag/view/id/' . $saved->getTagId());
    }

    private function assertTitle(string $path): void
    {
        $this->dispatch($path);

        self::assertSame(200, $this->getResponse()->getHttpResponseCode());
        self::assertStringContainsString('<title>A title</title>', (string) $this->getResponse()->getBody());
    }
}
