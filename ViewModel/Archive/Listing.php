<?php

declare(strict_types=1);

namespace MageOS\Blog\ViewModel\Archive;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Api\AuthorRepositoryInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\Post\ArchiveMonths;
use MageOS\Blog\Model\Post\PostsByAssignmentProvider;
use MageOS\Blog\Model\Url\Permalink;
use MageOS\Blog\ViewModel\Post\PaginationInterface;
use MageOS\Blog\ViewModel\Post\PaginationTrait;
use MageOS\Blog\ViewModel\Post\PostPresenterInterface;
use MageOS\Blog\ViewModel\Post\PostPresenterTrait;

/**
 * The archive page: the posts of one month, or all months when none is given.
 */
class Listing implements ArgumentInterface, PostPresenterInterface, PaginationInterface
{
    use PostPresenterTrait;
    use PaginationTrait;

    /**
     * @var PostInterface[]|null
     */
    private ?array $posts = null;

    public function __construct(
        private readonly RequestInterface $request,
        private readonly ArchiveMonths $archiveMonths,
        private readonly MonthLinks $monthLinks,
        private readonly PostsByAssignmentProvider $postsProvider,
        private readonly StoreManagerInterface $storeManager,
        private readonly UrlInterface $urlBuilder,
        private readonly AuthorRepositoryInterface $authorRepository,
        private readonly Config $config,
        private readonly Permalink $permalink,
        private readonly TimezoneInterface $localeDate
    ) {
    }

    public function getTitle(): string
    {
        $month = $this->getMonth();

        return $month === null
            ? (string) __('Archive')
            : $this->archiveMonths->getLabel($month, $this->storeId());
    }

    public function getMonth(): ?string
    {
        return $this->archiveMonths->parse($this->request->getParam('month'));
    }

    /**
     * @return array<int, list<array{month: string, label: string, url: string, count: int}>> year => its months
     */
    public function getMonthsByYear(): array
    {
        $years = [];
        foreach ($this->monthLinks->getAll() as $month) {
            $years[(int) $month['month']][] = $month;
        }

        return $years;
    }

    /**
     * @return PostInterface[] none on the overview
     */
    public function getPosts(): array
    {
        $month = $this->getMonth();
        if ($month === null) {
            return [];
        }

        [$from, $until] = $this->archiveMonths->getPeriod($month, $this->storeId());

        return $this->posts ??= $this->postsProvider->byPeriod(
            $from,
            $until,
            $this->storeId(),
            $this->getPageSize(),
            $this->getCurrentPage()
        );
    }

    public function getPageUrl(int $page): string
    {
        return $this->monthLinks->getUrl((string) $this->getMonth(), $page);
    }

    private function countPosts(): int
    {
        $month = $this->getMonth();
        if ($month === null) {
            return 0;
        }
        [$from, $until] = $this->archiveMonths->getPeriod($month, $this->storeId());

        return $this->postsProvider->countByPeriod($from, $until, $this->storeId());
    }

    private function listingPath(): string
    {
        return $this->permalink->getArchivePath();
    }

    private function storeId(): int
    {
        return (int) $this->storeManager->getStore()->getId();
    }

    private function request(): RequestInterface
    {
        return $this->request;
    }

    private function urlBuilder(): UrlInterface
    {
        return $this->urlBuilder;
    }

    private function authorRepository(): AuthorRepositoryInterface
    {
        return $this->authorRepository;
    }

    private function config(): Config
    {
        return $this->config;
    }

    private function permalink(): Permalink
    {
        return $this->permalink;
    }

    private function localeDate(): TimezoneInterface
    {
        return $this->localeDate;
    }
}
