<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use MageOS\Blog\Model\Config;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ConfigTest extends TestCase
{
    #[Test]
    public function is_enabled_reads_flag_via_scope_config(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->expects(self::once())
            ->method('isSetFlag')
            ->with('mageos_blog/general/enabled', ScopeInterface::SCOPE_STORE, 5)
            ->willReturn(true);

        $config = new Config($scopeConfig);

        self::assertTrue($config->isEnabled(5));
    }

    #[Test]
    public function is_show_author_reads_flag_via_scope_config(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->expects(self::once())
            ->method('isSetFlag')
            ->with('mageos_blog/general/show_author', ScopeInterface::SCOPE_STORE, 5)
            ->willReturn(false);

        $config = new Config($scopeConfig);

        self::assertFalse($config->isShowAuthor(5));
    }

    #[Test]
    public function is_show_in_menu_reads_flag_via_scope_config(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->expects(self::once())
            ->method('isSetFlag')
            ->with('mageos_blog/general/show_in_menu', ScopeInterface::SCOPE_STORE, 5)
            ->willReturn(true);

        self::assertTrue((new Config($scopeConfig))->isShowInMenu(5));
    }

    #[Test]
    public function get_posts_per_page_coerces_string_to_int(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->expects(self::once())
            ->method('getValue')
            ->with('mageos_blog/post/posts_per_page', ScopeInterface::SCOPE_STORE, null)
            ->willReturn('10');

        $config = new Config($scopeConfig);

        self::assertSame(10, $config->getPostsPerPage());
    }

    #[Test]
    public function get_default_robots_returns_empty_string_when_null(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturn(null);

        $config = new Config($scopeConfig);

        self::assertSame('', $config->getDefaultRobots());
    }

    #[Test]
    public function sidebar_widget_enabled_constructs_dynamic_path(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->expects(self::once())
            ->method('isSetFlag')
            ->with('mageos_blog/sidebar/recent_posts_enabled', ScopeInterface::SCOPE_STORE, null)
            ->willReturn(true);

        $config = new Config($scopeConfig);

        self::assertTrue($config->isSidebarWidgetEnabled('recent_posts'));
    }

    #[Test]
    public function sidebar_widget_sort_order_constructs_dynamic_path(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->expects(self::once())
            ->method('getValue')
            ->with('mageos_blog/sidebar/tag_cloud_sort_order', ScopeInterface::SCOPE_STORE, null)
            ->willReturn('40');

        $config = new Config($scopeConfig);

        self::assertSame(40, $config->getSidebarWidgetSortOrder('tag_cloud'));
    }

    #[Test]
    public function sitemap_entity_enabled_constructs_dynamic_path(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->expects(self::once())
            ->method('isSetFlag')
            ->with('mageos_blog/sitemap/category/enabled', ScopeInterface::SCOPE_STORE, null)
            ->willReturn(false);

        $config = new Config($scopeConfig);

        self::assertFalse($config->isSitemapEntityEnabled('category'));
    }

    #[Test]
    public function social_networks_splits_comma_list(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturn('facebook,x,linkedin');

        $config = new Config($scopeConfig);

        self::assertSame(['facebook', 'x', 'linkedin'], $config->getSocialNetworks());
    }

    #[Test]
    public function social_networks_returns_empty_array_when_blank(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturn('');

        $config = new Config($scopeConfig);

        self::assertSame([], $config->getSocialNetworks());
    }

    #[Test]
    public function social_networks_returns_empty_array_when_null(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturn(null);

        $config = new Config($scopeConfig);

        self::assertSame([], $config->getSocialNetworks());
    }

    #[Test]
    public function social_networks_trims_and_filters_empty_entries(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturn(' facebook , , linkedin ');

        $config = new Config($scopeConfig);

        self::assertSame(['facebook', 'linkedin'], $config->getSocialNetworks());
    }

    #[Test]
    public function a_social_network_saved_twice_counts_once(): void
    {
        $scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturn('x, facebook,x');

        self::assertSame(['x', 'facebook'], (new Config($scopeConfig))->getSocialNetworks());
    }

    #[Test]
    #[DataProvider('sitemapValues')]
    public function a_wrong_sitemap_value_is_not_set(string $field, ?string $stored, string $expected): void
    {
        $scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnCallback(
            static fn (string $path): ?string => $path === 'mageos_blog/sitemap/tag/' . $field ? $stored : null
        );
        $config = new Config($scopeConfig);

        self::assertSame($expected, $field === 'priority'
            ? $config->getSitemapEntityPriority('tag')
            : $config->getSitemapEntityFrequency('tag'));
    }

    /**
     * @return array<string, array{string, ?string, string}>
     */
    public static function sitemapValues(): array
    {
        return [
            'priority' => ['priority', '0.3', '0.3'],
            'highest priority' => ['priority', '1', '1'],
            'priority zero survives a fallback with ?:' => ['priority', '0', '0.0'],
            'priority too high' => ['priority', '1.1', ''],
            'priority below zero' => ['priority', '-0.1', ''],
            'priority is no number' => ['priority', 'high', ''],
            'priority not set' => ['priority', null, ''],
            'frequency' => ['frequency', 'monthly', 'monthly'],
            'unknown frequency' => ['frequency', 'sometimes', ''],
            'frequency not set' => ['frequency', null, ''],
        ];
    }

    #[Test]
    public function rss_limit_coerces_to_int(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->expects(self::once())
            ->method('getValue')
            ->with('mageos_blog/rss/limit', ScopeInterface::SCOPE_STORE, null)
            ->willReturn('20');

        $config = new Config($scopeConfig);

        self::assertSame(20, $config->getRssLimit());
    }

    #[Test]
    public function related_posts_enabled_reads_flag_via_scope_config(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->expects(self::once())
            ->method('isSetFlag')
            ->with('mageos_blog/related_posts/enabled', ScopeInterface::SCOPE_STORE, 3)
            ->willReturn(true);

        $config = new Config($scopeConfig);

        self::assertTrue($config->isRelatedPostsEnabled(3));
    }

    #[Test]
    public function related_posts_disabled_when_flag_is_off(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('isSetFlag')->willReturn(false);

        $config = new Config($scopeConfig);

        self::assertFalse($config->isRelatedPostsEnabled());
    }

    #[Test]
    public function related_posts_limit_coerces_to_int(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->expects(self::once())
            ->method('getValue')
            ->with('mageos_blog/related_posts/limit', ScopeInterface::SCOPE_STORE, null)
            ->willReturn('3');

        $config = new Config($scopeConfig);

        self::assertSame(3, $config->getRelatedPostsLimit());
    }

    #[Test]
    public function related_posts_limit_returns_zero_when_unset(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturn(null);

        $config = new Config($scopeConfig);

        // The ViewModel treats <= 0 as "render nothing" rather than falling back
        // to a default, so an unset value must not silently become a positive.
        self::assertSame(0, $config->getRelatedPostsLimit());
    }

    #[Test]
    public function related_posts_title_returns_empty_string_when_null(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturn(null);

        $config = new Config($scopeConfig);

        self::assertSame('', $config->getRelatedPostsTitle());
    }

    #[Test]
    public function is_breadcrumbs_enabled_reads_flag_via_scope_config(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->expects(self::once())
            ->method('isSetFlag')
            ->with('mageos_blog/seo/breadcrumbs_enabled', ScopeInterface::SCOPE_STORE, 3)
            ->willReturn(true);

        self::assertTrue((new Config($scopeConfig))->isBreadcrumbsEnabled(3));
    }

    /**
     * @param array<string, string> $values
     * @param string[] $expected title, meta title, intro, meta description
     */
    #[Test]
    #[DataProvider('blogHomeSettings')]
    public function empty_blog_home_settings_fall_back(array $values, array $expected): void
    {
        $scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnCallback(
            static fn (string $path): ?string => $values[$path] ?? null
        );
        $config = new Config($scopeConfig);

        self::assertSame($expected, [
            $config->getIndexTitle(),
            $config->getIndexMetaTitle(),
            $config->getIndexIntro(),
            $config->getIndexMetaDescription(),
        ]);
    }

    /**
     * @return array<string, array{array<string, string>, string[]}>
     */
    public static function blogHomeSettings(): array
    {
        return [
            'nothing set' => [[], ['Blog', 'Blog', '', '']],
            'only spaces' => [[Config::XML_PATH_INDEX_TITLE => '  '], ['Blog', 'Blog', '', '']],
            'title only' => [[Config::XML_PATH_INDEX_TITLE => 'Stories'], ['Stories', 'Stories', '', '']],
            'all set' => [
                [
                    Config::XML_PATH_INDEX_TITLE => 'Stories',
                    Config::XML_PATH_INDEX_META_TITLE => 'Stories and tips',
                    Config::XML_PATH_INDEX_INTRO => '<p>Welcome</p>',
                    Config::XML_PATH_INDEX_META_DESCRIPTION => 'All our tips',
                ],
                ['Stories', 'Stories and tips', '<p>Welcome</p>', 'All our tips'],
            ],
        ];
    }
}
