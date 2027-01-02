<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\ViewModel\Sidebar;

use Magento\Framework\UrlInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Model\Post\ArchiveMonths;
use MageOS\Blog\Test\Unit\Model\Url\PermalinkFixture;
use MageOS\Blog\ViewModel\Archive\MonthLinks;
use MageOS\Blog\ViewModel\Sidebar\Archive;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ArchiveTest extends TestCase
{
    #[Test]
    public function a_month_links_to_its_page(): void
    {
        $archive = $this->archive(['2026-12' => 3]);

        self::assertSame([[
            'month' => '2026-12',
            'label' => 'Month 2026-12',
            'url' => 'https://shop.test/blog/archive?month=2026-12',
            'count' => 3,
        ]], $archive->getMonths());
        self::assertSame(['mageos_blog_post_list'], $archive->getIdentities());
    }

    #[Test]
    public function twelve_months_need_no_link_to_all_of_them(): void
    {
        self::assertSame('', $this->archive($this->months(12))->getAllMonthsUrl());
    }

    #[Test]
    public function the_months_after_the_twelfth_are_behind_a_link(): void
    {
        $archive = $this->archive($this->months(13));

        self::assertCount(12, $archive->getMonths());
        self::assertSame('2026-01', $archive->getMonths()[0]['month']);
        self::assertSame('https://shop.test/blog/archive', $archive->getAllMonthsUrl());
    }

    /**
     * @return array<string, int>
     */
    private function months(int $number): array
    {
        $months = [];
        foreach (range(0, $number - 1) as $ago) {
            $months[(new \DateTimeImmutable('2026-01-01'))->modify("-$ago months")->format('Y-m')] = 1;
        }

        return $months;
    }

    /**
     * @param array<string, int> $counts
     */
    private function archive(array $counts): Archive
    {
        $months = $this->createStub(ArchiveMonths::class);
        $months->method('getCounts')->willReturn($counts);
        $months->method('getLabel')->willReturnCallback(static fn (string $month): string => 'Month ' . $month);

        return new Archive(
            new MonthLinks($months, $this->storeManager(), $this->urlBuilder(), PermalinkFixture::create())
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
