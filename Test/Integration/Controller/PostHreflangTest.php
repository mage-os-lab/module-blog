<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Controller;

use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\View\LayoutInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\TestCase\AbstractController;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Block\Post\View;
use MageOS\Blog\Model\BlogPostStatus;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Test\Integration\SecondStoreTrait;

/**
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 * @magentoDataFixture Magento/Store/_files/store.php
 */
class PostHreflangTest extends AbstractController
{
    use SecondStoreTrait;

    protected function setUp(): void
    {
        parent::setUp();
        $config = $this->_objectManager->get(MutableScopeConfigInterface::class);
        $second = $this->_objectManager->get(StoreManagerInterface::class)->getStore($this->secondStoreId());
        foreach (['default' => 'en_US', $second->getCode() => 'it_IT'] as $code => $locale) {
            $config->setValue(Config::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, $code);
            $config->setValue('general/locale/code', $locale, ScopeInterface::SCOPE_STORE, $code);
        }
    }

    public function test_a_translated_post_links_all_languages(): void
    {
        $italian = $this->post('ciao', $this->secondStoreId());
        $english = $this->post('hello', 1, [$italian]);

        $body = $this->open($english);

        self::assertMatchesRegularExpression('#rel="alternate" hreflang="en-US" href="[^"]+/blog/hello"#', $body);
        self::assertMatchesRegularExpression('#rel="alternate" hreflang="it-IT" href="[^"]+/blog/ciao"#', $body);
        self::assertMatchesRegularExpression('#rel="alternate" hreflang="x-default" href="[^"]+/blog/hello"#', $body);
        $block = $this->_objectManager->get(LayoutInterface::class)->getBlock('mageos_blog.post.view');
        self::assertInstanceOf(View::class, $block);
        self::assertContains('mageos_blog_post_' . $italian, $block->getIdentities());
    }

    public function test_a_post_without_translations_has_no_links(): void
    {
        self::assertStringNotContainsString('hreflang', $this->open($this->post('hello', 1)));
    }

    private function open(int $postId): string
    {
        $this->dispatch('/blog/post/view/id/' . $postId);
        self::assertSame(200, $this->getResponse()->getHttpResponseCode());

        return (string) $this->getResponse()->getBody();
    }

    /**
     * @param int[] $translationIds
     */
    private function post(string $urlKey, int $storeId, array $translationIds = []): int
    {
        $post = $this->_objectManager->create(PostInterfaceFactory::class)->create()
            ->setTitle($urlKey)
            ->setUrlKey($urlKey)
            ->setStatus(BlogPostStatus::Published->value)
            ->setStoreIds([$storeId])
            ->setTranslationIds($translationIds);

        return (int) $this->_objectManager->get(PostRepositoryInterface::class)->save($post)->getPostId();
    }
}
