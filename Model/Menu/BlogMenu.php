<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Menu;

use Magento\Framework\App\Config as AppConfig;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Data\Tree\Node;
use Magento\Framework\UrlInterface;
use MageOS\Blog\Api\Data\CategoryInterface;
use MageOS\Blog\Model\Category\Tree;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\Url\Permalink;

/**
 * The "Blog" entry of the main menu, with the categories that have "Include in Menu" below it.
 *
 * Both the Luma menu and the Hyvä menu are trees of these nodes, so the Hyvä package uses this class too.
 */
class BlogMenu
{
    private const ROUTE = 'blog';

    /**
     * Hyvä reads the part after the last hyphen as an ID it shares with the catalog categories, so a number
     * alone would hide the catalog category with the same ID.
     */
    private const NODE_ID = 'blog-node-0';
    private const CATEGORY_NODE_ID = 'blog-node-b';

    public function __construct(
        private readonly Config $config,
        private readonly Tree $categoryTree,
        private readonly Permalink $permalink,
        private readonly UrlInterface $urlBuilder,
        private readonly RequestInterface $request
    ) {
    }

    /**
     * @param int $levels How many levels of the menu to fill, 0 for all
     */
    public function addTo(Node $menu, int $levels = 0): void
    {
        if (!$this->isShown()) {
            return;
        }

        $isActive = $this->request->getModuleName() === self::ROUTE;
        $blog = $this->add($menu, [
            'name' => (string) __('Blog'),
            'id' => self::NODE_ID,
            'url' => $this->urlBuilder->getUrl('', ['_direct' => $this->permalink->getIndexPath()]),
            'is_active' => $isActive,
            'has_active' => $isActive,
        ]);
        if ($levels !== 1) {
            $this->addCategories($blog, $this->categoryTree->get(CategoryInterface::INCLUDE_IN_MENU), $levels - 1);
        }
    }

    /**
     * The configuration tag is there while the entry is hidden too, or a cached menu would not notice the change.
     *
     * @return string[]
     */
    public function getIdentities(): array
    {
        return $this->isShown() ? [AppConfig::CACHE_TAG, MenuCache::CACHE_TAG] : [AppConfig::CACHE_TAG];
    }

    private function isShown(): bool
    {
        return $this->config->isEnabled() && $this->config->isShowInMenu();
    }

    /**
     * @param array<int, array<string, mixed>> $categories
     */
    private function addCategories(Node $parent, array $categories, int $levels): void
    {
        foreach ($categories as $category) {
            $node = $this->add($parent, [
                'name' => $category['title'],
                'id' => self::CATEGORY_NODE_ID . $category['id'],
                'url' => $category['url'],
                'is_active' => false,
                'has_active' => false,
            ]);
            if ($levels !== 1) {
                $this->addCategories($node, $category['children'], $levels - 1);
            }
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private function add(Node $parent, array $data): Node
    {
        $node = new Node(
            $data + [
                'is_category' => false,
                // Must not be false: both menus drop such an entry from the first level.
                'is_parent_active' => true,
                'position' => 0,
                'identities' => $this->getIdentities(),
                'path' => '',
            ],
            'id',
            $parent->getTree(),
            $parent
        );
        $parent->addChild($node);

        return $node;
    }
}
