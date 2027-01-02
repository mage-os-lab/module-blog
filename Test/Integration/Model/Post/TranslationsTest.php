<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Model\Post;

use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\PageCache\Model\Cache\Type as PageCache;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Store\Model\StoreSwitcherInterface;
use Magento\TestFramework\Helper\Bootstrap;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\BlogPostStatus;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\Post;
use MageOS\Blog\Model\Post\Translations;
use MageOS\Blog\Test\Integration\SecondStoreTrait;
use PHPUnit\Framework\TestCase;

/**
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 * @magentoCache full_page enabled
 * @magentoDataFixture Magento/Store/_files/store.php
 */
final class TranslationsTest extends TestCase
{
    use SecondStoreTrait;

    private const PAGE = 'mageos_blog_test_post_page';

    protected function setUp(): void
    {
        $config = Bootstrap::getObjectManager()->get(MutableScopeConfigInterface::class);
        foreach ($this->stores()->getStores() as $store) {
            $config->setValue(Config::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, $store->getCode());
        }
    }

    protected function tearDown(): void
    {
        $this->cache()->remove(self::PAGE);
    }

    public function test_a_link_made_on_one_post_is_there_on_all_of_them(): void
    {
        [$first, $second, $third] = [$this->post('first'), $this->post('second'), $this->post('third')];

        $this->link($first, [$second, $third]);

        self::assertEqualsCanonicalizing([$second, $third], $this->translationsOf($first));
        self::assertEqualsCanonicalizing([$first, $third], $this->translationsOf($second));
        self::assertEqualsCanonicalizing([$first, $second], $this->translationsOf($third));
    }

    public function test_a_removed_post_leaves_the_group(): void
    {
        [$first, $second, $third] = [$this->post('first'), $this->post('second'), $this->post('third')];
        $this->link($first, [$second, $third]);

        $this->link($first, [$second]);
        self::assertSame([$second], $this->translationsOf($first));
        self::assertSame([], $this->translationsOf($third));

        $this->link($second, []);
        self::assertSame([], $this->translationsOf($first));
    }

    public function test_deleting_a_post_keeps_the_others_linked(): void
    {
        [$first, $second, $third] = [$this->post('first'), $this->post('second'), $this->post('third')];
        $this->link($first, [$second, $third]);

        $this->repository()->deleteById($first);

        self::assertSame([$third], $this->translationsOf($second));
    }

    public function test_a_store_view_gets_its_own_post_before_one_for_all_store_views(): void
    {
        $general = $this->post('general');
        $local = $this->post('local', [$this->secondStoreId()]);
        $this->link($general, [$local]);

        $posts = $this->translations()->getByStore($general);

        self::assertSame($general, $posts[1]->getPostId());
        self::assertSame($local, $posts[$this->secondStoreId()]->getPostId());
    }

    public function test_an_unpublished_translation_is_left_out(): void
    {
        $published = $this->post('published', [1]);
        $draft = $this->post('draft', [$this->secondStoreId()], BlogPostStatus::Draft);
        $this->link($published, [$draft]);

        self::assertSame([1], array_keys($this->translations()->getByStore($published)));
    }

    public function test_a_post_without_translations_has_no_pages_to_link(): void
    {
        self::assertSame([], $this->translations()->getByStore($this->post('alone')));
    }

    public function test_changing_the_links_clears_the_cached_page_of_the_other_post(): void
    {
        [$first, $second] = [$this->post('first'), $this->post('second')];

        $this->cachePageOf($second);
        $this->link($first, [$second]);
        self::assertFalse($this->cache()->load(self::PAGE), 'linking');

        $this->cachePageOf($second);
        $this->link($first, []);
        self::assertFalse($this->cache()->load(self::PAGE), 'unlinking');
    }

    public function test_the_store_switcher_opens_the_translation(): void
    {
        $english = $this->post('english-post', [1]);
        $other = $this->post('other-post', [$this->secondStoreId()]);

        self::assertStringNotContainsString('-post', $this->switchTo('english-post'), 'not linked');

        $this->link($english, [$other]);
        self::assertStringEndsWith('/blog/other-post', $this->switchTo('english-post'));
    }

    public function test_the_store_switcher_keeps_a_post_that_is_on_both_store_views(): void
    {
        $this->post('shared-post');

        self::assertStringEndsWith('/blog/shared-post', $this->switchTo('shared-post'));
    }

    private function switchTo(string $urlKey): string
    {
        $target = $this->stores()->getStore($this->secondStoreId());

        return Bootstrap::getObjectManager()->create(StoreSwitcherInterface::class)->switch(
            $this->stores()->getStore(1),
            $target,
            $target->getBaseUrl() . 'blog/' . $urlKey
        );
    }

    private function cachePageOf(int $postId): void
    {
        $this->cache()->save('page', self::PAGE, [Post::CACHE_TAG . '_' . $postId]);
        self::assertSame('page', $this->cache()->load(self::PAGE));
    }

    /**
     * @param int[] $storeIds
     */
    private function post(
        string $urlKey,
        array $storeIds = [0],
        BlogPostStatus $status = BlogPostStatus::Published
    ): int {
        $post = Bootstrap::getObjectManager()->create(PostInterfaceFactory::class)->create()
            ->setTitle($urlKey)
            ->setUrlKey($urlKey)
            ->setStatus($status->value)
            ->setStoreIds($storeIds);

        return (int) $this->repository()->save($post)->getPostId();
    }

    /**
     * @param int[] $translationIds
     */
    private function link(int $postId, array $translationIds): void
    {
        $this->repository()->save($this->load($postId)->setTranslationIds($translationIds));
    }

    /**
     * @return int[]
     */
    private function translationsOf(int $postId): array
    {
        return $this->load($postId)->getTranslationIds();
    }

    private function load(int $postId): PostInterface
    {
        return $this->repository()->getById($postId);
    }

    private function repository(): PostRepositoryInterface
    {
        return Bootstrap::getObjectManager()->get(PostRepositoryInterface::class);
    }

    private function translations(): Translations
    {
        return Bootstrap::getObjectManager()->get(Translations::class);
    }

    private function stores(): StoreManagerInterface
    {
        return Bootstrap::getObjectManager()->get(StoreManagerInterface::class);
    }

    private function cache(): PageCache
    {
        return Bootstrap::getObjectManager()->get(PageCache::class);
    }
}
