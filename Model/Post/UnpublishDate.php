<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Post;

use Magento\Framework\Exception\InputException;
use Magento\Framework\Stdlib\DateTime\DateTime;

/**
 * Checks the date on which a post leaves the storefront.
 */
class UnpublishDate
{
    public function __construct(private readonly DateTime $dateTime)
    {
    }

    /**
     * The date to save, in UTC. A past one is dropped when the post is published again:
     * it would be archived at once.
     *
     * @throws InputException
     */
    public function resolve(?string $unpublishDate, ?string $publishDate, bool $isNewlyPublished): ?string
    {
        if ($unpublishDate === null || trim($unpublishDate) === '') {
            return null;
        }

        $unpublishAt = $this->timestamp($unpublishDate);
        if ($isNewlyPublished && $unpublishAt <= (int) $this->dateTime->gmtTimestamp()) {
            return null;
        }
        if ($publishDate !== null && $unpublishAt <= $this->timestamp($publishDate)) {
            throw new InputException(__('The unpublish date must be after the publish date.'));
        }

        return gmdate('Y-m-d H:i:s', $unpublishAt);
    }

    public function isReached(?string $unpublishDate): bool
    {
        return $unpublishDate !== null
            && $this->timestamp($unpublishDate) <= (int) $this->dateTime->gmtTimestamp();
    }

    /**
     * Dates without a time zone are in UTC, as in the database.
     *
     * @throws InputException
     */
    private function timestamp(string $date): int
    {
        try {
            return (new \DateTimeImmutable($date, new \DateTimeZone('UTC')))->getTimestamp();
        } catch (\Exception $e) {
            throw new InputException(__('"%1" is not a valid date.', $date), $e);
        }
    }
}
