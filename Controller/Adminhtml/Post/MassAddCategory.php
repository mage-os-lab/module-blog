<?php

declare(strict_types=1);

namespace MageOS\Blog\Controller\Adminhtml\Post;

use Magento\Backend\App\Action\Context;
use Magento\Ui\Component\MassAction\Filter;
use MageOS\Blog\Api\CategoryRepositoryInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\ResourceModel\Post\CollectionFactory;

/**
 * Adds the chosen category to the selected posts and keeps their other categories.
 */
class MassAddCategory extends AbstractMassChange
{
    private int $categoryId = 0;

    public function __construct(
        Context $context,
        Filter $filter,
        CollectionFactory $collectionFactory,
        PostRepositoryInterface $repository,
        private readonly CategoryRepositoryInterface $categoryRepository
    ) {
        parent::__construct($context, $filter, $collectionFactory, $repository);
    }

    protected function prepare(): void
    {
        $category = $this->categoryRepository->getById((int) $this->getRequest()->getParam('category_id'));
        $this->categoryId = (int) $category->getCategoryId();
    }

    protected function change(PostInterface $post): bool
    {
        $categoryIds = $post->getCategoryIds();
        if (\in_array($this->categoryId, $categoryIds, true)) {
            return false;
        }
        $post->setCategoryIds([...$categoryIds, $this->categoryId]);

        return true;
    }
}
