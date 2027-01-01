<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Post;

use Magento\Framework\Exception\LocalizedException;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\PostRepositoryInterface;

/**
 * Copies a post as a linked draft for one store view.
 */
class VersionCreator
{
    public function __construct(
        private readonly PostRepositoryInterface $repository,
        private readonly StoreVersions $storeVersions,
        private readonly Copier $copier
    ) {
    }

    /**
     * Copies the post the store view uses now, or the given one when it uses none.
     *
     * @throws LocalizedException
     */
    public function create(PostInterface $post, int $storeId): PostInterface
    {
        $current = $this->storeVersions->getForStore($post, $storeId);
        if ($current !== null && !$this->storeVersions->isShared($current)) {
            throw new LocalizedException(__('This store view already has its own version of the post.'));
        }

        $source = $current ?? $post;
        $copy = $this->copier->copy($source);
        $copy->setStoreIds([$storeId]);
        $copy->setTranslationIds([(int) $source->getPostId(), ...$source->getTranslationIds()]);

        return $this->repository->save($copy);
    }
}
