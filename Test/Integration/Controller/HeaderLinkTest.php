<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Controller;

use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\View\LayoutInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\TestCase\AbstractController;
use MageOS\Blog\Model\Config;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * @magentoAppArea frontend
 */
final class HeaderLinkTest extends AbstractController
{
    /**
     * Themes decide where the account links are printed, so this looks at the layout and not at the page.
     */
    #[TestWith(['1', true])]
    #[TestWith(['0', false])]
    public function test_the_header_links_to_the_blog_only_when_it_is_on(string $enabled, bool $shown): void
    {
        $this->_objectManager->get(MutableScopeConfigInterface::class)
            ->setValue(Config::XML_PATH_ENABLED, $enabled, ScopeInterface::SCOPE_STORE);

        $this->dispatch('customer/account/login');

        $layout = $this->_objectManager->get(LayoutInterface::class);
        self::assertNotFalse($layout->getBlock('top.links'));
        self::assertSame($shown, $layout->getBlock('mageos_blog_top_link') !== false);
    }
}
