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
use Magento\Ui\Component\MassAction\Filter;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\ResourceModel\Post\CollectionFactory;

/**
 * Changes one thing on all posts that are selected in the grid.
 */
abstract class AbstractMassChange extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'MageOS_Blog::post';

    public function __construct(
        Context $context,
        private readonly Filter $filter,
        private readonly CollectionFactory $collectionFactory,
        private readonly PostRepositoryInterface $repository
    ) {
        parent::__construct($context);
    }

    public function execute(): ResultInterface
    {
        try {
            $this->prepare();
            $changed = 0;
            foreach ($this->filter->getCollection($this->collectionFactory->create())->getAllIds() as $postId) {
                $changed += $this->changePost((int) $postId);
            }
            $this->messageManager->addSuccessMessage((string) __('%1 post(s) changed.', $changed));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }

        /** @var Redirect $result */
        $result = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        return $result->setPath('*/*/');
    }

    /**
     * Checks the chosen category or author.
     *
     * @throws LocalizedException
     */
    abstract protected function prepare(): void;

    /**
     * @return bool False when the post is like that already.
     */
    abstract protected function change(PostInterface $post): bool;

    /**
     * One post that cannot be saved does not stop the others.
     */
    private function changePost(int $postId): int
    {
        try {
            $post = $this->repository->getById($postId);
            if (!$this->change($post)) {
                return 0;
            }
            $this->repository->save($post);

            return 1;
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage((string) __('[Post ID: %1] %2', $postId, $e->getMessage()));

            return 0;
        }
    }
}
