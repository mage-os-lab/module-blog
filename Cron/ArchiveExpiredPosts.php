<?php

declare(strict_types=1);

namespace MageOS\Blog\Cron;

use Magento\Framework\Api\SearchCriteriaBuilder;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\BlogPostStatus;
use MageOS\Blog\Model\EnabledStores;
use Psr\Log\LoggerInterface;

/**
 * Takes posts off the storefront when their unpublish date is reached.
 */
class ArchiveExpiredPosts
{
    public function __construct(
        private readonly PostRepositoryInterface $repository,
        private readonly SearchCriteriaBuilder $criteriaBuilder,
        private readonly EnabledStores $enabledStores,
        private readonly LoggerInterface $logger
    ) {
    }

    public function execute(): void
    {
        if (!$this->enabledStores->hasAny()) {
            return;
        }

        // Scheduled ones too: cron can be down for the whole time a post should have been online.
        $criteria = $this->criteriaBuilder
            ->addFilter(
                PostInterface::STATUS,
                [BlogPostStatus::Scheduled->value, BlogPostStatus::Published->value],
                'in'
            )
            ->addFilter(PostInterface::UNPUBLISH_DATE, gmdate('Y-m-d H:i:s'), 'lteq')
            ->create();

        foreach ($this->repository->getList($criteria)->getItems() as $item) {
            try {
                // The list does not load the links, and saving without them would delete them.
                $post = $this->repository->getById((int) $item->getPostId());
                $post->setStatus(BlogPostStatus::Archived->value);
                $this->repository->save($post);
            } catch (\Throwable $e) {
                $this->logger->warning('[MageOS_Blog] Archiving an expired post failed', [
                    'post_id' => $item->getPostId(),
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
