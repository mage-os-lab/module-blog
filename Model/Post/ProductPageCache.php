<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Post;

use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Indexer\CacheContextFactory;

/**
 * Clears the cached pages of products whose related posts changed.
 *
 * A product page carries its own blog tag, not the shared list tag: that one would clear
 * every product page of the shop each time a post is saved.
 */
class ProductPageCache
{
    public const CACHE_TAG = 'mageos_blog_product';

    public function __construct(
        private readonly CacheContextFactory $cacheContextFactory,
        private readonly ManagerInterface $eventManager,
    ) {
    }

    /**
     * @param int[] $productIds
     */
    public function clean(array $productIds): void
    {
        if ($productIds === []) {
            return;
        }

        $context = $this->cacheContextFactory->create();
        $context->registerEntities(self::CACHE_TAG, $productIds);
        $this->eventManager->dispatch('clean_cache_by_tags', ['object' => $context]);
    }
}
