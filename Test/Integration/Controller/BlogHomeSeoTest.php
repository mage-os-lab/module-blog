<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Controller;

use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\TestCase\AbstractController;
use MageOS\Blog\Model\Config;

/**
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
class BlogHomeSeoTest extends AbstractController
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->configure(Config::XML_PATH_ENABLED, '1');
    }

    public function test_the_first_page_shows_all_blog_home_settings(): void
    {
        $this->configureBlogHome();

        $body = $this->open('/blog/');

        self::assertStringContainsString('<title>Stories and tips</title>', $body);
        self::assertStringContainsString('<meta name="description" content="All our tips"/>', $body);
        self::assertMatchesRegularExpression('#<h1[^>]*>\s*<span[^>]*>Stories &amp; more</span>#', $body);
        self::assertStringContainsString('<p>Welcome</p>', $body);
    }

    public function test_the_next_pages_leave_out_the_intro(): void
    {
        $this->configureBlogHome();
        $this->getRequest()->setParam('p', 2);

        $body = $this->open('/blog/');

        self::assertStringContainsString('<title>Stories and tips</title>', $body);
        self::assertStringNotContainsString('<p>Welcome</p>', $body);
    }

    public function test_without_settings_the_page_is_called_blog(): void
    {
        $body = $this->open('/blog/');

        self::assertStringContainsString('<title>Blog</title>', $body);
        self::assertMatchesRegularExpression('#<h1[^>]*>\s*<span[^>]*>Blog</span>#', $body);
        self::assertStringNotContainsString('mageos-blog-context', $body);
    }

    private function open(string $path): string
    {
        $this->dispatch($path);
        self::assertSame(200, $this->getResponse()->getHttpResponseCode());

        return (string) $this->getResponse()->getBody();
    }

    private function configureBlogHome(): void
    {
        $this->configure(Config::XML_PATH_INDEX_TITLE, 'Stories & more');
        $this->configure(Config::XML_PATH_INDEX_META_TITLE, 'Stories and tips');
        $this->configure(Config::XML_PATH_INDEX_META_DESCRIPTION, 'All our tips');
        $this->configure(Config::XML_PATH_INDEX_INTRO, '<p>Welcome</p>');
    }

    private function configure(string $path, string $value): void
    {
        $this->_objectManager->get(MutableScopeConfigInterface::class)
            ->setValue($path, $value, ScopeInterface::SCOPE_STORE);
    }
}
