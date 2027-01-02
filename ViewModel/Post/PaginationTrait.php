<?php

declare(strict_types=1);

namespace MageOS\Blog\ViewModel\Post;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\UrlInterface;
use MageOS\Blog\Model\Config;

/**
 * Pagination for the category, tag and author listings.
 */
trait PaginationTrait
{
    private ?int $cachedTotal = null;

    abstract private function request(): RequestInterface;

    abstract private function config(): Config;

    abstract private function urlBuilder(): UrlInterface;

    abstract private function countPosts(): int;

    abstract private function listingPath(): string;

    public function getTotalCount(): int
    {
        return $this->cachedTotal ??= $this->countPosts();
    }

    public function getCurrentPage(): int
    {
        return max(1, (int) $this->request()->getParam('p', 1));
    }

    public function getPageSize(): int
    {
        $size = $this->config()->getPostsPerPage();

        return $size > 0 ? $size : 10;
    }

    public function getTotalPages(): int
    {
        return (int) ceil($this->getTotalCount() / $this->getPageSize());
    }

    public function getPageUrl(int $page): string
    {
        $params = ['_direct' => $this->listingPath()];
        if ($page > 1) {
            $params['_query'] = ['p' => $page];
        }

        return $this->urlBuilder()->getUrl('', $params);
    }
}
