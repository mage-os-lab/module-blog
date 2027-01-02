<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\ViewModel;

use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

/**
 * A store clock with a real formatter behind it, so tests see what a visitor would.
 */
final class TimezoneFixture extends TestCase
{
    public static function create(string $locale = 'en_US', string $timezone = 'UTC'): TimezoneInterface&Stub
    {
        $stub = self::createStub(TimezoneInterface::class);
        $stub->method('formatDateTime')->willReturnCallback(
            static fn (\DateTimeInterface $date, int $dateType, int $timeType): string => (string) (
                new \IntlDateFormatter($locale, $dateType, $timeType, $timezone)
            )->format($date)
        );

        return $stub;
    }
}
