<?php

declare(strict_types=1);

namespace MageOS\Blog\ViewModel\Sidebar;

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Api\AuthorRepositoryInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Block\BlogCacheIdentities;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\Post\PostsByAssignmentProvider;
use MageOS\Blog\Model\Url\Permalink;
use MageOS\Blog\ViewModel\Post\PostPresenterInterface;
use MageOS\Blog\ViewModel\Post\PostPresenterTrait;

class RecentPosts implements ArgumentInterface, IdentityInterface, PostPresenterInterface
{
    use BlogCacheIdentities;
    use PostPresenterTrait;

    /**
     * @var PostInterface[]|null
     */
    private ?array $posts = null;

    public function __construct(
        private readonly PostsByAssignmentProvider $postsProvider,
        private readonly StoreManagerInterface $storeManager,
        private readonly UrlInterface $urlBuilder,
        private readonly AuthorRepositoryInterface $authorRepository,
        private readonly Config $config,
        private readonly Permalink $permalink,
        private readonly TimezoneInterface $localeDate
    ) {
    }

    /**
     * @return PostInterface[]
     */
    public function getPosts(): array
    {
        $limit = $this->config->getRecentPostsCount();

        return $this->posts ??= $limit > 0
            ? $this->postsProvider->recent((int) $this->storeManager->getStore()->getId(), $limit)
            : [];
    }

    /**
     * @return string[]
     */
    public function getIdentities(): array
    {
        return $this->postListIdentities($this->getPosts());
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
