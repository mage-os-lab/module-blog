<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Block\Widget;

use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\LayoutInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Helper\Bootstrap;
use MageOS\Blog\Api\CategoryRepositoryInterface;
use MageOS\Blog\Api\Data\CategoryInterfaceFactory;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\Data\TagInterfaceFactory;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Api\TagRepositoryInterface;
use MageOS\Blog\Block\Widget\CategoryLink;
use MageOS\Blog\Block\Widget\FeaturedPost;
use MageOS\Blog\Block\Widget\PostLink;
use MageOS\Blog\Block\Widget\PostList;
use MageOS\Blog\Block\Widget\RecentPosts;
use MageOS\Blog\Block\Widget\TagLink;
use MageOS\Blog\Model\BlogPostStatus;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\Rss\BlogFeed;
use MageOS\Blog\Test\Integration\SecondStoreTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The feed and the widgets only offer what opens on the current store view.
 *
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 * @magentoDataFixture Magento/Store/_files/store.php
 */
class StoreViewTest extends TestCase
{
    use SecondStoreTrait;

    protected function setUp(): void
    {
        $this->setEnabled(true);
    }

    public function test_the_feed_leaves_out_posts_of_other_store_views(): void
    {
        $this->savePosts();

        $feed = Bootstrap::getObjectManager()->get(BlogFeed::class)->getRssData();

        self::assertSame(['Here', 'Everywhere'], array_column($feed['entries'], 'title'));
    }

    /**
     * @param array<string, string> $data
     */
    #[DataProvider('lists')]
    public function test_a_list_leaves_out_posts_of_other_store_views(string $widget, array $data): void
    {
        [$categoryId, $tagId] = $this->savePosts();
        $data += ['category_id' => $categoryId, 'tag_id' => $tagId];

        self::assertSame(['Here', 'Everywhere'], $this->titles($widget, $data + ['count' => 5]));
        self::assertSame(['Here'], $this->titles($widget, $data + ['count' => 1]), 'The newest visible post comes first.');
    }

    /**
     * @return array<string, array{class-string, array<string, string>}>
     */
    public static function lists(): array
    {
        return [
            'recent posts' => [RecentPosts::class, []],
            'post list' => [PostList::class, []],
            'post list of a category' => [PostList::class, ['mode' => 'category']],
            'post list of a tag' => [PostList::class, ['mode' => 'tag']],
        ];
    }

    #[DataProvider('singlePosts')]
    public function test_a_single_post_is_shown_only_when_it_opens(
        string $widget,
        bool $otherStore,
        BlogPostStatus $status,
        bool $shown,
    ): void {
        $post = $this->savePost('Post', '2026-12-01 10:00:00', [$otherStore ? $this->secondStoreId() : 1], [], [], $status);
        $block = $this->block($widget, ['post_id' => $post->getPostId()]);

        self::assertSame($shown, str_contains($block->toHtml(), 'Post'));
        self::assertSame(['mageos_blog_post_' . $post->getPostId()], $block->getIdentities());
    }

    /**
     * @return array<string, array{class-string, bool, BlogPostStatus, bool}>
     */
    public static function singlePosts(): array
    {
        $cases = [];
        foreach (['featured post' => FeaturedPost::class, 'post link' => PostLink::class] as $name => $widget) {
            $cases[$name . ', published'] = [$widget, false, BlogPostStatus::Published, true];
            $cases[$name . ', draft'] = [$widget, false, BlogPostStatus::Draft, false];
            $cases[$name . ', other store view'] = [$widget, true, BlogPostStatus::Published, false];
        }

        return $cases;
    }

    #[DataProvider('links')]
    public function test_a_link_is_shown_only_when_it_opens(bool $active, bool $otherStore, bool $shown): void
    {
        $storeIds = [$otherStore ? $this->secondStoreId() : 1];
        $categoryId = $this->saveCategory($storeIds, $active);
        $tagId = $this->saveTag($storeIds, $active);

        $category = $this->block(CategoryLink::class, ['category_id' => $categoryId]);
        $tag = $this->block(TagLink::class, ['tag_id' => $tagId]);

        self::assertSame($shown, str_contains($category->toHtml(), 'News'));
        self::assertSame($shown, str_contains($tag->toHtml(), 'coffee'));
        self::assertSame(['mageos_blog_category_' . $categoryId], $category->getIdentities());
        self::assertSame(['mageos_blog_tag_' . $tagId], $tag->getIdentities());
    }

    /**
     * @return array<string, array{bool, bool, bool}>
     */
    public static function links(): array
    {
        return [
            'active' => [true, false, true],
            'inactive' => [false, false, false],
            'other store view' => [true, true, false],
        ];
    }

    public function test_nothing_is_shown_when_the_blog_is_off(): void
    {
        [$categoryId, $tagId] = $this->savePosts();
        $postId = $this->savePost('Single', '2026-12-05 10:00:00', [0], [], [])->getPostId();
        $data = ['post_id' => $postId, 'category_id' => $categoryId, 'tag_id' => $tagId, 'count' => 5];
        $widgets = [
            RecentPosts::class,
            PostList::class,
            FeaturedPost::class,
            PostLink::class,
            CategoryLink::class,
            TagLink::class,
        ];

        foreach ($widgets as $widget) {
            $this->setEnabled(true);
            self::assertStringContainsString('<a ', $this->block($widget, $data)->toHtml(), $widget);

            $this->setEnabled(false);
            self::assertSame('', $this->block($widget, $data)->toHtml(), $widget);
        }
    }

    private function setEnabled(bool $enabled): void
    {
        Bootstrap::getObjectManager()->get(MutableScopeConfigInterface::class)
            ->setValue(Config::XML_PATH_ENABLED, $enabled ? '1' : '0', ScopeInterface::SCOPE_STORE);
    }

    /**
     * The oldest post is saved first and the newest ones are hidden, so a limit that is applied too early shows.
     *
     * @return array{int, int} category and tag id
     */
    private function savePosts(): array
    {
        $categoryId = $this->saveCategory([0], true);
        $tagId = $this->saveTag([0], true);
        $this->savePost('Everywhere', '2026-12-01 10:00:00', [0], [$categoryId], [$tagId]);
        $this->savePost('Here', '2026-12-02 10:00:00', [1], [$categoryId], [$tagId]);
        $this->savePost('There', '2026-12-03 10:00:00', [$this->secondStoreId()], [$categoryId], [$tagId]);
        $this->savePost('Draft', '2026-12-04 10:00:00', [0], [$categoryId], [$tagId], BlogPostStatus::Draft);

        return [$categoryId, $tagId];
    }

    /**
     * @param int[] $storeIds
     * @param int[] $categoryIds
     * @param int[] $tagIds
     */
    private function savePost(
        string $title,
        string $publishDate,
        array $storeIds,
        array $categoryIds,
        array $tagIds,
        BlogPostStatus $status = BlogPostStatus::Published,
    ): PostInterface {
        $objectManager = Bootstrap::getObjectManager();
        $post = $objectManager->get(PostInterfaceFactory::class)->create();
        $post->setTitle($title)
            ->setUrlKey('store-view-' . strtolower($title))
            ->setStatus($status->value)
            ->setPublishDate($publishDate)
            ->setStoreIds($storeIds)
            ->setCategoryIds($categoryIds)
            ->setTagIds($tagIds);

        return $objectManager->get(PostRepositoryInterface::class)->save($post);
    }

    /**
     * @param int[] $storeIds
     */
    private function saveCategory(array $storeIds, bool $active): int
    {
        $objectManager = Bootstrap::getObjectManager();
        $category = $objectManager->get(CategoryInterfaceFactory::class)->create();
        $category->setTitle('News')->setUrlKey('news')->setIsActive($active)->setStoreIds($storeIds);

        return (int) $objectManager->get(CategoryRepositoryInterface::class)->save($category)->getCategoryId();
    }

    /**
     * @param int[] $storeIds
     */
    private function saveTag(array $storeIds, bool $active): int
    {
        $objectManager = Bootstrap::getObjectManager();
        $tag = $objectManager->get(TagInterfaceFactory::class)->create();
        $tag->setTitle('coffee')->setUrlKey('coffee')->setIsActive($active)->setStoreIds($storeIds);

        return (int) $objectManager->get(TagRepositoryInterface::class)->save($tag)->getTagId();
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return string[]
     */
    private function titles(string $widget, array $data): array
    {
        return array_values(array_map(
            static fn (PostInterface $post): string => $post->getTitle(),
            $this->block($widget, $data)->getPosts(),
        ));
    }

    /**
     * @param array<string, mixed> $data
     */
    private function block(string $widget, array $data): Template
    {
        $block = Bootstrap::getObjectManager()->get(LayoutInterface::class)
            ->createBlock($widget, '', ['data' => $data]);
        self::assertInstanceOf(Template::class, $block);

        return $block;
    }
}
