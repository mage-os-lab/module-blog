<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Model\StoreSwitcher;

use Magento\Store\Model\Store;
use Magento\UrlRewrite\Model\UrlFinderInterface;
use Magento\UrlRewrite\Service\V1\Data\UrlRewrite;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Model\Post\Translations;
use MageOS\Blog\Model\StoreSwitcher\PostTranslation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PostTranslationTest extends TestCase
{
    private const URL = 'https://shop.test/blog/hello';

    #[Test]
    #[DataProvider('paths')]
    public function only_the_path_inside_the_shop_is_searched(string $baseUrl, string $url, string $searched): void
    {
        $finder = $this->createMock(UrlFinderInterface::class);
        $finder->expects(self::once())->method('findOneByData')->with([
            UrlRewrite::REQUEST_PATH => $searched,
            UrlRewrite::STORE_ID => 1,
            UrlRewrite::ENTITY_TYPE => 'blog_post',
        ])->willReturn(null);

        self::assertSame($url, $this->switch($finder, [], $url, $baseUrl));
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function paths(): array
    {
        return [
            'plain' => ['https://shop.test/', 'https://shop.test/blog/hello', 'blog/hello'],
            'query' => ['https://shop.test/', 'https://shop.test/blog/hello?utm=1', 'blog/hello'],
            'store code' => ['https://shop.test/ita/', 'https://shop.test/ita/blog/hello', 'blog/hello'],
            'shop in a folder' => ['https://shop.test/shop/', 'https://shop.test/shop/blog/hello', 'blog/hello'],
            'other folder' => ['https://shop.test/shop/', 'https://shop.test/blog/hello', 'blog/hello'],
        ];
    }

    #[Test]
    public function a_linked_post_opens_its_translation(): void
    {
        self::assertSame(
            'https://shop.test/ciao',
            $this->switch($this->finderWithPost(), [2 => $this->createMock(PostInterface::class)])
        );
    }

    #[Test]
    public function a_post_without_one_for_the_store_view_is_left_to_magento(): void
    {
        self::assertSame(self::URL, $this->switch($this->finderWithPost(), []));
    }

    private function finderWithPost(): UrlFinderInterface
    {
        $rewrite = $this->createMock(UrlRewrite::class);
        $rewrite->method('getEntityId')->willReturn(7);
        $finder = $this->createMock(UrlFinderInterface::class);
        $finder->method('findOneByData')->willReturn($rewrite);

        return $finder;
    }

    /**
     * @param array<int, PostInterface> $posts
     */
    private function switch(
        UrlFinderInterface $finder,
        array $posts,
        string $url = self::URL,
        string $baseUrl = 'https://shop.test/'
    ): string {
        $translations = $this->createMock(Translations::class);
        $translations->method('getByStore')->willReturn($posts);
        $translations->method('getUrl')->willReturn('https://shop.test/ciao');

        $from = $this->createMock(Store::class);
        $from->method('getId')->willReturn(1);
        $target = $this->createMock(Store::class);
        $target->method('getId')->willReturn(2);
        $target->method('getBaseUrl')->willReturn($baseUrl);

        return (new PostTranslation($finder, $translations))->switch($from, $target, $url);
    }
}
