<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Post;

use Magento\Framework\Exception\LocalizedException;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\UrlKeyGeneratorInterface;
use MageOS\Blog\Model\BlogPostStatus;
use MageOS\Blog\Model\Post;

/**
 * Makes an unsaved draft from a post, with its own URL key.
 */
class Copier
{
    private const NOT_COPIED = [
        PostInterface::POST_ID,
        PostInterface::URL_KEY,
        PostInterface::STATUS,
        PostInterface::PUBLISH_DATE,
        PostInterface::UNPUBLISH_DATE,
        'views_count',
        'creation_time',
        'update_time',
    ];

    public function __construct(
        private readonly PostInterfaceFactory $postFactory,
        private readonly UrlKeyGeneratorInterface $urlKeyGenerator
    ) {
    }

    /**
     * @throws LocalizedException
     */
    public function copy(PostInterface $source): PostInterface
    {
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

        return $copy;
    }
}
