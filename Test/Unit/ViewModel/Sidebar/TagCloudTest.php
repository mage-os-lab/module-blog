<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\ViewModel\Sidebar;

use Magento\Framework\Api\SearchCriteria;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\UrlInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Api\Data\TagInterface;
use MageOS\Blog\Api\Data\TagSearchResultsInterface;
use MageOS\Blog\Api\TagRepositoryInterface;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\Post\PostsByAssignmentProvider;
use MageOS\Blog\Test\Unit\Model\Url\PermalinkFixture;
use MageOS\Blog\ViewModel\Sidebar\TagCloud;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class TagCloudTest extends TestCase
{
    #[Test]
    public function tags_are_listed_by_name_and_sized_by_their_number_of_posts(): void
    {
        $cloud = $this->cloud([1 => 'zebra', 2 => 'Énergie', 3 => 'apple', 4 => 'Fox'], [1 => 9, 2 => 1, 3 => 5, 4 => 3]);

        self::assertSame(['apple' => 3, 'Énergie' => 1, 'Fox' => 2, 'zebra' => 5], array_column($cloud->getTags(), 'size', 'title'));
        self::assertSame('https://shop.test/blog/tag/tag-3', $cloud->getTags()[0]['url']);
        self::assertSame(5, $cloud->getTags()[0]['count']);
    }

    #[Test]
    public function tags_used_equally_often_get_one_size(): void
    {
        $cloud = $this->cloud([1 => 'b', 2 => 'a'], [1 => 4, 2 => 4]);

        self::assertSame([1, 1], array_column($cloud->getTags(), 'size'));
    }

    #[Test]
    public function only_the_thirty_most_used_tags_are_shown(): void
    {
        $titles = $counts = [];
        foreach (range(1, 32) as $id) {
            $titles[$id] = \sprintf('tag %02d', $id);
            // The last one is the most used; the others are equal, so the name decides.
            $counts[$id] = $id === 32 ? 5 : 1;
        }

        $shown = array_column($this->cloud($titles, $counts)->getTags(), 'title');

        self::assertCount(30, $shown);
        self::assertSame(['tag 01', 'tag 29', 'tag 32'], [$shown[0], $shown[28], $shown[29]]);
    }

    #[Test]
    public function without_posts_or_visible_tags_there_is_no_cloud(): void
    {
        self::assertSame([], $this->cloud([1 => 'a'], [])->getTags());
        self::assertSame([], $this->cloud([], [1 => 2])->getTags());
    }

    #[Test]
    public function a_new_tag_and_a_new_post_refresh_the_cloud(): void
    {
        self::assertSame(['mageos_blog_tag_list', 'mageos_blog_post_list'], $this->cloud([], [])->getIdentities());
    }

    /**
     * @param array<int, string> $titles
     * @param array<int, int> $counts
     */
    private function cloud(array $titles, array $counts): TagCloud
    {
        $tags = [];
        foreach ($titles as $id => $title) {
            $tag = $this->createStub(TagInterface::class);
            $tag->method('getTagId')->willReturn($id);
            $tag->method('getTitle')->willReturn($title);
            $tag->method('getUrlKey')->willReturn('tag-' . $id);
            $tags[] = $tag;
        }
        $results = $this->createStub(TagSearchResultsInterface::class);
        $results->method('getItems')->willReturn($tags);
        $repository = $this->createStub(TagRepositoryInterface::class);
        $repository->method('getList')->willReturn($results);
        $criteriaBuilder = $this->createStub(SearchCriteriaBuilder::class);
        $criteriaBuilder->method('addFilter')->willReturnSelf();
        $criteriaBuilder->method('create')->willReturn(new SearchCriteria());
        $provider = $this->createStub(PostsByAssignmentProvider::class);
        $provider->method('countsByTag')->willReturn($counts);

        return new TagCloud(
            $repository,
            $criteriaBuilder,
            $provider,
            $this->storeManager(),
            $this->urlBuilder(),
            PermalinkFixture::create(),
            $this->createStub(Config::class)
        );
    }

    private function storeManager(): StoreManagerInterface
    {
        $store = $this->createStub(StoreInterface::class);
        $store->method('getId')->willReturn(3);
        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);

        return $storeManager;
    }

    private function urlBuilder(): UrlInterface
    {
        $urlBuilder = $this->createStub(UrlInterface::class);
        $urlBuilder->method('getUrl')->willReturnCallback(
            static fn (string $route, array $params): string => 'https://shop.test/' . $params['_direct']
                . (isset($params['_query']) ? '?' . http_build_query($params['_query']) : '')
        );

        return $urlBuilder;
    }
}
