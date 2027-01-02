<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Model\Post;

use Magento\Framework\Exception\InputException;
use Magento\Framework\Stdlib\DateTime\DateTime;
use MageOS\Blog\Model\Post\UnpublishDate;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class UnpublishDateTest extends TestCase
{
    private const NOW = '2026-06-15 12:00:00';

    #[Test]
    #[TestWith([null, null])]
    #[TestWith(['', null])]
    #[TestWith(['2026-07-01 00:00:00', '2026-07-01 00:00:00'])]
    #[TestWith(['2026-07-01T00:00:00+02:00', '2026-06-30 22:00:00'])]
    #[TestWith(['2099-01-31 10:00:00', '2099-01-31 10:00:00'])]
    public function a_date_after_the_publish_date_is_kept(?string $date, ?string $expected): void
    {
        self::assertSame($expected, $this->model()->resolve($date, '2026-06-01 00:00:00', false));
    }

    #[Test]
    public function a_post_without_a_publish_date_can_have_one(): void
    {
        self::assertSame('2026-07-01 00:00:00', $this->model()->resolve('2026-07-01', null, false));
    }

    #[Test]
    #[TestWith(['2026-06-01 00:00:00'])]
    #[TestWith(['2026-05-31 00:00:00'])]
    #[TestWith(['2026-06-01T01:00:00+02:00'])]
    public function a_date_before_the_publish_date_is_refused(string $date): void
    {
        $this->expectException(InputException::class);
        $this->expectExceptionMessage('The unpublish date must be after the publish date.');

        $this->model()->resolve($date, '2026-06-01 00:00:00', false);
    }

    #[Test]
    public function publishing_again_drops_a_past_date_only(): void
    {
        self::assertNull($this->model()->resolve('2026-06-10 00:00:00', '2026-06-01 00:00:00', true));
        self::assertNull($this->model()->resolve(self::NOW, '2026-06-01 00:00:00', true));
        self::assertSame(
            '2026-06-15 12:00:01',
            $this->model()->resolve('2026-06-15 12:00:01', '2026-06-01 00:00:00', true)
        );
        self::assertSame(
            '2026-06-10 00:00:00',
            $this->model()->resolve('2026-06-10 00:00:00', '2026-06-01 00:00:00', false),
            'an edit of a post that is already published keeps it, and cron archives the post'
        );
    }

    #[Test]
    public function something_else_is_refused(): void
    {
        $this->expectException(InputException::class);
        $this->expectExceptionMessage('"soon or later" is not a valid date.');

        $this->model()->resolve('soon or later', null, false);
    }

    #[Test]
    public function it_is_reached_at_the_exact_time(): void
    {
        self::assertTrue($this->model()->isReached(self::NOW));
        self::assertFalse($this->model()->isReached('2026-06-15 12:00:01'));
        self::assertFalse($this->model()->isReached(null));
    }

    private function model(): UnpublishDate
    {
        $dateTime = $this->createMock(DateTime::class);
        $dateTime->method('gmtTimestamp')->willReturn(strtotime(self::NOW . ' UTC'));

        return new UnpublishDate($dateTime);
    }
}
