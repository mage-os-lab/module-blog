<?php

declare(strict_types=1);

namespace MageOS\Blog\ViewModel\Post;

use Magento\Framework\Registry;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Controller\Post\View as PostViewController;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\Post\Translations;

/**
 * The hreflang links of a post and its translations.
 */
class Hreflang implements ArgumentInterface
{
    private const DEFAULT_CODE = 'x-default';

    public function __construct(
        private readonly Registry $registry,
        private readonly StoreManagerInterface $storeManager,
        private readonly Translations $translations,
        private readonly Config $config,
    ) {
    }

    /**
     * Search engines ignore links that do not point back, so a page prints them only when it is itself
     * one of the pages in the list.
     *
     * @return array<string, string> URLs by language code
     */
    public function getLinks(): array
    {
        $post = $this->registry->registry(PostViewController::REGISTRY_KEY);
        if (!$post instanceof PostInterface) {
            return [];
        }

        $posts = $this->translations->getByStore((int) $post->getPostId());
        $stores = $this->storesByCode(array_keys($posts));
        $storeId = (int) $this->storeManager->getStore()->getId();
        if (\count($stores) < 2
            || !\in_array($storeId, $stores, true)
            || $posts[$storeId]->getPostId() !== $post->getPostId()
        ) {
            return [];
        }

        $defaultId = (int) $this->storeManager->getDefaultStoreView()?->getId();
        if (isset($posts[$defaultId])) {
            $stores[self::DEFAULT_CODE] = $defaultId;
        }

        return array_map(
            fn (int $id): string => $this->translations->getUrl($posts[$id], $id),
            $stores
        );
    }

    /**
     * Two store views with the same locale share a code. The first one gets it, on every page of the group.
     *
     * @param int[] $storeIds
     * @return array<string, int>
     */
    private function storesByCode(array $storeIds): array
    {
        $stores = [];
        foreach ($storeIds as $storeId) {
            $code = str_replace('_', '-', $this->config->getLocale($storeId));
            if ($code !== '') {
                $stores[$code] ??= $storeId;
            }
        }

        return $stores;
    }
}
