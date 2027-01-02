<?php

declare(strict_types=1);

namespace MageOS\Blog\Controller\Adminhtml\Post\Version;

use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\Post\VersionLinker;

class Link extends AbstractVersion implements HttpPostActionInterface
{
    public function __construct(
        Context $context,
        PostRepositoryInterface $repository,
        StoreManagerInterface $storeManager,
        private readonly VersionLinker $versionLinker
    ) {
        parent::__construct($context, $repository, $storeManager);
    }

    protected function run(PostInterface $post, int $storeId): ResultInterface
    {
        $targetId = (int) $this->getRequest()->getParam('target_id');
        $this->versionLinker->link($post, $targetId, $storeId);
        $this->messageManager->addSuccessMessage((string) __('The posts are linked.'));

        return $this->edit($targetId);
    }
}
