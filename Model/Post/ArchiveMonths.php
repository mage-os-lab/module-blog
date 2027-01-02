<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Post;

use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Store\Model\ScopeInterface;
use MageOS\Blog\Model\Config;

/**
 * The months of the archive, written as 2026-12.
 *
 * Publish dates are stored in UTC. A month runs from its first to its last day in the store's own time
 * zone, or a post published in the first hours of a month would be listed under the one before.
 */
class ArchiveMonths
{
    private const PATTERN = '/^[12]\d{3}-(?:0[1-9]|1[0-2])$/D';

    public function __construct(
        private readonly PostsByAssignmentProvider $postsProvider,
        private readonly TimezoneInterface $localeDate,
        private readonly Config $config
    ) {
    }

    /**
     * @param mixed $month a request parameter, so anything
     * @return string|null the month, or null when it is not one
     */
    public function parse(mixed $month): ?string
    {
        return \is_string($month) && preg_match(self::PATTERN, $month) === 1 ? $month : null;
    }

    /**
     * @return array<string, int> month => number of posts, newest first
     */
    public function getCounts(int $storeId): array
    {
        $timezone = $this->timezone($storeId);
        $counts = [];
        foreach ($this->postsProvider->publishDates($storeId) as $date) {
            $month = (new \DateTimeImmutable($date, new \DateTimeZone('UTC')))->setTimezone($timezone)->format('Y-m');
            $counts[$month] = ($counts[$month] ?? 0) + 1;
        }

        return $counts;
    }

    /**
     * @return array{string, string} first moment of the month and of the next one, in UTC
     */
    public function getPeriod(string $month, int $storeId): array
    {
        $first = new \DateTimeImmutable($month . '-01 00:00:00', $this->timezone($storeId));
        $utc = new \DateTimeZone('UTC');

        return [
            $first->setTimezone($utc)->format('Y-m-d H:i:s'),
            $first->modify('+1 month')->setTimezone($utc)->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * The name of the month in the language of the store, for example "December 2026".
     */
    public function getLabel(string $month, int $storeId): string
    {
        $locale = $this->config->getLocale($storeId) ?: 'en_US';
        $formatter = new \IntlDateFormatter(
            $locale,
            \IntlDateFormatter::NONE,
            \IntlDateFormatter::NONE,
            'UTC',
            \IntlDateFormatter::GREGORIAN,
            (new \IntlDatePatternGenerator($locale))->getBestPattern('yMMMM') ?: 'LLLL y'
        );

        return (string) $formatter->format(new \DateTimeImmutable($month . '-01', new \DateTimeZone('UTC')));
    }

    private function timezone(int $storeId): \DateTimeZone
    {
        return new \DateTimeZone(
            (string) $this->localeDate->getConfigTimezone(ScopeInterface::SCOPE_STORE, (string) $storeId)
        );
    }
}
