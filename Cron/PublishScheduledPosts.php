<?php

declare(strict_types=1);

namespace MageOS\Blog\Cron;

use Magento\Framework\Api\SearchCriteriaBuilder;
use MageOS\Blog\Api\PostManagementInterface;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\BlogPostStatus;
use MageOS\Blog\Model\EnabledStores;
use MageOS\Blog\Model\Post\UnpublishDate;
use Psr\Log\LoggerInterface;

class PublishScheduledPosts
{
    public function __construct(
        private readonly PostRepositoryInterface $repository,
        private readonly PostManagementInterface $management,
        private readonly SearchCriteriaBuilder $criteriaBuilder,
        private readonly EnabledStores $enabledStores,
        private readonly LoggerInterface $logger,
        private readonly UnpublishDate $unpublishDate
    ) {
    }

    public function execute(): void
    {
        if (!$this->enabledStores->hasAny()) {
            return;
        }

        $now = gmdate('Y-m-d H:i:s');
        $criteria = $this->criteriaBuilder
            ->addFilter('status', BlogPostStatus::Scheduled->value)
            ->addFilter('publish_date', $now, 'lteq')
            ->create();

        $results = $this->repository->getList($criteria);
        foreach ($results->getItems() as $post) {
            try {
                if ($this->unpublishDate->isReached($post->getUnpublishDate())) {
                    continue; // Its time online is already over: it is archived instead.
                }
                $this->management->publish((int) $post->getPostId());
            } catch (\Throwable $e) {
                $this->logger->warning('[MageOS_Blog] Scheduled publish failed', [
                    'post_id' => $post->getPostId(),
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
