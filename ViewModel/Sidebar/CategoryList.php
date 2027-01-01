<?php

declare(strict_types=1);

namespace MageOS\Blog\ViewModel\Sidebar;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SortOrder;
use Magento\Framework\Api\SortOrderBuilder;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Api\CategoryRepositoryInterface;
use MageOS\Blog\Api\Data\CategoryInterface;
use MageOS\Blog\Model\Category;
use MageOS\Blog\Model\Post;
use MageOS\Blog\Model\Post\PostsByAssignmentProvider;
use MageOS\Blog\Model\Url\Permalink;

/**
 * The categories with "Include in Sidebar", as a tree with the number of posts.
 *
 * @phpstan-type Node array{title: string, url: string, count: int, children: list<array<string, mixed>>}
 */
class CategoryList implements ArgumentInterface, IdentityInterface
{
    public function __construct(
        private readonly CategoryRepositoryInterface $repository,
        private readonly SearchCriteriaBuilder $criteriaBuilder,
        private readonly SortOrderBuilder $sortOrderBuilder,
        private readonly PostsByAssignmentProvider $postsProvider,
        private readonly StoreManagerInterface $storeManager,
        private readonly UrlInterface $urlBuilder,
        private readonly Permalink $permalink
    ) {
    }

    /**
     * @return list<Node>
     */
    public function getTree(): array
    {
        $storeId = (int) $this->storeManager->getStore()->getId();
        $categories = [];
        foreach ($this->load($storeId) as $category) {
            $categories[(int) $category->getCategoryId()] = $category;
        }

        $byParent = [];
        foreach ($categories as $category) {
            $parentId = (int) $category->getParentId();
            // A category stays visible when its parent is not: it moves up to the first level.
            $byParent[isset($categories[$parentId]) ? $parentId : 0][] = $category;
        }

        return $categories === []
            ? []
            : $this->nodes($byParent, 0, $this->postsProvider->countsByCategory($storeId));
    }

    /**
     * @return string[]
     */
    public function getIdentities(): array
    {
        return [Category::LIST_CACHE_TAG, Post::LIST_CACHE_TAG];
    }

    /**
     * @param array<int, CategoryInterface[]> $byParent
     * @param array<int, int> $counts
     * @return list<Node>
     */
    private function nodes(array $byParent, int $parentId, array $counts): array
    {
        $nodes = [];
        foreach ($byParent[$parentId] ?? [] as $category) {
            $id = (int) $category->getCategoryId();
            $nodes[] = [
                'title' => $category->getTitle(),
                'url' => $this->urlBuilder->getUrl(
                    '',
                    ['_direct' => $this->permalink->getCategoryPath($category->getUrlKey())]
                ),
                'count' => $counts[$id] ?? 0,
                'children' => $this->nodes($byParent, $id, $counts),
            ];
        }

        return $nodes;
    }

    /**
     * @return CategoryInterface[]
     */
    private function load(int $storeId): array
    {
        foreach ([CategoryInterface::POSITION, CategoryInterface::TITLE] as $field) {
            $this->criteriaBuilder->addSortOrder(
                $this->sortOrderBuilder->setField($field)->setDirection(SortOrder::SORT_ASC)->create()
            );
        }

        return $this->repository->getList(
            $this->criteriaBuilder
                ->addFilter(CategoryInterface::IS_ACTIVE, 1)
                ->addFilter(CategoryInterface::INCLUDE_IN_SIDEBAR, 1)
                ->addFilter(CategoryInterface::STORE_IDS, [$storeId, 0], 'in')
                ->create()
        )->getItems();
    }
}
