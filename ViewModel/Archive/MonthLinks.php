<?php

declare(strict_types=1);

namespace MageOS\Blog\ViewModel\Archive;

use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Model\Post\ArchiveMonths;
use MageOS\Blog\Model\Url\Permalink;

/**
 * The months with posts, for the sidebar and the archive page.
 */
class MonthLinks
{
    /**
     * @var list<array{month: string, label: string, url: string, count: int}>|null
     */
    private ?array $months = null;

    public function __construct(
        private readonly ArchiveMonths $archiveMonths,
        private readonly StoreManagerInterface $storeManager,
        private readonly UrlInterface $urlBuilder,
        private readonly Permalink $permalink
    ) {
    }

    /**
     * @return list<array{month: string, label: string, url: string, count: int}> newest first
     */
    public function getAll(): array
    {
        if ($this->months !== null) {
            return $this->months;
        }

        $storeId = (int) $this->storeManager->getStore()->getId();
        $this->months = [];
        foreach ($this->archiveMonths->getCounts($storeId) as $month => $count) {
            $this->months[] = [
                'month' => $month,
                'label' => $this->archiveMonths->getLabel($month, $storeId),
                'url' => $this->getUrl($month),
                'count' => $count,
            ];
        }

        return $this->months;
    }

    public function getUrl(string $month, int $page = 1): string
    {
        return $this->urlBuilder->getUrl('', [
            '_direct' => $this->permalink->getArchivePath(),
            '_query' => ['month' => $month] + ($page > 1 ? ['p' => $page] : []),
        ]);
    }

    public function getOverviewUrl(): string
    {
        return $this->urlBuilder->getUrl('', ['_direct' => $this->permalink->getArchivePath()]);
    }
}
