<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\StoreSwitcher;

use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreSwitcherInterface;
use Magento\UrlRewrite\Model\UrlFinderInterface;
use Magento\UrlRewrite\Service\V1\Data\UrlRewrite;
use MageOS\Blog\Model\Post\Translations;
use MageOS\Blog\Model\Url\UrlRewriteBuilder;

/**
 * Opens the translation of a post when the visitor changes the store view.
 *
 * Runs before Magento's own URL rewrite switcher, which sends the visitor to the home page when the
 * post itself is not on the other store view.
 */
class PostTranslation implements StoreSwitcherInterface
{
    public function __construct(
        private readonly UrlFinderInterface $urlFinder,
        private readonly Translations $translations,
    ) {
    }

    public function switch(StoreInterface $fromStore, StoreInterface $targetStore, string $redirectUrl): string
    {
        $rewrite = $this->urlFinder->findOneByData([
            UrlRewrite::REQUEST_PATH => $this->path($redirectUrl, $targetStore),
            UrlRewrite::STORE_ID => (int) $fromStore->getId(),
            UrlRewrite::ENTITY_TYPE => UrlRewriteBuilder::ENTITY_TYPE_POST,
        ]);
        if ($rewrite === null) {
            return $redirectUrl;
        }

        $targetStoreId = (int) $targetStore->getId();
        $post = $this->translations->getByStore((int) $rewrite->getEntityId())[$targetStoreId] ?? null;

        return $post === null ? $redirectUrl : $this->translations->getUrl($post, $targetStoreId);
    }

    /**
     * The path without the folder and the store code of the shop. The URL to redirect to is already on the
     * target store view, so its base URL is the one to compare with.
     */
    private function path(string $url, StoreInterface $targetStore): string
    {
        $path = $this->urlPath($url);
        $basePath = $targetStore instanceof Store ? $this->urlPath($targetStore->getBaseUrl()) : '';

        return $basePath !== '' && str_starts_with($path, $basePath) ? substr($path, \strlen($basePath)) : $path;
    }

    private function urlPath(string $url): string
    {
        return ltrim((string) preg_replace('~^https?://[^/?#]*|[?#].*$~i', '', $url), '/');
    }
}
