<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Management;

use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;
use MageOS\Blog\Api\CategoryRepositoryInterface;
use MageOS\Blog\Api\Data\CategoryInterface;
use MageOS\Blog\Api\Data\CategorySearchResultsInterface;
use MageOS\Blog\Api\Management\CategoryManagementInterface;
use MageOS\Blog\Model\CategoryFactory;
use MageOS\Blog\Model\Link\LinkHydrator;

class CategoryManagement implements CategoryManagementInterface
{
    private const WRITABLE_FIELDS = [
        CategoryInterface::URL_KEY,
        CategoryInterface::TITLE,
        CategoryInterface::DESCRIPTION,
        CategoryInterface::PARENT_ID,
        CategoryInterface::POSITION,
        CategoryInterface::META_TITLE,
        CategoryInterface::META_DESCRIPTION,
        CategoryInterface::META_KEYWORDS,
        CategoryInterface::INCLUDE_IN_MENU,
        CategoryInterface::INCLUDE_IN_SIDEBAR,
        CategoryInterface::IS_ACTIVE,
        CategoryInterface::STORE_IDS,
    ];

    public function __construct(
        private readonly CategoryRepositoryInterface $repository,
        private readonly CategoryFactory $factory,
        private readonly EntityWriter $writer,
        private readonly LinkHydrator $links,
    ) {
    }

    public function getList(SearchCriteriaInterface $searchCriteria): CategorySearchResultsInterface
    {
        $result = $this->repository->getList($searchCriteria);
        $this->links->hydrateCategories($result->getItems());

        return $result;
    }

    public function getById(int $id): CategoryInterface
    {
        return $this->repository->getById($id);
    }

    public function create(CategoryInterface $category): CategoryInterface
    {
        return $this->save($this->factory->create(), $category);
    }

    public function update(int $id, CategoryInterface $category): CategoryInterface
    {
        return $this->save($this->getById($id), $category);
    }

    public function deleteById(int $id): bool
    {
        return $this->repository->deleteById($id);
    }

    private function save(CategoryInterface $target, CategoryInterface $input): CategoryInterface
    {
        $this->writer->apply($target, $input, self::WRITABLE_FIELDS);

        $parentId = $target->getParentId();
        $seen = [];
        while ($parentId !== null) {
            if ($parentId === $target->getCategoryId() || isset($seen[$parentId])) {
                throw new InputException(__('A category cannot be its own ancestor.'));
            }
            $seen[$parentId] = true;
            try {
                $parentId = $this->repository->getById($parentId)->getParentId();
            } catch (NoSuchEntityException $e) {
                throw new InputException(__('The parent category does not exist.'), $e);
            }
        }

        return $this->writer->save(fn () => $this->repository->save($target));
    }
}
