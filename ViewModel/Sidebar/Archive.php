<?php

declare(strict_types=1);

namespace MageOS\Blog\ViewModel\Sidebar;

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use MageOS\Blog\Model\Post;
use MageOS\Blog\ViewModel\Archive\MonthLinks;

/**
 * The latest months with posts, and a link to the page with all of them.
 */
class Archive implements ArgumentInterface, IdentityInterface
{
    private const LIMIT = 12;

    public function __construct(private readonly MonthLinks $monthLinks)
    {
    }

    /**
     * @return list<array{month: string, label: string, url: string, count: int}>
     */
    public function getMonths(): array
    {
        return \array_slice($this->monthLinks->getAll(), 0, self::LIMIT);
    }

    /**
     * @return string empty when all months are in the list already
     */
    public function getAllMonthsUrl(): string
    {
        return \count($this->monthLinks->getAll()) > self::LIMIT ? $this->monthLinks->getOverviewUrl() : '';
    }

    /**
     * @return string[]
     */
    public function getIdentities(): array
    {
        return [Post::LIST_CACHE_TAG];
    }
}
