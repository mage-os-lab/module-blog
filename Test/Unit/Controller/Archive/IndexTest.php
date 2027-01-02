<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Controller\Archive;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Forward;
use Magento\Framework\Controller\ResultFactory;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Controller\Archive\Index;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\Post\ArchiveMonths;
use MageOS\Blog\Model\Seo\PageHead;
use MageOS\Blog\Test\Unit\Model\Url\PermalinkFixture;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class IndexTest extends TestCase
{
    #[Test]
    #[DataProvider('refused')]
    public function a_disabled_blog_or_a_wrong_month_is_not_found(bool $enabled, mixed $month): void
    {
        $config = $this->createStub(Config::class);
        $config->method('isEnabled')->willReturn($enabled);
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturn($month);
        $forward = $this->createMock(Forward::class);
        $forward->expects(self::once())->method('forward')->with('noroute')->willReturnSelf();
        $resultFactory = $this->createMock(ResultFactory::class);
        $resultFactory->expects(self::once())->method('create')
            ->with(ResultFactory::TYPE_FORWARD)
            ->willReturn($forward);
        $months = $this->createStub(ArchiveMonths::class);
        $months->method('parse')->willReturnCallback(
            static fn (mixed $value): ?string => $value === '2026-12' ? '2026-12' : null
        );

        $controller = new Index(
            $resultFactory,
            $request,
            $config,
            $this->createStub(StoreManagerInterface::class),
            $months,
            $this->createStub(PageHead::class),
            PermalinkFixture::create()
        );

        self::assertSame($forward, $controller->execute());
    }

    /**
     * @return array<string, array{bool, mixed}>
     */
    public static function refused(): array
    {
        return [
            'disabled' => [false, null],
            'disabled, with a month' => [false, '2026-12'],
            'no month' => [true, '2026-13'],
            'empty' => [true, ''],
            'an array' => [true, ['2026-12']],
        ];
    }
}
