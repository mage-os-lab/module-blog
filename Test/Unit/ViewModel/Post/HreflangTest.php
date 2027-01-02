<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\ViewModel\Post;

use Magento\Framework\Registry;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\Post\Translations;
use MageOS\Blog\ViewModel\Post\Hreflang;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class HreflangTest extends TestCase
{
    private const LOCALES = [1 => 'en_US', 2 => 'it_IT', 3 => 'en_US', 4 => 'zh_Hans_CN'];

    #[Test]
    public function every_language_gets_a_link_and_the_default_store_view_is_the_fallback(): void
    {
        self::assertSame(
            ['en-US' => 'store1/post7', 'it-IT' => 'store2/post8', 'x-default' => 'store1/post7'],
            $this->links(7, 1, [1 => 7, 2 => 8])
        );
    }

    #[Test]
    public function a_locale_with_a_script_becomes_a_language_tag(): void
    {
        self::assertArrayHasKey('zh-Hans-CN', $this->links(7, 1, [1 => 7, 4 => 9]));
    }

    #[Test]
    public function there_is_no_fallback_when_the_default_store_view_has_no_post(): void
    {
        self::assertSame(['it-IT', 'en-US'], array_keys($this->links(8, 2, [2 => 8, 3 => 7])));
    }

    #[Test]
    public function the_first_store_view_gets_a_shared_language(): void
    {
        $posts = [1 => 7, 2 => 8, 3 => 7];

        self::assertSame('store1/post7', $this->links(8, 2, $posts)['en-US']);
        self::assertSame([], $this->links(7, 3, $posts), 'the other store view is not in the list');
    }

    #[Test]
    public function a_post_that_is_not_the_one_of_its_store_view_has_no_links(): void
    {
        self::assertSame([], $this->links(7, 2, [1 => 7, 2 => 8]));
    }

    #[Test]
    public function one_language_needs_no_links(): void
    {
        self::assertSame([], $this->links(7, 1, [1 => 7]));
        self::assertSame([], $this->links(7, 1, []));
    }

    #[Test]
    public function a_page_without_a_post_has_no_links(): void
    {
        self::assertSame([], $this->links(null, 1, [1 => 7, 2 => 8]));
    }

    /**
     * @param array<int, int> $postsByStore
     * @return array<string, string>
     */
    private function links(?int $postId, int $storeId, array $postsByStore): array
    {
        $registry = $this->createMock(Registry::class);
        $registry->method('registry')->willReturn($postId === null ? null : $this->post($postId));

        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($this->store($storeId));
        $storeManager->method('getDefaultStoreView')->willReturn($this->store(1));

        $translations = $this->createMock(Translations::class);
        $translations->method('getByStore')->willReturn(array_map($this->post(...), $postsByStore));
        $translations->method('getUrl')->willReturnCallback(
            static fn (PostInterface $post, int $id): string => 'store' . $id . '/post' . $post->getPostId()
        );

        $config = $this->createMock(Config::class);
        $config->method('getLocale')->willReturnCallback(static fn (?int $id): string => self::LOCALES[$id]);

        return (new Hreflang($registry, $storeManager, $translations, $config))->getLinks();
    }

    private function post(int $id): PostInterface
    {
        $post = $this->createMock(PostInterface::class);
        $post->method('getPostId')->willReturn($id);

        return $post;
    }

    private function store(int $id): StoreInterface
    {
        $store = $this->createMock(StoreInterface::class);
        $store->method('getId')->willReturn($id);

        return $store;
    }
}
