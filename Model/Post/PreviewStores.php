<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Post;

use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\StoreVisibility;

/**
 * Store views on which a post can be previewed: active, with the blog enabled, and assigned to the post.
 */
class PreviewStores
{
    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly Config $config,
        private readonly StoreVisibility $storeVisibility
    ) {
    }

    /**
     * @return array<int, StoreInterface> Store views by ID, the default one first.
     */
    public function forPost(PostInterface $post): array
    {
        $stores = [];
        foreach ($this->storeManager->getStores() as $store) {
            $storeId = (int) $store->getId();
            if ((bool) $store->getIsActive()
                && $this->config->isEnabled($storeId)
                && $this->storeVisibility->isVisible($post->getStoreIds(), $storeId)
            ) {
                $stores[$storeId] = $store;
            }
        }

        $defaultId = (int) $this->storeManager->getDefaultStoreView()?->getId();

        return isset($stores[$defaultId]) ? [$defaultId => $stores[$defaultId]] + $stores : $stores;
    }
}
