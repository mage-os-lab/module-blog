<?php

declare(strict_types=1);

namespace MageOS\Blog\Controller\Adminhtml\Post\Version;

use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Page;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Registry;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\Post\StoreVersions;

/**
 * Opens the version of the chosen store view, or shows the choices when it has none of its own.
 */
class Show extends AbstractVersion implements HttpGetActionInterface
{
    public function __construct(
        Context $context,
        PostRepositoryInterface $repository,
        StoreManagerInterface $storeManager,
        private readonly StoreVersions $storeVersions,
        private readonly Registry $registry
    ) {
        parent::__construct($context, $repository, $storeManager);
    }

    protected function run(PostInterface $post, int $storeId): ResultInterface
    {
        $version = $this->storeVersions->getForStore($post, $storeId);
        if ($version !== null && !$this->storeVersions->isShared($version)) {
            return $this->edit((int) $version->getPostId());
        }

        $this->registry->register('mageos_blog_post', $post);
        /** @var Page $page */
        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->setActiveMenu('MageOS_Blog::post');
        $page->getConfig()->getTitle()->prepend($post->getTitle());

        return $page;
    }
}
