<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\ViewModel\Archive;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Api\AuthorRepositoryInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\Post\ArchiveMonths;
use MageOS\Blog\Model\Post\PostsByAssignmentProvider;
use MageOS\Blog\Test\Unit\Model\Url\PermalinkFixture;
use MageOS\Blog\ViewModel\Archive\Listing;
use MageOS\Blog\ViewModel\Archive\MonthLinks;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ListingTest extends TestCase
{
    #[Test]
    public function a_month_lists_its_posts_page_by_page(): void
    {
        $post = $this->createStub(PostInterface::class);
        $provider = $this->createMock(PostsByAssignmentProvider::class);
        $provider->expects(self::once())->method('byPeriod')
            ->with('2026-11-30 23:00:00', '2026-12-31 23:00:00', 3, 2, 2)
            ->willReturn([$post]);
        $provider->method('countByPeriod')->willReturn(3);
        $listing = $this->listing($provider, ['month' => '2026-12', 'p' => '2']);

        self::assertSame('December 2026', $listing->getTitle());
        self::assertSame([$post], $listing->getPosts());
        self::assertSame([$post], $listing->getPosts());
        self::assertSame(2, $listing->getTotalPages());
        self::assertSame('https://shop.test/blog/archive?month=2026-12', $listing->getPageUrl(1));
        self::assertSame('https://shop.test/blog/archive?month=2026-12&p=2', $listing->getPageUrl(2));
    }

    #[Test]
    public function without_a_month_the_months_are_listed_by_year(): void
    {
        $provider = $this->createMock(PostsByAssignmentProvider::class);
        $provider->expects(self::never())->method('byPeriod');
        $provider->expects(self::never())->method('countByPeriod');
        $listing = $this->listing($provider, []);

        self::assertSame('Archive', $listing->getTitle());
        self::assertSame([], $listing->getPosts());
        self::assertSame(0, $listing->getTotalCount());
        self::assertSame([2026, 2025], array_keys($listing->getMonthsByYear()));
        self::assertSame(['2026-12', '2026-01'], array_column($listing->getMonthsByYear()[2026], 'month'));
    }

    /**
     * @param array<string, string> $params
     */
    private function listing(PostsByAssignmentProvider $provider, array $params): Listing
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(
            static fn (string $name, mixed $default = null): mixed => $params[$name] ?? $default
        );
        $localeDate = $this->createStub(TimezoneInterface::class);
        $localeDate->method('getConfigTimezone')->willReturn('Europe/Rome');
        $provider->method('publishDates')
            ->willReturn(['2026-12-05 10:00:00', '2026-01-05 10:00:00', '2025-03-05 10:00:00']);
        $config = $this->createStub(Config::class);
        $config->method('getPostsPerPage')->willReturn(2);
        $config->method('getLocale')->willReturn('en_US');
        $months = new ArchiveMonths($provider, $localeDate, $config);
        $links = new MonthLinks($months, $this->storeManager(), $this->urlBuilder(), PermalinkFixture::create());

        return new Listing(
            $request,
            $months,
            $links,
            $provider,
            $this->storeManager(),
            $this->urlBuilder(),
            $this->createStub(AuthorRepositoryInterface::class),
            $config,
            PermalinkFixture::create(),
            $localeDate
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
