<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Post;

use Magento\Framework\Exception\NoSuchEntityException;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\StoreVisibility;

/**
 * A post and its translations as the admin sees them: one version per store view, whatever its status.
 */
class StoreVersions
{
    /**
     * @var array<int, PostInterface[]>
     */
    private array $groups = [];

    public function __construct(
        private readonly PostRepositoryInterface $repository,
        private readonly StoreVisibility $storeVisibility
    ) {
    }

    /**
     * The most specific post of the group for the store view, so a draft made for it comes before a shared post.
     */
    public function getForStore(PostInterface $post, int $storeId): ?PostInterface
    {
        $match = null;
        foreach ($this->getGroup($post) as $candidate) {
            if ($this->storeVisibility->isVisible($candidate->getStoreIds(), $storeId)
                && ($match === null || $this->breadth($candidate) < $this->breadth($match))
            ) {
                $match = $candidate;
            }
        }

        return $match;
    }

    /**
     * Whether other store views use the post too.
     */
    public function isShared(PostInterface $post): bool
    {
        return $this->breadth($post) > 1;
    }

    /**
     * @return PostInterface[] The post itself first.
     */
    public function getGroup(PostInterface $post): array
    {
        $postId = (int) $post->getPostId();
        if (isset($this->groups[$postId])) {
            return $this->groups[$postId];
        }

        $group = [$post];
        foreach ($post->getTranslationIds() as $translationId) {
            try {
                $group[] = $this->repository->getById($translationId);
            } catch (NoSuchEntityException) {
                // Deleted by somebody else in the meantime.
                continue;
            }
        }

        return $this->groups[$postId] = $group;
    }

    private function breadth(PostInterface $post): int
    {
        $storeIds = $post->getStoreIds();

        return $storeIds === [] || \in_array(0, $storeIds, true) ? PHP_INT_MAX : \count($storeIds);
    }
}
