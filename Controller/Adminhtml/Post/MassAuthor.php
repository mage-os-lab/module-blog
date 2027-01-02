<?php

declare(strict_types=1);

namespace MageOS\Blog\Controller\Adminhtml\Post;

use Magento\Backend\App\Action\Context;
use Magento\Ui\Component\MassAction\Filter;
use MageOS\Blog\Api\AuthorRepositoryInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\ResourceModel\Post\CollectionFactory;

/**
 * Gives the selected posts the chosen author.
 */
class MassAuthor extends AbstractMassChange
{
    private int $authorId = 0;

    public function __construct(
        Context $context,
        Filter $filter,
        CollectionFactory $collectionFactory,
        PostRepositoryInterface $repository,
        private readonly AuthorRepositoryInterface $authorRepository
    ) {
        parent::__construct($context, $filter, $collectionFactory, $repository);
    }

    protected function prepare(): void
    {
        $author = $this->authorRepository->getById((int) $this->getRequest()->getParam('author_id'));
        $this->authorId = (int) $author->getAuthorId();
    }

    protected function change(PostInterface $post): bool
    {
        if ($post->getAuthorId() === $this->authorId) {
            return false;
        }
        $post->setAuthorId($this->authorId);

        return true;
    }
}
