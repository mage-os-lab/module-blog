<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Resolver\UrlResolver;

use Magento\Store\Model\StoreManagerInterface;
use Magento\UrlRewrite\Model\UrlFinderInterface;
use Magento\UrlRewrite\Service\V1\Data\UrlRewrite;
use MageOS\Blog\Model\Url\Permalink;
use MageOS\Blog\Model\Url\UrlRewriteBuilder;

/**
 * Finds the blog home, search and archive pages for the urlResolver and route plugins.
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
    public const PAGE_TYPES = [
        UrlRewriteBuilder::ENTITY_TYPE_INDEX,
        UrlRewriteBuilder::ENTITY_TYPE_SEARCH,
        UrlRewriteBuilder::ENTITY_TYPE_ARCHIVE,
    ];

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
    private function parseUrl(string $url): array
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

    private function findRewrite(string $path): ?UrlRewrite
    {
        return $this->urlFinder->findOneByData([
            UrlRewrite::REQUEST_PATH => $path,
            UrlRewrite::STORE_ID => (int) $this->storeManager->getStore()->getId(),
        ]);
    }

    /**
     * Before the first permalink rebuild the standard router serves these paths directly.
     * Only fall back on a core miss, and never take over a path owned by another rewrite.
     *
     * @return array{string, string}|null entity type and relative URL
     */
    public function findNativePage(string $url): ?array
    {
        [$path, $query] = $this->parseUrl($url);
        $path = rtrim($path, '/');
        $type = match ($path) {
            Permalink::ROUTE => UrlRewriteBuilder::ENTITY_TYPE_INDEX,
            Permalink::ROUTE . '/' . Permalink::SEGMENT_SEARCH => UrlRewriteBuilder::ENTITY_TYPE_SEARCH,
            Permalink::ROUTE . '/' . Permalink::SEGMENT_ARCHIVE => UrlRewriteBuilder::ENTITY_TYPE_ARCHIVE,
            default => null,
        };
        if ($type === null || $this->findRewrite($path) !== null) {
            return null;
        }

        return [$type, $query !== '' ? $path . '?' . $query : $path];
    }

    private function findPage(string $path): ?UrlRewrite
    {
        $rewrite = $this->findRewrite($path);

        return $rewrite !== null && \in_array($rewrite->getEntityType(), self::PAGE_TYPES, true)
            ? $rewrite
            : null;
    }

    /**
     * The blog page served at $url, a URL core refused for its entity id 0, with its relative URL.
     *
     * @return array{string, string}|null entity type and relative URL
     */
    public function findServedPage(string $url): ?array
    {
        [$path, $query] = $this->parseUrl($url);
        $page = $this->findPage($path);
        if ($page === null || (int) $page->getRedirectType() !== 0) {
            return null;
        }

        return [(string) $page->getEntityType(), $query !== '' ? $path . '?' . $query : $path];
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
