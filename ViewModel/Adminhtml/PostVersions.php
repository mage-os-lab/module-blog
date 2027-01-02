<?php

declare(strict_types=1);

namespace MageOS\Blog\ViewModel\Adminhtml;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Model\BlogPostStatus;
use MageOS\Blog\Model\Post\StoreVersions;
use MageOS\Blog\Model\Post\VersionLinker;

/**
 * The versions of the post that is open in the admin, for the store view switcher and its choices.
 */
class PostVersions implements ArgumentInterface
{
    public function __construct(
        private readonly Registry $registry,
        private readonly RequestInterface $request,
        private readonly StoreManagerInterface $storeManager,
        private readonly StoreVersions $storeVersions,
        private readonly VersionLinker $versionLinker
    ) {
    }

    /**
     * Null for a new post.
     */
    public function getPost(): ?PostInterface
    {
        $post = $this->registry->registry('mageos_blog_post');

        return $post instanceof PostInterface && (int) $post->getPostId() > 0 ? $post : null;
    }

    /**
     * The chosen store view, or the only one of the post. 0 when the post is shared.
     */
    public function getStoreId(): int
    {
        $storeId = (int) $this->request->getParam('store');
        $post = $this->getPost();
        if ($storeId > 0 || $post === null || $this->storeVersions->isShared($post)) {
            return $storeId;
        }

        return $post->getStoreIds()[0];
    }

    /**
     * What the store view uses now.
     */
    public function getVersion(int $storeId): ?PostInterface
    {
        $post = $this->getPost();

        return $post === null ? null : $this->storeVersions->getForStore($post, $storeId);
    }

    /**
     * @return string own, shared or missing
     */
    public function getState(int $storeId): string
    {
        $version = $this->getVersion($storeId);
        if ($version === null) {
            return 'missing';
        }

        return $this->storeVersions->isShared($version) ? 'shared' : 'own';
    }

    public function getStateLabel(int $storeId): string
    {
        $version = $this->getVersion($storeId);
        if ($version === null) {
            return (string) __('Not available');
        }

        $label = $this->storeVersions->isShared($version)
            ? __('Shared: %1', $version->getTitle())
            : __('Own version');
        $status = BlogPostStatus::tryFrom($version->getStatus());

        return $status === null || $status === BlogPostStatus::Published
            ? (string) $label
            : \sprintf('%s (%s)', $label, __($status->name));
    }

    /**
     * The store views of the open post, for the button of the switcher.
     */
    public function getSelectionLabel(): string
    {
        $storeId = $this->getStoreId();
        if ($storeId > 0) {
            return $this->getStoreName($storeId);
        }

        $storeIds = $this->getPost()?->getStoreIds() ?? [];

        return $storeIds === [] || \in_array(0, $storeIds, true)
            ? (string) __('All Store Views')
            : (string) __('%1 store views', \count($storeIds));
    }

    public function getStoreName(int $storeId): string
    {
        return (string) $this->storeManager->getStore($storeId)->getName();
    }

    /**
     * Existing posts that can be linked for the chosen store view.
     *
     * @return array<int, string> Titles by post ID
     */
    public function getLinkCandidates(): array
    {
        $post = $this->getPost();

        return $post === null ? [] : $this->versionLinker->getCandidates($post, $this->getStoreId());
    }
}
