<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Category;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SortOrder;
use Magento\Framework\Api\SortOrderBuilder;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Api\CategoryRepositoryInterface;
use MageOS\Blog\Api\Data\CategoryInterface;
use MageOS\Blog\Model\Url\Permalink;

/**
 * The active categories of the current store view that have a flag such as "Include in Menu", nested by parent.
 *
 * @phpstan-type TreeNode array{id: int, title: string, url: string, children: list<array<string, mixed>>}
 */
class Tree
{
    public function __construct(
        private readonly CategoryRepositoryInterface $repository,
        private readonly SearchCriteriaBuilder $criteriaBuilder,
        private readonly SortOrderBuilder $sortOrderBuilder,
        private readonly StoreManagerInterface $storeManager,
        private readonly UrlInterface $urlBuilder,
        private readonly Permalink $permalink
    ) {
    }

    /**
     * @param string $flag CategoryInterface::INCLUDE_IN_MENU or CategoryInterface::INCLUDE_IN_SIDEBAR
     * @return list<TreeNode>
     */
    public function get(string $flag): array
    {
        $categories = [];
        foreach ($this->load($flag) as $category) {
            $categories[(int) $category->getCategoryId()] = $category;
        }

        $byParent = [];
        foreach ($categories as $category) {
            $parentId = (int) $category->getParentId();
            // A category stays visible when its parent is not: it moves up to the first level.
            $byParent[isset($categories[$parentId]) ? $parentId : 0][] = $category;
        }

        return $this->nodes($byParent, 0);
    }

    /**
     * @param array<int, CategoryInterface[]> $byParent
     * @return list<TreeNode>
     */
    private function nodes(array $byParent, int $parentId): array
    {
        $nodes = [];
        foreach ($byParent[$parentId] ?? [] as $category) {
            $id = (int) $category->getCategoryId();
            $nodes[] = [
                'id' => $id,
                'title' => $category->getTitle(),
                'url' => $this->urlBuilder->getUrl(
                    '',
                    ['_direct' => $this->permalink->getCategoryPath($category->getUrlKey())]
                ),
                'children' => $this->nodes($byParent, $id),
            ];
        }

        return $nodes;
    }

    /**
     * @return CategoryInterface[]
     */
    private function load(string $flag): array
    {
        foreach ([CategoryInterface::POSITION, CategoryInterface::TITLE] as $field) {
            $this->criteriaBuilder->addSortOrder(
                $this->sortOrderBuilder->setField($field)->setDirection(SortOrder::SORT_ASC)->create()
            );
        }

        return $this->repository->getList(
            $this->criteriaBuilder
                ->addFilter(CategoryInterface::IS_ACTIVE, 1)
                ->addFilter($flag, 1)
                ->addFilter(CategoryInterface::STORE_IDS, [(int) $this->storeManager->getStore()->getId(), 0], 'in')
                ->create()
        )->getItems();
    }
}
