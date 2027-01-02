<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Model\Menu;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Data\Tree as DataTree;
use Magento\Framework\Data\Tree\Node;
use Magento\Framework\UrlInterface;
use MageOS\Blog\Api\Data\CategoryInterface;
use MageOS\Blog\Model\Category\Tree;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\Menu\BlogMenu;
use MageOS\Blog\Test\Unit\Model\Url\PermalinkFixture;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class BlogMenuTest extends TestCase
{
    #[Test]
    public function the_categories_are_below_the_blog(): void
    {
        $blog = $this->blogNode();

        self::assertSame('Blog', $blog->getData('name'));
        self::assertSame('https://shop.test/news', $blog->getData('url'));
        self::assertSame(['Guides' => ['Coffee' => ['Beans' => []]]], $this->names($blog));
        self::assertSame('https://shop.test/guides', $this->child($blog)->getData('url'));
    }

    #[Test]
    public function the_number_of_levels_can_be_limited(): void
    {
        self::assertSame([], $this->names($this->blogNode(1)));
        self::assertSame(['Guides' => []], $this->names($this->blogNode(2)));
        self::assertSame(['Guides' => ['Coffee' => []]], $this->names($this->blogNode(3)));
    }

    #[Test]
    public function it_is_hidden_when_the_blog_or_its_menu_entry_is_off(): void
    {
        foreach ([[false, true], [true, false], [false, false]] as [$enabled, $inMenu]) {
            $root = $this->root();
            $menu = $this->menu($enabled, $inMenu);
            $menu->addTo($root);

            self::assertCount(0, $root->getChildren());
            // Without this tag a cached menu would not notice that the entry is switched on.
            self::assertSame(['CONFIG'], $menu->getIdentities());
        }
    }

    /**
     * Both themes silently drop a node of the first level whose is_parent_active is false, and Hyvä's menu is
     * cached by the identities of its nodes.
     */
    #[Test]
    public function the_nodes_have_what_the_themes_need(): void
    {
        $blog = $this->blogNode();
        foreach ([$blog, $this->child($blog)] as $node) {
            self::assertTrue($node->getData('is_parent_active'));
            self::assertFalse($node->getData('is_category'));
            self::assertSame(['CONFIG', 'mageos_blog_menu'], $node->getData('identities'));
        }
    }

    /**
     * Hyvä reads the part after the last hyphen as the ID of a catalog category.
     */
    #[Test]
    public function a_blog_category_cannot_be_taken_for_a_catalog_category(): void
    {
        $id = (string) $this->child($this->blogNode())->getData('id');

        self::assertSame('b5', substr($id, (int) strrpos($id, '-') + 1));
    }

    #[Test]
    public function the_entry_is_active_on_blog_pages(): void
    {
        self::assertTrue($this->blogNode(0, 'blog')->getData('is_active'));
        self::assertFalse($this->blogNode(0, 'catalog')->getData('is_active'));
    }

    private function blogNode(int $levels = 0, string $page = 'cms'): Node
    {
        $root = $this->root();
        $this->menu(true, true, $page)->addTo($root, $levels);

        return $this->child($root);
    }

    private function child(Node $node): Node
    {
        $children = $node->getChildren()->getNodes();
        self::assertCount(1, $children);

        return reset($children);
    }

    /**
     * @return array<string, mixed>
     */
    private function names(Node $node): array
    {
        $names = [];
        foreach ($node->getChildren() as $child) {
            $names[$child->getData('name')] = $this->names($child);
        }

        return $names;
    }

    private function root(): Node
    {
        return new Node([], 'root', new DataTree());
    }

    private function menu(bool $enabled, bool $inMenu, string $page = 'cms'): BlogMenu
    {
        $config = $this->createStub(Config::class);
        $config->method('isEnabled')->willReturn($enabled);
        $config->method('isShowInMenu')->willReturn($inMenu);
        $tree = $this->createStub(Tree::class);
        $tree->method('get')->willReturnMap([[CategoryInterface::INCLUDE_IN_MENU, [
            $this->category(5, 'Guides', [$this->category(6, 'Coffee', [$this->category(7, 'Beans')])]),
        ]]]);
        $url = $this->createStub(UrlInterface::class);
        $url->method('getUrl')->willReturnCallback(
            static fn (string $route, array $params): string => 'https://shop.test/' . $params['_direct']
        );
        $request = $this->createStub(RequestInterface::class);
        $request->method('getModuleName')->willReturn($page);

        return new BlogMenu(
            $config,
            $tree,
            PermalinkFixture::create([Config::XML_PATH_PERMALINK_ROUTE => 'news']),
            $url,
            $request
        );
    }

    /**
     * @param array<int, array<string, mixed>> $children
     * @return array<string, mixed>
     */
    private function category(int $id, string $title, array $children = []): array
    {
        return ['id' => $id, 'title' => $title, 'url' => 'https://shop.test/' . strtolower($title), 'children' => $children];
    }
}
