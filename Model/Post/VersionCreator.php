<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Post;

use Magento\Framework\Exception\LocalizedException;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Api\UrlKeyGeneratorInterface;
use MageOS\Blog\Model\BlogPostStatus;
use MageOS\Blog\Model\Post;

/**
 * Copies a post as a linked draft for one store view.
 */
class VersionCreator
{
    private const NOT_COPIED = [
        PostInterface::POST_ID,
        PostInterface::URL_KEY,
        PostInterface::STATUS,
        PostInterface::PUBLISH_DATE,
        'views_count',
        'creation_time',
        'update_time',
    ];

    public function __construct(
        private readonly PostRepositoryInterface $repository,
        private readonly PostInterfaceFactory $postFactory,
        private readonly StoreVersions $storeVersions,
        private readonly UrlKeyGeneratorInterface $urlKeyGenerator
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
        $copy = $this->postFactory->create();
        if (!$source instanceof Post || !$copy instanceof Post) {
            throw new LocalizedException(__('Unsupported post entity: %1', $source::class));
        }

        // The raw data: the getters of the content return it with its directives already rendered.
        $copy->setData(array_diff_key($source->getData(), array_flip(self::NOT_COPIED)));
        $copy->setUrlKey(
            $this->urlKeyGenerator->generate($source->getUrlKey(), UrlKeyGeneratorInterface::ENTITY_POST)
        );
        $copy->setStatus(BlogPostStatus::Draft->value);
        $copy->setStoreIds([$storeId]);
        $copy->setTranslationIds([(int) $source->getPostId(), ...$source->getTranslationIds()]);

        return $this->repository->save($copy);
    }
}
