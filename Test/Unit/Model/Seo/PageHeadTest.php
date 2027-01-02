<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Model\Seo;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Page\Config as PageConfig;
use Magento\Framework\View\Page\Title;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\Seo\PageHead;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PageHeadTest extends TestCase
{
    #[Test]
    #[DataProvider('robotsCases')]
    public function robots_come_from_the_post_then_the_default(?string $post, string $default, ?string $expected): void
    {
        $config = $this->createStub(Config::class);
        $config->method('getDefaultRobots')->willReturn($default);
        $pageConfig = $this->createMock(PageConfig::class);
        if ($expected === null) {
            $pageConfig->expects(self::never())->method('setRobots');
        } else {
            $pageConfig->expects(self::once())->method('setRobots')->with($expected);
        }

        $this->pageHead($config)->setRobots($pageConfig, $post);
    }

    /**
     * @return array<string, array{?string, string, ?string}>
     */
    public static function robotsCases(): array
    {
        return [
            'post value wins' => ['NOINDEX,NOFOLLOW', 'INDEX,FOLLOW', 'NOINDEX,NOFOLLOW'],
            'default applies without a post value' => [null, 'NOINDEX,FOLLOW', 'NOINDEX,FOLLOW'],
            'an open post ignores a closed default' => ['INDEX,FOLLOW', 'NOINDEX,FOLLOW', null],
            'INDEX,FOLLOW never opens a closed store' => [null, 'INDEX,FOLLOW', null],
            'INDEX,FOLLOW in another spelling neither' => ['index, follow', 'NOINDEX,FOLLOW', null],
            'a blank post value is not set' => ['  ', 'NOINDEX,FOLLOW', 'NOINDEX,FOLLOW'],
            'an unknown post value is not set' => ['yes please', 'NOINDEX,FOLLOW', 'NOINDEX,FOLLOW'],
            'an unknown default is not set' => [null, 'hidden', null],
            'a known rule next to an unknown one stays' => ['noindex, secret', 'INDEX,FOLLOW', 'NOINDEX'],
            'rules with a value stay' => ['noarchive,max-snippet:20', 'NOINDEX,FOLLOW', 'NOARCHIVE,MAX-SNIPPET:20'],
        ];
    }

    #[Test]
    #[DataProvider('titleCases')]
    public function a_blank_meta_title_is_not_set(?string $metaTitle, string $expected): void
    {
        $title = $this->createMock(Title::class);
        $title->expects(self::once())->method('set')->with($expected);
        $pageConfig = $this->createStub(PageConfig::class);
        $pageConfig->method('getTitle')->willReturn($title);

        $this->pageHead()->setTitle($pageConfig, $metaTitle, 'Title');
    }

    /**
     * @return array<string, array{?string, string}>
     */
    public static function titleCases(): array
    {
        return [
            'filled in' => ['For search engines', 'For search engines'],
            'zero' => ['0', '0'],
            'not set' => [null, 'Title'],
            'empty' => ['', 'Title'],
            'only spaces' => ['   ', 'Title'],
        ];
    }

    #[Test]
    public function empty_meta_keeps_the_store_default(): void
    {
        $pageConfig = $this->createMock(PageConfig::class);
        $pageConfig->expects(self::never())->method('setDescription');
        $pageConfig->expects(self::never())->method('setKeywords');

        $this->pageHead()->setMeta($pageConfig, ' ', null);
    }

    #[Test]
    #[DataProvider('canonicalCases')]
    public function canonical_keeps_the_page_number(int $page, string $expected): void
    {
        $pageConfig = $this->createMock(PageConfig::class);
        $pageConfig->expects(self::once())->method('addRemotePageAsset')->with($expected, 'canonical');

        $this->pageHead(null, $page)->setCanonical($pageConfig, 'blog/tag/x');
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function canonicalCases(): array
    {
        return [
            'first page' => [1, 'https://shop.test/blog/tag/x'],
            'later page' => [3, 'https://shop.test/blog/tag/x?p=3'],
        ];
    }

    private function pageHead(?Config $config = null, int $page = 1): PageHead
    {
        $urlBuilder = $this->createStub(UrlInterface::class);
        $urlBuilder->method('getUrl')->willReturnCallback(
            static fn (string $route, array $params): string => 'https://shop.test/' . $params['_direct']
                . (isset($params['_query']) ? '?' . http_build_query($params['_query']) : '')
        );
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturn($page);

        return new PageHead($urlBuilder, $request, $config ?? $this->createStub(Config::class));
    }
}
