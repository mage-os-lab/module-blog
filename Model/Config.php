<?php

declare(strict_types=1);

namespace MageOS\Blog\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    public const XML_PATH_ENABLED = 'mageos_blog/general/enabled';
    public const XML_PATH_SHOW_AUTHOR = 'mageos_blog/general/show_author';
    public const XML_PATH_SHOW_IN_MENU = 'mageos_blog/general/show_in_menu';

    public const XML_PATH_PERMALINK_ROUTE = 'mageos_blog/permalink/route';
    public const XML_PATH_PERMALINK_SEARCH = 'mageos_blog/permalink/search';
    public const XML_PATH_PERMALINK_ARCHIVE = 'mageos_blog/permalink/archive';
    public const XML_PATH_PERMALINK_CATEGORY = 'mageos_blog/permalink/category';
    public const XML_PATH_PERMALINK_TAG = 'mageos_blog/permalink/tag';
    public const XML_PATH_PERMALINK_AUTHOR = 'mageos_blog/permalink/author';

    public const XML_PATH_INDEX_TITLE = 'mageos_blog/index/title';
    public const XML_PATH_INDEX_INTRO = 'mageos_blog/index/intro';
    public const XML_PATH_INDEX_META_TITLE = 'mageos_blog/index/meta_title';
    public const XML_PATH_INDEX_META_DESCRIPTION = 'mageos_blog/index/meta_description';

    public const XML_PATH_POSTS_PER_PAGE = 'mageos_blog/post/posts_per_page';
    public const XML_PATH_DEFAULT_ROBOTS = 'mageos_blog/post/default_robots';

    public const XML_PATH_SIDEBAR_SEARCH_ENABLED = 'mageos_blog/sidebar/search_enabled';
    public const XML_PATH_SIDEBAR_SEARCH_SORT_ORDER = 'mageos_blog/sidebar/search_sort_order';
    public const XML_PATH_SIDEBAR_RECENT_POSTS_ENABLED = 'mageos_blog/sidebar/recent_posts_enabled';
    public const XML_PATH_SIDEBAR_RECENT_POSTS_SORT_ORDER = 'mageos_blog/sidebar/recent_posts_sort_order';
    public const XML_PATH_SIDEBAR_RECENT_POSTS_COUNT = 'mageos_blog/sidebar/recent_posts_count';
    public const XML_PATH_SIDEBAR_CATEGORY_LIST_ENABLED = 'mageos_blog/sidebar/category_list_enabled';
    public const XML_PATH_SIDEBAR_CATEGORY_LIST_SORT_ORDER = 'mageos_blog/sidebar/category_list_sort_order';
    public const XML_PATH_SIDEBAR_TAG_CLOUD_ENABLED = 'mageos_blog/sidebar/tag_cloud_enabled';
    public const XML_PATH_SIDEBAR_TAG_CLOUD_SORT_ORDER = 'mageos_blog/sidebar/tag_cloud_sort_order';
    public const XML_PATH_SIDEBAR_ARCHIVE_ENABLED = 'mageos_blog/sidebar/archive_enabled';
    public const XML_PATH_SIDEBAR_ARCHIVE_SORT_ORDER = 'mageos_blog/sidebar/archive_sort_order';

    public const XML_PATH_SEO_OG_DEFAULT_TYPE = 'mageos_blog/seo/og_default_type';
    public const XML_PATH_SEO_JSON_LD_ENABLED = 'mageos_blog/seo/json_ld_enabled';
    public const XML_PATH_SEO_TWITTER_SITE = 'mageos_blog/seo/twitter_site';
    public const XML_PATH_SEO_BREADCRUMBS_ENABLED = 'mageos_blog/seo/breadcrumbs_enabled';

    public const XML_PATH_SITEMAP_POST_ENABLED = 'mageos_blog/sitemap/post/enabled';
    public const XML_PATH_SITEMAP_POST_FREQUENCY = 'mageos_blog/sitemap/post/frequency';
    public const XML_PATH_SITEMAP_POST_PRIORITY = 'mageos_blog/sitemap/post/priority';
    public const XML_PATH_SITEMAP_CATEGORY_ENABLED = 'mageos_blog/sitemap/category/enabled';
    public const XML_PATH_SITEMAP_CATEGORY_FREQUENCY = 'mageos_blog/sitemap/category/frequency';
    public const XML_PATH_SITEMAP_CATEGORY_PRIORITY = 'mageos_blog/sitemap/category/priority';
    public const XML_PATH_SITEMAP_TAG_ENABLED = 'mageos_blog/sitemap/tag/enabled';
    public const XML_PATH_SITEMAP_TAG_FREQUENCY = 'mageos_blog/sitemap/tag/frequency';
    public const XML_PATH_SITEMAP_TAG_PRIORITY = 'mageos_blog/sitemap/tag/priority';

    public const XML_PATH_SOCIAL_NETWORKS = 'mageos_blog/social/networks';

    public const XML_PATH_RSS_ENABLED = 'mageos_blog/rss/enabled';
    public const XML_PATH_RSS_LIMIT = 'mageos_blog/rss/limit';

    public const XML_PATH_RELATED_POSTS_ENABLED = 'mageos_blog/related_posts/enabled';
    public const XML_PATH_RELATED_POSTS_LIMIT = 'mageos_blog/related_posts/limit';
    public const XML_PATH_RELATED_POSTS_TITLE = 'mageos_blog/related_posts/title';

    private const SITEMAP_FREQUENCIES = ['always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never'];

    private const XML_PATH_LOCALE = 'general/locale/code';

    public function __construct(private readonly ScopeConfigInterface $scopeConfig)
    {
    }

    public function isEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function getLocale(?int $storeId = null): string
    {
        return $this->getText(self::XML_PATH_LOCALE, $storeId);
    }

    /**
     * Whether author names and links render on the storefront.
     *
     * Off hides the byline everywhere and makes the author archive 404. The
     * author entity itself is untouched, so switching it back on restores
     * everything.
     */
    public function isShowAuthor(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_SHOW_AUTHOR, ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function isShowInMenu(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_SHOW_IN_MENU, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Raw config value of one permalink segment. Url\Permalink validates it and applies the default.
     */
    public function getPermalinkSegment(string $path, ?int $storeId = null): string
    {
        return trim((string) $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId));
    }

    /**
     * The name of the blog: heading of the blog home, breadcrumb and RSS title.
     */
    public function getIndexTitle(?int $storeId = null): string
    {
        return $this->getText(self::XML_PATH_INDEX_TITLE, $storeId) ?: (string) __('Blog');
    }

    /**
     * Admin-authored HTML.
     */
    public function getIndexIntro(?int $storeId = null): string
    {
        return $this->getText(self::XML_PATH_INDEX_INTRO, $storeId);
    }

    public function getIndexMetaTitle(?int $storeId = null): string
    {
        return $this->getText(self::XML_PATH_INDEX_META_TITLE, $storeId) ?: $this->getIndexTitle($storeId);
    }

    public function getIndexMetaDescription(?int $storeId = null): string
    {
        return $this->getText(self::XML_PATH_INDEX_META_DESCRIPTION, $storeId);
    }

    public function getPostsPerPage(?int $storeId = null): int
    {
        return (int) $this->scopeConfig->getValue(self::XML_PATH_POSTS_PER_PAGE, ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function getDefaultRobots(?int $storeId = null): string
    {
        return (string) $this->scopeConfig->getValue(
            self::XML_PATH_DEFAULT_ROBOTS,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function isSidebarWidgetEnabled(string $widget, ?int $storeId = null): bool
    {
        $path = 'mageos_blog/sidebar/' . $widget . '_enabled';

        return $this->scopeConfig->isSetFlag($path, ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function getSidebarWidgetSortOrder(string $widget, ?int $storeId = null): int
    {
        $path = 'mageos_blog/sidebar/' . $widget . '_sort_order';

        return (int) $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function getRecentPostsCount(?int $storeId = null): int
    {
        return (int) $this->scopeConfig->getValue(
            self::XML_PATH_SIDEBAR_RECENT_POSTS_COUNT,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getOgDefaultType(?int $storeId = null): string
    {
        return (string) $this->scopeConfig->getValue(
            self::XML_PATH_SEO_OG_DEFAULT_TYPE,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function isJsonLdEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_SEO_JSON_LD_ENABLED, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Whether blog pages register breadcrumbs with the theme's breadcrumbs block.
     *
     * Defaults to 1; a merchant running a chrome-free blog switches it off.
     */
    public function isBreadcrumbsEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_SEO_BREADCRUMBS_ENABLED,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getTwitterSite(?int $storeId = null): string
    {
        return (string) $this->scopeConfig->getValue(
            self::XML_PATH_SEO_TWITTER_SITE,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function isSitemapEntityEnabled(string $entity, ?int $storeId = null): bool
    {
        $path = 'mageos_blog/sitemap/' . $entity . '/enabled';

        return $this->scopeConfig->isSetFlag($path, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @return string empty when it is not set, or not a frequency of the sitemap protocol
     */
    public function getSitemapEntityFrequency(string $entity, ?int $storeId = null): string
    {
        $frequency = $this->getText('mageos_blog/sitemap/' . $entity . '/frequency', $storeId);

        return \in_array($frequency, self::SITEMAP_FREQUENCIES, true) ? $frequency : '';
    }

    /**
     * @return string empty when it is not set, or not between 0 and 1; "0.0" for the priority 0,
     *                so a fallback with "?:" keeps it
     */
    public function getSitemapEntityPriority(string $entity, ?int $storeId = null): string
    {
        $priority = $this->getText('mageos_blog/sitemap/' . $entity . '/priority', $storeId);
        if (!is_numeric($priority) || (float) $priority < 0 || (float) $priority > 1) {
            return '';
        }

        return (float) $priority === 0.0 ? '0.0' : $priority;
    }

    /**
     * @return string[]
     */
    public function getSocialNetworks(?int $storeId = null): array
    {
        $raw = (string) $this->scopeConfig->getValue(
            self::XML_PATH_SOCIAL_NETWORKS,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
        if ($raw === '') {
            return [];
        }

        return array_values(array_unique(array_filter(array_map('trim', explode(',', $raw)))));
    }

    public function isRssEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_RSS_ENABLED, ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function getRssLimit(?int $storeId = null): int
    {
        return (int) $this->scopeConfig->getValue(self::XML_PATH_RSS_LIMIT, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Whether the related-posts section renders on product detail pages.
     *
     * Defaults to 0. The block this gates was shipped in 1.1.0 as an
     * unimplemented placeholder that rendered on every product page (issue #20),
     * so it stays opt-in: upgrading merchants get the placeholder removed and
     * nothing new appearing until they choose it.
     */
    public function isRelatedPostsEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_RELATED_POSTS_ENABLED,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getRelatedPostsLimit(?int $storeId = null): int
    {
        return (int) $this->scopeConfig->getValue(
            self::XML_PATH_RELATED_POSTS_LIMIT,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getRelatedPostsTitle(?int $storeId = null): string
    {
        return (string) $this->scopeConfig->getValue(
            self::XML_PATH_RELATED_POSTS_TITLE,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    private function getText(string $path, ?int $storeId): string
    {
        return trim((string) $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId));
    }
}
