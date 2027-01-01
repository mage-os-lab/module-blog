<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Menu;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Indexer\CacheContextFactory;

/**
 * Clears the cached main menu, and with it every page, when a category in it changes.
 *
 * The menu has its own tag, not the shared list tag: that one would clear the whole shop each time any blog
 * category is saved.
 */
class MenuCache
{
    public const CACHE_TAG = 'mageos_blog_menu';

    public function __construct(
        private readonly CacheInterface $cache,
        private readonly CacheContextFactory $cacheContextFactory,
        private readonly ManagerInterface $eventManager
    ) {
    }

    public function clean(): void
    {
        // The menu block has a cache of its own, apart from the page cache.
        $this->cache->clean([self::CACHE_TAG]);

        $context = $this->cacheContextFactory->create();
        $context->registerTags([self::CACHE_TAG]);
        $this->eventManager->dispatch('clean_cache_by_tags', ['object' => $context]);
    }
}
