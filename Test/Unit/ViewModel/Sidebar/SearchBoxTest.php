<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\ViewModel\Sidebar;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\UrlInterface;
use MageOS\Blog\Test\Unit\Model\Url\PermalinkFixture;
use MageOS\Blog\ViewModel\Sidebar\SearchBox;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SearchBoxTest extends TestCase
{
    #[Test]
    #[DataProvider('queries')]
    public function it_shows_the_current_search(mixed $parameter, string $expected): void
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturn($parameter);
        $searchBox = new SearchBox($request, $this->urlBuilder(), PermalinkFixture::create());

        self::assertSame($expected, $searchBox->getQuery());
        self::assertSame('https://shop.test/blog/search', $searchBox->getActionUrl());
    }

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function queries(): array
    {
        return ['a word' => [' coffee ', 'coffee'], 'nothing' => ['', ''], 'an array' => [['x'], '']];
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
