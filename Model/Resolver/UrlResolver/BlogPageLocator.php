<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Resolver\UrlResolver;

use Magento\Store\Model\StoreManagerInterface;
use Magento\UrlRewrite\Model\UrlFinderInterface;
use Magento\UrlRewrite\Service\V1\Data\UrlRewrite;
use MageOS\Blog\Model\Url\UrlRewriteBuilder;

/**
 * Finds the url_rewrite rows of the blog home and search pages for the urlResolver and route plugins.
 *
 * These pages have no entity, so their rows carry entity id 0. Core refuses a served row like that
 * with GraphQlNoSuchEntityException, and answers a redirect to one without a type, so the plugins
 * answer these pages themselves.
 */
class BlogPageLocator
{
    /**
     * url_rewrite entity types of the blog pages that have no entity.
     */
    public const PAGE_TYPES = [UrlRewriteBuilder::ENTITY_TYPE_INDEX, UrlRewriteBuilder::ENTITY_TYPE_SEARCH];

    public function __construct(
        private readonly UrlFinderInterface $urlFinder,
        private readonly StoreManagerInterface $storeManager,
    ) {
    }

    /**
     * Same parsing as core's AbstractEntityUrl::parseUrl().
     *
     * @return array{string, string} request path and query string
     */
    public function parseUrl(string $url): array
    {
        // phpcs:ignore Magento2.Functions.DiscouragedFunction.Discouraged -- same parsing as core
        $parts = parse_url($url);
        if (!\is_array($parts)) {
            $parts = ['path' => $url];
        }
        $path = (string) ($parts['path'] ?? '');
        if ($path !== '/') {
            $path = ltrim($path, '/');
        }

        return [$path, (string) ($parts['query'] ?? '')];
    }

    /**
     * The blog home or search page row at $path on the caller's store view, if there is one.
     */
    public function findPage(string $path): ?UrlRewrite
    {
        $rewrite = $this->urlFinder->findOneByData([
            UrlRewrite::REQUEST_PATH => $path,
            UrlRewrite::STORE_ID => (int) $this->storeManager->getStore()->getId(),
        ]);

        return $rewrite !== null && \in_array($rewrite->getEntityType(), self::PAGE_TYPES, true)
            ? $rewrite
            : null;
    }

    /**
     * The blog page served at $url, a URL core refused for its entity id 0, with its relative URL.
     *
     * @return array{UrlRewrite, string}|null the page row and the path, with the query string kept
     */
    public function findServedPage(string $url): ?array
    {
        [$path, $query] = $this->parseUrl($url);
        $page = $this->findPage($path);
        if ($page === null || (int) $page->getRedirectType() !== 0) {
            return null;
        }

        return [$page, $query !== '' ? $path . '?' . $query : $path];
    }

    /**
     * The blog page a redirect result of core lands on, if it lands on one.
     *
     * @param array<string, mixed> $result
     */
    public function findRedirectTarget(array $result): ?UrlRewrite
    {
        $path = explode('?', (string) ($result['relative_url'] ?? ''), 2)[0];

        return (int) ($result['redirect_code'] ?? 0) !== 0 && $path !== '' ? $this->findPage($path) : null;
    }
}
