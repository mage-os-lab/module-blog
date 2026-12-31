<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Controller;

use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\TestCase\AbstractController;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\BlogPostStatus;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\Post\PreviewLink;

/**
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
class PostPreviewTest extends AbstractController
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->_objectManager->get(MutableScopeConfigInterface::class)
            ->setValue(Config::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE);
    }

    public function test_a_preview_link_shows_a_draft_outside_the_cache_and_search_engines(): void
    {
        $this->dispatch($this->previewPath($this->saveDraft()));

        self::assertSame(200, $this->getResponse()->getHttpResponseCode());
        $body = (string) $this->getResponse()->getBody();
        self::assertStringContainsString('Text of the draft', $body);
        self::assertStringContainsString('NOINDEX,NOFOLLOW', $body);
        self::assertStringNotContainsString('data-mageos-blog-view-url', $body);
        self::assertStringNotContainsString('rel="canonical"', $body);

        $cacheControl = $this->getResponse()->getHeader('Cache-Control');
        self::assertNotFalse($cacheControl);
        self::assertStringContainsString('no-store', $cacheControl->getFieldValue());
    }

    public function test_a_changed_token_does_not_show_the_draft(): void
    {
        $this->dispatch(str_replace('/token/', '/token/0', $this->previewPath($this->saveDraft())));

        $this->assert404NotFound();
    }

    public function test_a_draft_keeps_its_public_address_closed(): void
    {
        $this->dispatch('/blog/post/view/id/' . $this->saveDraft());

        $this->assert404NotFound();
    }

    private function saveDraft(): int
    {
        $post = $this->_objectManager->get(PostInterfaceFactory::class)->create();
        $post->setTitle('Draft')
            ->setUrlKey('draft-to-preview')
            ->setContent('<p>Text of the draft</p>')
            ->setStatus(BlogPostStatus::Draft->value)
            ->setStoreIds([0]);

        return (int) $this->_objectManager->get(PostRepositoryInterface::class)->save($post)->getPostId();
    }

    private function previewPath(int $postId): string
    {
        $store = $this->_objectManager->get(StoreManagerInterface::class)->getStore();
        $url = $this->_objectManager->get(PreviewLink::class)->create($postId, $store);

        return substr($url, (int) strpos($url, '/blog/post/preview'));
    }
}
