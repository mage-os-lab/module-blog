<?php

declare(strict_types=1);

namespace MageOS\Blog\Block\Widget;

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Element\Template;
use Magento\Widget\Block\BlockInterface;
use MageOS\Blog\Api\CategoryRepositoryInterface;
use MageOS\Blog\Api\Data\CategoryInterface;
use MageOS\Blog\Block\BlogCacheIdentities;
use MageOS\Blog\Model\Category;
use MageOS\Blog\Model\StoreVisibility;
use MageOS\Blog\Model\Url\Permalink;

class CategoryLink extends Template implements BlockInterface, IdentityInterface
{
    use BlogCacheIdentities;

    protected $_template = 'MageOS_Blog::widget/category-link.phtml';

    /**
     * The tag is there even when nothing is shown: the page has to change once the category is visible.
     *
     * @return string[]
     */
    public function getIdentities(): array
    {
        return $this->entityIdentity(Category::CACHE_TAG, (int) $this->getData('category_id'));
    }

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        Template\Context $context,
        private readonly CategoryRepositoryInterface $repository,
        private readonly Permalink $permalink,
        private readonly StoreVisibility $storeVisibility,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getCategory(): ?CategoryInterface
    {
        $id = (int) $this->getData('category_id');
        if ($id <= 0) {
            return null;
        }
        try {
            $category = $this->repository->getById($id);
        } catch (NoSuchEntityException) {
            return null;
        }
        $storeId = (int) $this->_storeManager->getStore()->getId();

        return $category->getIsActive() && $this->storeVisibility->isVisible($category->getStoreIds(), $storeId)
            ? $category
            : null;
    }

    public function getCategoryUrl(CategoryInterface $category): string
    {
        return $this->_urlBuilder->getUrl(
            '',
            ['_direct' => $this->permalink->getCategoryPath($category->getUrlKey())]
        );
    }

    public function getLabel(CategoryInterface $category): string
    {
        $label = trim((string) $this->getData('label'));
        return $label !== '' ? $label : (string) $category->getTitle();
    }
}
