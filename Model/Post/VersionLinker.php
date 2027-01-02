<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Post;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\PostRepositoryInterface;

/**
 * Links a post that already exists as the version of another one for a store view.
 */
class VersionLinker
{
    public function __construct(
        private readonly PostRepositoryInterface $repository,
        private readonly ResourceConnection $resource
    ) {
    }

    /**
     * Posts assigned to the store view by name, not the ones for all store views.
     *
     * @return array<int, string> Titles by post ID
     */
    public function getCandidates(PostInterface $post, int $storeId): array
    {
        $connection = $this->resource->getConnection();
        $titles = $connection->fetchPairs(
            $connection->select()
                ->from(['post' => $this->resource->getTableName('mageos_blog_post')], ['post_id', 'title'])
                ->join(
                    ['store' => $this->resource->getTableName('mageos_blog_post_store')],
                    'store.post_id = post.post_id',
                    []
                )
                ->where('store.store_id = ?', $storeId)
                ->where('post.post_id NOT IN (?)', [(int) $post->getPostId(), ...$post->getTranslationIds()])
                ->order(['post.title ASC', 'post.post_id ASC'])
        );

        return array_map('strval', $titles);
    }

    /**
     * Posts that are already linked to one of the two come along: the result is one group.
     *
     * @throws LocalizedException
     */
    public function link(PostInterface $post, int $targetId, int $storeId): void
    {
        if (!isset($this->getCandidates($post, $storeId)[$targetId])) {
            throw new LocalizedException(__('Choose a post that is assigned to this store view.'));
        }

        $target = $this->repository->getById($targetId);
        $target->setTranslationIds([
            (int) $post->getPostId(),
            ...$post->getTranslationIds(),
            ...$target->getTranslationIds(),
        ]);
        $this->repository->save($target);
    }
}
