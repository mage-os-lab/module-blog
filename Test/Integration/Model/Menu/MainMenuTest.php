<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Model\Menu;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\View\LayoutInterface;
use Magento\PageCache\Model\Cache\Type as PageCache;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\Theme\Block\Html\Topmenu;
use MageOS\Blog\Api\CategoryRepositoryInterface;
use MageOS\Blog\Api\Data\CategoryInterface;
use MageOS\Blog\Api\Data\CategoryInterfaceFactory;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Test\Integration\SecondStoreTrait;
use PHPUnit\Framework\TestCase;

/**
 * The blog in the main menu of Luma.
 *
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 * @magentoCache full_page enabled
 */
final class MainMenuTest extends TestCase
{
    use SecondStoreTrait;

    private const CACHE_ID = 'mageos_blog_test_menu_page';
    private const MENU_TAG = 'mageos_blog_menu';

    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $this->configure(Config::XML_PATH_ENABLED, '1');
    }

    protected function tearDown(): void
    {
        $this->objectManager->get(PageCache::class)->remove(self::CACHE_ID);
        $this->objectManager->get(CacheInterface::class)->remove(self::CACHE_ID);
    }

    public function test_the_blog_is_not_in_the_menu_by_default(): void
    {
        $this->saveCategory('Guides');

        self::assertStringNotContainsString('/blog', $this->menu()->getHtml());
        self::assertNotContains(self::MENU_TAG, $this->menu()->getIdentities());
    }

    public function test_the_blog_has_its_categories_below_it(): void
    {
        $this->configure(Config::XML_PATH_SHOW_IN_MENU, '1');
        $this->saveCategory('Second', position: 2);
        $first = $this->saveCategory('First & <b>best</b>', position: 1);
        $this->saveCategory('Nested', parentId: $first);

        $html = $this->menu()->getHtml();

        self::assertMatchesRegularExpression(
            '#/blog".*?<ul class="level0.*?/blog/category/first-best".*?First &amp; &lt;b&gt;best&lt;/b&gt;'
            . '.*?<ul class="level1.*?/blog/category/nested".*?</ul>.*?/blog/category/second"#s',
            $html
        );
        self::assertContains(self::MENU_TAG, $this->menu()->getIdentities());
    }

    /**
     * @magentoDataFixture Magento/Store/_files/store.php
     */
    public function test_hidden_categories_stay_out(): void
    {
        $this->configure(Config::XML_PATH_SHOW_IN_MENU, '1');
        $this->saveCategory('Unlisted', inMenu: false);
        $this->saveCategory('Inactive', active: false);
        $this->saveCategory('Elsewhere', storeIds: [$this->secondStoreId()]);

        $html = $this->menu()->getHtml();

        self::assertStringContainsString('/blog"', $html);
        self::assertStringNotContainsString('/blog/category/', $html);
    }

    public function test_a_change_of_a_category_in_the_menu_clears_the_cached_menu(): void
    {
        $repository = $this->objectManager->get(CategoryRepositoryInterface::class);
        $id = 0;
        $this->assertCleared(true, function () use (&$id): void {
            $id = $this->saveCategory('Guides');
        });
        $this->assertCleared(true, static fn () => $repository->save($repository->getById($id)->setTitle('Renamed')));
        // The API saves a new object that does not know it was in the menu.
        $this->assertCleared(true, fn () => $repository->save(
            $this->category('Guides', inMenu: false)->setCategoryId($id)
        ));
        $this->assertCleared(false, static fn () => $repository->save($repository->getById($id)->setTitle('Again')));
        $this->assertCleared(false, static fn () => $repository->deleteById($id));

        $other = $this->saveCategory('Other');
        $this->assertCleared(true, static fn () => $repository->deleteById($other));
    }

    private function assertCleared(bool $expected, callable $change): void
    {
        $caches = [$this->objectManager->get(PageCache::class), $this->objectManager->get(CacheInterface::class)];
        foreach ($caches as $cache) {
            $cache->save('menu', self::CACHE_ID, [self::MENU_TAG]);
        }
        $change();
        foreach ($caches as $cache) {
            self::assertSame($expected, $cache->load(self::CACHE_ID) === false, $cache::class);
        }
    }

    private function menu(): Topmenu
    {
        return $this->objectManager->get(LayoutInterface::class)->createBlock(Topmenu::class);
    }

    private function configure(string $path, string $value): void
    {
        $this->objectManager->get(MutableScopeConfigInterface::class)->setValue($path, $value, ScopeInterface::SCOPE_STORE);
    }

    /**
     * @param int[] $storeIds
     */
    private function saveCategory(
        string $title,
        bool $inMenu = true,
        bool $active = true,
        array $storeIds = [0],
        int $position = 0,
        ?int $parentId = null,
    ): int {
        $category = $this->category($title, $inMenu)
            ->setIsActive($active)
            ->setStoreIds($storeIds)
            ->setPosition($position)
            ->setParentId($parentId);

        return (int) $this->objectManager->get(CategoryRepositoryInterface::class)->save($category)->getCategoryId();
    }

    private function category(string $title, bool $inMenu): CategoryInterface
    {
        return $this->objectManager->get(CategoryInterfaceFactory::class)->create()
            ->setTitle($title)
            ->setUrlKey(trim((string) preg_replace('/[^a-z]+/', '-', strtolower(strip_tags($title))), '-'))
            ->setIsActive(true)
            ->setIncludeInMenu($inMenu)
            ->setStoreIds([0]);
    }
}
