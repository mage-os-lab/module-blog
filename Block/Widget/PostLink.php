<?php

declare(strict_types=1);

namespace MageOS\Blog\Block\Widget;

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Element\Template;
use Magento\Widget\Block\BlockInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Block\BlogCacheIdentities;
use MageOS\Blog\Model\BlogPostStatus;
use MageOS\Blog\Model\Post;
use MageOS\Blog\Model\StoreVisibility;
use MageOS\Blog\Model\Url\Permalink;

class PostLink extends Template implements BlockInterface, IdentityInterface
{
    use BlogCacheIdentities;

    protected $_template = 'MageOS_Blog::widget/post-link.phtml';

    /**
     * The tag is there even when nothing is shown: the page has to change once the post is visible.
     *
     * @return string[]
     */
    public function getIdentities(): array
    {
        return $this->entityIdentity(Post::CACHE_TAG, (int) $this->getData('post_id'));
    }

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        Template\Context $context,
        private readonly PostRepositoryInterface $repository,
        private readonly Permalink $permalink,
        private readonly StoreVisibility $storeVisibility,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getPost(): ?PostInterface
    {
        $postId = (int) $this->getData('post_id');
        if ($postId <= 0) {
            return null;
        }
        try {
            $post = $this->repository->getById($postId);
        } catch (NoSuchEntityException) {
            return null;
        }
        $storeId = (int) $this->_storeManager->getStore()->getId();

        return $post->getStatus() === BlogPostStatus::Published->value
            && $this->storeVisibility->isVisible($post->getStoreIds(), $storeId)
            ? $post
            : null;
    }

    public function getPostUrl(PostInterface $post): string
    {
        return $this->_urlBuilder->getUrl(
            '',
            ['_direct' => $this->permalink->getPostPath($post->getUrlKey())]
        );
    }

    public function getLabel(PostInterface $post): string
    {
        $label = trim((string) $this->getData('label'));
        return $label !== '' ? $label : (string) $post->getTitle();
    }
}
