<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Model\Post;

use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\Post\ArchiveMonths;
use MageOS\Blog\Model\Post\PostsByAssignmentProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ArchiveMonthsTest extends TestCase
{
    #[Test]
    #[DataProvider('parameters')]
    public function only_a_month_is_accepted(mixed $value, ?string $expected): void
    {
        self::assertSame($expected, $this->months()->parse($value));
    }

    /**
     * @return array<string, array{mixed, ?string}>
     */
    public static function parameters(): array
    {
        return [
            'a month' => ['2026-12', '2026-12'],
            'first month' => ['2026-01', '2026-01'],
            'no such month' => ['2026-13', null],
            'month zero' => ['2026-00', null],
            'one digit' => ['2026-1', null],
            'a day' => ['2026-12-01', null],
            'a line break' => ["2026-12\n", null],
            'text before it' => ['x2026-12', null],
            'an array' => [['2026-12'], null],
            'empty' => ['', null],
            'not set' => [null, null],
        ];
    }

    #[Test]
    public function posts_are_counted_by_the_month_in_the_time_zone_of_the_store(): void
    {
        // In Rome the year starts an hour before it does in UTC.
        $dates = ['2026-12-31 23:30:00', '2026-12-31 22:30:00', '2026-12-01 00:00:00', '2026-06-30 22:00:00'];

        self::assertSame(
            ['2027-01' => 1, '2026-12' => 2, '2026-07' => 1],
            $this->months('Europe/Rome', $dates)->getCounts(3)
        );
    }

    #[Test]
    #[DataProvider('periods')]
    public function a_month_starts_and_ends_in_the_time_zone_of_the_store(
        string $timezone,
        string $month,
        string $from,
        string $until
    ): void {
        self::assertSame([$from, $until], $this->months($timezone)->getPeriod($month, 3));
    }

    /**
     * @return array<string, array{string, string, string, string}>
     */
    public static function periods(): array
    {
        return [
            'UTC' => ['UTC', '2026-02', '2026-02-01 00:00:00', '2026-03-01 00:00:00'],
            'over the new year' => ['Europe/Rome', '2026-12', '2026-11-30 23:00:00', '2026-12-31 23:00:00'],
            'the clocks change' => ['Europe/Rome', '2026-03', '2026-02-28 23:00:00', '2026-03-31 22:00:00'],
            'west of UTC' => ['America/Chicago', '2026-12', '2026-12-01 06:00:00', '2027-01-01 06:00:00'],
        ];
    }

    #[Test]
    #[DataProvider('labels')]
    public function a_month_is_named_in_the_language_of_the_store(string $locale, string $expected): void
    {
        self::assertSame($expected, $this->months('America/Chicago', [], $locale)->getLabel('2026-12', 3));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function labels(): array
    {
        return [
            'English' => ['en_US', 'December 2026'],
            'Italian' => ['it_IT', 'dicembre 2026'],
            'no locale' => ['', 'December 2026'],
        ];
    }

    /**
     * @param string[] $dates
     */
    private function months(string $timezone = 'UTC', array $dates = [], string $locale = 'en_US'): ArchiveMonths
    {
        $provider = $this->createStub(PostsByAssignmentProvider::class);
        $provider->method('publishDates')->willReturn($dates);
        $localeDate = $this->createStub(TimezoneInterface::class);
        $localeDate->method('getConfigTimezone')->willReturn($timezone);
        $config = $this->createStub(Config::class);
        $config->method('getLocale')->willReturn($locale);

        return new ArchiveMonths($provider, $localeDate, $config);
    }
}
