<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Post;

use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Model\BlogPostStatus;

/**
 * Decides which store views move from a post to a more specific translation of it.
 *
 * Without this, a post for all store views and its Italian translation would both be listed in Italy.
 * Only published posts count: a store view keeps the shared post until its own version is ready.
 */
class StoreHandover
{
    public function __construct(private readonly StoreManagerInterface $storeManager)
    {
    }

    /**
     * @param PostInterface[] $posts The posts of one translation group.
     * @return array<int, array<int, int>> By ID of the post that gives store views away: the ID of the
     *                                     new post by store ID. A post never loses its last store view.
     */
    public function resolve(array $posts): array
    {
        $published = [];
        foreach ($posts as $post) {
            if ($post->getStatus() === BlogPostStatus::Published->value) {
                $published[(int) $post->getPostId()] = $this->isForAll($post) ? [] : $post->getStoreIds();
            }
        }
        // The most specific post first, so it gets the store view. Ascending IDs keep equal ones stable.
        ksort($published);
        uasort($published, fn (array $a, array $b): int => $this->breadth($a) <=> $this->breadth($b));

        $moves = [];
        foreach ($published as $postId => $storeIds) {
            $taken = [];
            foreach ($storeIds ?: $this->allStoreIds() as $storeId) {
                foreach ($published as $otherId => $otherStoreIds) {
                    if ($this->breadth($otherStoreIds) < $this->breadth($storeIds)
                        && \in_array($storeId, $otherStoreIds, true)
                    ) {
                        $taken[$storeId] = $otherId;
                        break;
                    }
                }
            }
            if ($taken !== [] && $this->remaining($storeIds, array_keys($taken)) !== []) {
                $moves[$postId] = $taken;
            }
        }

        return $moves;
    }

    /**
     * The store views of a post without the given ones. "All Store Views" becomes a list.
     *
     * @param int[] $storeIds
     * @param int[] $takenIds
     * @return int[]
     */
    public function remaining(array $storeIds, array $takenIds): array
    {
        $current = $storeIds === [] || \in_array(0, $storeIds, true) ? $this->allStoreIds() : $storeIds;

        return array_values(array_diff($current, $takenIds));
    }

    private function isForAll(PostInterface $post): bool
    {
        return $post->getStoreIds() === [] || \in_array(0, $post->getStoreIds(), true);
    }

    /**
     * @param int[] $storeIds
     */
    private function breadth(array $storeIds): int
    {
        return $storeIds === [] ? PHP_INT_MAX : \count($storeIds);
    }

    /**
     * @return int[]
     */
    private function allStoreIds(): array
    {
        $ids = [];
        foreach ($this->storeManager->getStores() as $store) {
            $ids[] = (int) $store->getId();
        }
        sort($ids);

        return $ids;
    }
}
