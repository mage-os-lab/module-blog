<?php

declare(strict_types=1);

namespace MageOS\Blog\ViewModel\Sidebar;

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Api\Data\CategoryInterface;
use MageOS\Blog\Model\Category;
use MageOS\Blog\Model\Category\Tree;
use MageOS\Blog\Model\Post;
use MageOS\Blog\Model\Post\PostsByAssignmentProvider;

/**
 * The categories with "Include in Sidebar", as a tree with the number of posts.
 *
 * @phpstan-type Node array{title: string, url: string, count: int, children: list<array<string, mixed>>}
 */
class CategoryList implements ArgumentInterface, IdentityInterface
{
    public function __construct(
        private readonly Tree $tree,
        private readonly PostsByAssignmentProvider $postsProvider,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * @return list<Node>
     */
    public function getTree(): array
    {
        $categories = $this->tree->get(CategoryInterface::INCLUDE_IN_SIDEBAR);

        return $categories === []
            ? []
            : $this->withCounts(
                $categories,
                $this->postsProvider->countsByCategory((int) $this->storeManager->getStore()->getId())
            );
    }

    /**
     * @return string[]
     */
    public function getIdentities(): array
    {
        return [Category::LIST_CACHE_TAG, Post::LIST_CACHE_TAG];
    }

    /**
     * @param array<int, array<string, mixed>> $categories
     * @param array<int, int> $counts
     * @return list<Node>
     */
    private function withCounts(array $categories, array $counts): array
    {
        $nodes = [];
        foreach ($categories as $category) {
            $nodes[] = [
                'title' => $category['title'],
                'url' => $category['url'],
                'count' => $counts[$category['id']] ?? 0,
                'children' => $this->withCounts($category['children'], $counts),
            ];
        }

        return $nodes;
    }
}
