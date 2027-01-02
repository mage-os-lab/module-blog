<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Sitemap\ItemProvider;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Model\AbstractModel;
use Magento\Sitemap\Model\ItemProvider\ItemProviderInterface;
use Magento\Sitemap\Model\SitemapItemInterfaceFactory;
use MageOS\Blog\Api\AuthorRepositoryInterface;
use MageOS\Blog\Api\Data\AuthorInterface;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\Url\Permalink;

class Author implements ItemProviderInterface
{
    private const ENTITY_SLUG = 'author';

    public function __construct(
        private readonly AuthorRepositoryInterface $repository,
        private readonly SearchCriteriaBuilder $criteriaBuilder,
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
        // Author pages answer 404 while show_author is off.
        if (!$this->config->isEnabled($storeId)
            || !$this->config->isShowAuthor($storeId)
            || !$this->config->isSitemapEntityEnabled(self::ENTITY_SLUG, $storeId)
        ) {
            return [];
        }

        $criteria = $this->criteriaBuilder
            ->addFilter(AuthorInterface::IS_ACTIVE, 1)
            ->create();

        $frequency = $this->config->getSitemapEntityFrequency(self::ENTITY_SLUG, $storeId) ?: 'weekly';
        $priority = $this->config->getSitemapEntityPriority(self::ENTITY_SLUG, $storeId) ?: '0.3';

        $items = [];
        foreach ($this->repository->getList($criteria)->getItems() as $author) {
            $slug = (string) $author->getSlug();
            if ($slug === '') {
                continue;
            }
            $items[] = $this->sitemapItemFactory->create([
                'url' => $this->permalink->getAuthorPath($slug, $storeId),
                'priority' => $priority,
                'changeFrequency' => $frequency,
                'updatedAt' => $author instanceof AbstractModel ? (string) $author->getData('update_time') : '',
                'images' => null,
            ]);
        }

        return $items;
    }
}
