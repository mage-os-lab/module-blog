<?php

declare(strict_types=1);

namespace MageOS\Blog\Controller\Adminhtml\Post\Version;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\PostRepositoryInterface;

/**
 * Loads the post and the store view that every version action needs.
 */
abstract class AbstractVersion extends Action
{
    public const ADMIN_RESOURCE = 'MageOS_Blog::post';

    public function __construct(
        Context $context,
        private readonly PostRepositoryInterface $repository,
        protected readonly StoreManagerInterface $storeManager
    ) {
        parent::__construct($context);
    }

    public function execute(): ResultInterface
    {
        $postId = (int) $this->getRequest()->getParam('post_id');
        $storeId = (int) $this->getRequest()->getParam('store');

        try {
            $post = $this->repository->getById($postId);
        } catch (NoSuchEntityException) {
            $this->messageManager->addErrorMessage((string) __('This post no longer exists.'));
            return $this->redirect('mageos_blog/post/index');
        }

        if ($storeId <= 0) {
            return $this->edit($postId);
        }

        try {
            $this->storeManager->getStore($storeId);
            return $this->run($post, $storeId);
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->messageManager->addExceptionMessage($e, (string) __('Could not save post: %1', $e->getMessage()));
        }

        return $this->edit($postId);
    }

    /**
     * @throws \Exception
     */
    abstract protected function run(PostInterface $post, int $storeId): ResultInterface;

    protected function edit(int $postId): Redirect
    {
        return $this->redirect('mageos_blog/post/edit', ['post_id' => $postId]);
    }

    /**
     * @param array<string, int> $params
     */
    private function redirect(string $path, array $params = []): Redirect
    {
        /** @var Redirect $redirect */
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        return $redirect->setPath($path, $params);
    }
}
