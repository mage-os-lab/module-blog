<?php

declare(strict_types=1);

namespace MageOS\Blog\Controller\Adminhtml\Post\Version;

use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\Post\VersionCreator;

class Create extends AbstractVersion implements HttpPostActionInterface
{
    public function __construct(
        Context $context,
        PostRepositoryInterface $repository,
        StoreManagerInterface $storeManager,
        private readonly VersionCreator $versionCreator
    ) {
        parent::__construct($context, $repository, $storeManager);
    }

    protected function run(PostInterface $post, int $storeId): ResultInterface
    {
        $version = $this->versionCreator->create($post, $storeId);
        $this->messageManager->addSuccessMessage((string) __(
            'This is the draft for %1. Nothing changes on the storefront until you publish it.',
            $this->storeManager->getStore($storeId)->getName()
        ));

        return $this->edit((int) $version->getPostId());
    }
}
