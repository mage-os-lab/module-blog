<?php

declare(strict_types=1);

namespace MageOS\Blog\Controller\Adminhtml\Post;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\Post\PreviewLink;
use MageOS\Blog\Model\Post\PreviewStores;

/**
 * Makes the preview link when the button is clicked, so its lifetime does not start with the form.
 */
class Preview extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'MageOS_Blog::post';

    public function __construct(
        Context $context,
        private readonly PostRepositoryInterface $repository,
        private readonly PreviewStores $previewStores,
        private readonly PreviewLink $previewLink
    ) {
        parent::__construct($context);
    }

    public function execute(): ResultInterface
    {
        /** @var Redirect $redirect */
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        $postId = (int) $this->getRequest()->getParam('post_id');

        try {
            $stores = $this->previewStores->forPost($this->repository->getById($postId));
        } catch (NoSuchEntityException) {
            $this->messageManager->addErrorMessage((string) __('This post no longer exists.'));
            return $redirect->setPath('*/*/');
        }

        $store = $stores[(int) $this->getRequest()->getParam('store_id')] ?? null;
        if ($store === null) {
            $this->messageManager->addErrorMessage(
                (string) __('This post cannot be previewed on that store view.')
            );
            return $redirect->setPath('*/*/edit', ['post_id' => $postId]);
        }

        return $redirect->setUrl($this->previewLink->create($postId, $store));
    }
}
