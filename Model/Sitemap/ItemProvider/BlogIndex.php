<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Sitemap\ItemProvider;

use Magento\Sitemap\Model\ItemProvider\ItemProviderInterface;
use Magento\Sitemap\Model\SitemapItemInterfaceFactory;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\Url\Permalink;

class BlogIndex implements ItemProviderInterface
{
    private const ENTITY_SLUG = 'index';

    public function __construct(
        private readonly SitemapItemInterfaceFactory $sitemapItemFactory,
        private readonly Config $config,
        private readonly Permalink $permalink
    ) {
    }

    /**
     * @param int $storeId
     * @return \Magento\Sitemap\Model\SitemapItemInterface[]
     */
    public function getItems($storeId): array
    {
        $storeId = (int) $storeId;
        if (!$this->config->isEnabled($storeId)
            || !$this->config->isSitemapEntityEnabled(self::ENTITY_SLUG, $storeId)
        ) {
            return [];
        }

        return [
            $this->sitemapItemFactory->create([
                'url' => $this->permalink->getIndexPath($storeId),
                'priority' => $this->config->getSitemapEntityPriority(self::ENTITY_SLUG, $storeId) ?: '0.5',
                'changeFrequency' => $this->config->getSitemapEntityFrequency(self::ENTITY_SLUG, $storeId) ?: 'daily',
                'updatedAt' => '',
                'images' => null,
            ]),
        ];
    }
}
