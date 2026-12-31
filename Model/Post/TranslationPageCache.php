<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Post;

use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Indexer\CacheContextFactory;
use MageOS\Blog\Model\Post;

/**
 * Clears the cached pages of posts whose translations changed.
 *
 * Saving a post clears the pages that already know it. A post that was just linked does not yet.
 */
class TranslationPageCache
{
    public function __construct(
        private readonly CacheContextFactory $cacheContextFactory,
        private readonly ManagerInterface $eventManager,
    ) {
    }

    /**
     * @param int[] $postIds
     */
    public function clean(array $postIds): void
    {
        $context = $this->cacheContextFactory->create();
        $context->registerEntities(Post::CACHE_TAG, $postIds);
        $this->eventManager->dispatch('clean_cache_by_tags', ['object' => $context]);
    }
}
