<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Controller;

use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\View\LayoutInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\TestCase\AbstractController;
use MageOS\Blog\Api\CategoryRepositoryInterface;
use MageOS\Blog\Api\Data\CategoryInterface;
use MageOS\Blog\Api\Data\CategoryInterfaceFactory;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\Data\TagInterfaceFactory;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Api\TagRepositoryInterface;
use MageOS\Blog\Model\BlogPostStatus;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\Post\PostsByAssignmentProvider;
use MageOS\Blog\Test\Integration\SecondStoreTrait;
use MageOS\Blog\ViewModel\Sidebar\CategoryList;
use MageOS\Blog\ViewModel\Sidebar\TagCloud;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The sidebar of the blog pages and the archive page it links to.
 *
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 * @magentoDataFixture Magento/Store/_files/store.php
 */
class SidebarTest extends AbstractController
{
    use SecondStoreTrait;

    private const WIDGETS = ['search', 'recent_posts', 'category_list', 'tag_cloud', 'archive'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->configure(Config::XML_PATH_ENABLED, '1');
    }

    public function test_every_widget_is_shown_in_the_default_order(): void
    {
        $category = $this->saveCategory('News');
        $tag = $this->saveTag('coffee');
        $this->savePost('Hello', '2026-12-05 10:00:00', [0], [$category], [$tag]);

        $sidebar = $this->sidebar('/blog/');

        self::assertStringContainsString('/blog/search', $sidebar);
        $last = 0;
        foreach (['Search the blog', 'Recent posts', 'Categories', 'Tags', 'Archive'] as $title) {
            $position = strpos($sidebar, $title);
            self::assertNotFalse($position, $title);
            self::assertGreaterThan($last, $position, $title);
            $last = $position;
        }
        self::assertStringContainsString('/blog/category/news', $sidebar);
        self::assertStringContainsString('/blog/tag/coffee', $sidebar);
        self::assertStringContainsString('/blog/archive?month=2026-12', $sidebar);
        self::assertStringContainsString('December 2026', $sidebar);
    }

    public function test_the_position_and_the_number_of_posts_follow_the_settings(): void
    {
        $this->savePost('First', '2026-12-01 10:00:00');
        $this->savePost('Second', '2026-12-02 10:00:00');
        $this->configure('mageos_blog/sidebar/archive_sort_order', '1');
        $this->configure('mageos_blog/sidebar/recent_posts_count', '1');

        $sidebar = $this->sidebar('/blog/');

        self::assertLessThan(strpos($sidebar, 'Search the blog'), strpos($sidebar, 'December 2026'));
        self::assertStringContainsString('Second', $sidebar);
        self::assertStringNotContainsString('First', $sidebar);
    }

    public function test_without_widgets_there_is_no_sidebar(): void
    {
        $this->savePost('Hello', '2026-12-05 10:00:00');
        foreach (self::WIDGETS as $widget) {
            $this->configure('mageos_blog/sidebar/' . $widget . '_enabled', '0');
        }

        $this->dispatch('/blog/');

        self::assertSame(200, $this->getResponse()->getHttpResponseCode());
        self::assertStringNotContainsString('mageos-blog-sidebar', (string) $this->getResponse()->getBody());
    }

    public function test_hidden_content_stays_out(): void
    {
        $second = $this->secondStoreId();
        $categories = [
            $this->saveCategory('Elsewhere', [$second]),
            $this->saveCategory('Inactive', [0], false),
            $this->saveCategory('Unlisted', [0], true, false),
        ];
        $tags = [$this->saveTag('elsewhere', [$second]), $this->saveTag('inactive', [0], false)];
        $this->saveTag('unused');
        $this->savePost('Visible', '2026-12-05 10:00:00', [0], $categories, $tags);
        $this->savePost('Secret draft', '2026-11-05 10:00:00', [0], [], [], BlogPostStatus::Draft);
        $this->savePost('Other store', '2026-10-05 10:00:00', [$second]);

        $sidebar = $this->sidebar('/blog/');

        self::assertStringContainsString('Visible', $sidebar);
        foreach (['Categories', 'Tags', 'Secret draft', 'Other store', 'November 2026', 'October 2026'] as $text) {
            self::assertStringNotContainsString($text, $sidebar);
        }
    }

    public function test_the_counts_match_the_pages_they_link_to(): void
    {
        $news = $this->saveCategory('News');
        $events = $this->saveCategory('Events', [0], true, true, $news);
        $tag = $this->saveTag('coffee');
        $second = $this->secondStoreId();
        $this->savePost('One', '2026-12-05 10:00:00', [0], [$news], [$tag]);
        // On both store views by name: still one post.
        $this->savePost('Two', '2026-12-06 10:00:00', [1, $second], [$news, $events], [$tag]);
        $this->savePost('Three', '2026-12-07 10:00:00', [$second], [$news], [$tag]);
        $this->savePost('Draft', '2026-12-08 10:00:00', [0], [$news], [$tag], BlogPostStatus::Draft);

        $tree = $this->_objectManager->get(CategoryList::class)->getTree();
        $cloud = $this->_objectManager->get(TagCloud::class)->getTags();
        $pages = $this->_objectManager->get(PostsByAssignmentProvider::class);

        self::assertSame(['News'], array_column($tree, 'title'));
        self::assertSame(2, $tree[0]['count']);
        self::assertSame($pages->countByCategory($news, 1), $tree[0]['count']);
        self::assertSame($pages->countByCategory($events, 1), $tree[0]['children'][0]['count']);
        self::assertSame($pages->countByTag($tag, 1), $cloud[0]['count']);
    }

    /**
     * @magentoConfigFixture default_store general/locale/timezone Europe/Rome
     */
    public function test_a_month_shows_the_posts_of_that_month_in_the_store(): void
    {
        $this->savePost('New year', '2026-12-31 23:30:00');
        $this->savePost('Old year', '2026-12-31 22:30:00');
        $this->savePost('Undated', null);

        $sidebar = $this->sidebar('/blog/archive?month=2026-12');
        $body = (string) $this->getResponse()->getBody();
        $page = str_replace($sidebar, '', $body);

        self::assertStringContainsString('<title>Blog archive — December 2026</title>', $body);
        self::assertStringContainsString('NOINDEX,FOLLOW', $body);
        self::assertStringContainsString('Old year', $page);
        self::assertStringNotContainsString('New year', $page);
        self::assertStringNotContainsString('Undated', $page);
        self::assertStringContainsString('January 2027', $sidebar);
    }

    public function test_the_archive_page_lists_all_months(): void
    {
        $this->savePost('New', '2026-12-05 10:00:00');
        $this->savePost('Old', '2024-02-05 10:00:00');

        $body = $this->open('/blog/archive');

        self::assertMatchesRegularExpression('#<h2[^>]*>2026</h2>.*<h2[^>]*>2024</h2>#s', $body);
        self::assertStringContainsString('/blog/archive?month=2024-02', $body);
        self::assertMatchesRegularExpression('#<link\s+rel="canonical"\s+href="[^"]*/blog/archive/?"#', $body);
        self::assertStringNotContainsString('NOINDEX', $body);
    }

    public function test_a_month_without_posts_says_so(): void
    {
        self::assertStringContainsString('No posts published in this period.', $this->open('/blog/archive?month=1999-01'));
    }

    #[DataProvider('wrongMonths')]
    public function test_a_wrong_month_is_not_found(string $query): void
    {
        $this->dispatch('/blog/archive?' . $query);

        $this->assert404NotFound();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function wrongMonths(): array
    {
        return ['no month' => ['month=2026-13'], 'text' => ['month=x'], 'a list' => ['month[]=2026-12']];
    }

    public function test_a_page_is_cleared_by_posts_categories_and_tags_it_does_not_list_yet(): void
    {
        $this->open('/blog/');
        $tags = [];
        $layout = $this->_objectManager->get(LayoutInterface::class);
        foreach (['recent_posts', 'category_list', 'tag_cloud', 'archive'] as $widget) {
            $tags[$widget] = $layout->getBlock('mageos_blog.sidebar.' . $widget)->getIdentities();
        }

        self::assertContains('mageos_blog_post_list', $tags['recent_posts']);
        self::assertContains('mageos_blog_post_list', $tags['archive']);
        $category = $this->_objectManager->get(CategoryInterfaceFactory::class)->create();
        $tag = $this->_objectManager->get(TagInterfaceFactory::class)->create();
        self::assertNotSame([], array_intersect($tags['category_list'], $category->getIdentities()));
        self::assertNotSame([], array_intersect($tags['tag_cloud'], $tag->getIdentities()));
    }

    private function sidebar(string $path): string
    {
        self::assertSame(1, preg_match('#<aside class="mageos-blog mageos-blog-sidebar.*?</aside>#s', $this->open($path), $match));

        return $match[0];
    }

    private function open(string $path): string
    {
        $this->dispatch($path);
        self::assertSame(200, $this->getResponse()->getHttpResponseCode());

        return (string) $this->getResponse()->getBody();
    }

    private function configure(string $path, string $value): void
    {
        $this->_objectManager->get(MutableScopeConfigInterface::class)
            ->setValue($path, $value, ScopeInterface::SCOPE_STORE);
    }

    /**
     * @param int[] $storeIds
     * @param int[] $categoryIds
     * @param int[] $tagIds
     */
    private function savePost(
        string $title,
        ?string $publishDate,
        array $storeIds = [0],
        array $categoryIds = [],
        array $tagIds = [],
        BlogPostStatus $status = BlogPostStatus::Published,
    ): PostInterface {
        $post = $this->_objectManager->get(PostInterfaceFactory::class)->create();
        $post->setTitle($title)
            ->setUrlKey(strtolower(str_replace(' ', '-', $title)))
            ->setStatus($status->value)
            ->setPublishDate($publishDate)
            ->setStoreIds($storeIds)
            ->setCategoryIds($categoryIds)
            ->setTagIds($tagIds);

        return $this->_objectManager->get(PostRepositoryInterface::class)->save($post);
    }

    /**
     * @param int[] $storeIds
     */
    private function saveCategory(
        string $title,
        array $storeIds = [0],
        bool $active = true,
        bool $inSidebar = true,
        ?int $parentId = null,
    ): int {
        $category = $this->_objectManager->get(CategoryInterfaceFactory::class)->create();
        self::assertInstanceOf(CategoryInterface::class, $category);
        $category->setTitle($title)
            ->setUrlKey(strtolower($title))
            ->setIsActive($active)
            ->setIncludeInSidebar($inSidebar)
            ->setParentId($parentId)
            ->setStoreIds($storeIds);

        return (int) $this->_objectManager->get(CategoryRepositoryInterface::class)->save($category)->getCategoryId();
    }

    /**
     * @param int[] $storeIds
     */
    private function saveTag(string $title, array $storeIds = [0], bool $active = true): int
    {
        $tag = $this->_objectManager->get(TagInterfaceFactory::class)->create();
        $tag->setTitle($title)->setUrlKey($title)->setIsActive($active)->setStoreIds($storeIds);

        return (int) $this->_objectManager->get(TagRepositoryInterface::class)->save($tag)->getTagId();
    }
}
