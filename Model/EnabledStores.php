<?php

declare(strict_types=1);

namespace MageOS\Blog\Model;

use Magento\Store\Model\StoreManagerInterface;

/**
 * For code that runs outside a store view, such as cron: the blog can be on for some store views only.
 */
class EnabledStores
{
    public function __construct(
        private readonly Config $config,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    public function hasAny(): bool
    {
        foreach ($this->storeManager->getStores() as $store) {
            if ($this->config->isEnabled((int) $store->getId())) {
                return true;
            }
        }

        return false;
    }
}
