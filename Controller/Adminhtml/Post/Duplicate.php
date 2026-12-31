<?php

declare(strict_types=1);

namespace MageOS\Blog\Controller\Adminhtml\Post;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\Post\Copier;

/**
 * Saves a copy of a post as a draft and opens it.
 */
class Duplicate extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'MageOS_Blog::post';

    public function __construct(
        Context $context,
        private readonly PostRepositoryInterface $repository,
        private readonly Copier $copier
    ) {
        parent::__construct($context);
    }

    public function execute(): ResultInterface
    {
        /** @var Redirect $result */
        $result = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        try {
            $copy = $this->copier->copy($this->repository->getById((int) $this->getRequest()->getParam('post_id')));
            // A new post, not a translation of the first one, and not at the top of the lists either.
            $copy->setTranslationIds([])->setIsFeatured(false);
            $copyId = (int) $this->repository->save($copy)->getPostId();
            $this->messageManager->addSuccessMessage((string) __('This is the copy. It is a draft.'));

            return $result->setPath('*/*/edit', ['post_id' => $copyId]);
        } catch (NoSuchEntityException) {
            $this->messageManager->addErrorMessage((string) __('This post no longer exists.'));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }

        return $result->setPath('*/*/');
    }
}
