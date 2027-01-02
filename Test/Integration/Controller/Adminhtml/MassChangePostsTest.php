<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Controller\Adminhtml;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Data\Form\FormKey;
use Magento\TestFramework\TestCase\AbstractBackendController;
use MageOS\Blog\Api\AuthorRepositoryInterface;
use MageOS\Blog\Api\CategoryRepositoryInterface;
use MageOS\Blog\Api\Data\AuthorInterfaceFactory;
use MageOS\Blog\Api\Data\CategoryInterfaceFactory;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\PostRepositoryInterface;

/**
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
class MassChangePostsTest extends AbstractBackendController
{
    /** @var string */
    protected $resource = 'MageOS_Blog::post';

    /** @var string */
    protected $uri = 'backend/mageos_blog/post/massAuthor';

    /** @var string */
    protected $httpMethod = HttpRequest::METHOD_POST;

    public function test_the_grid_offers_the_categories_and_authors(): void
    {
        $category = $this->category('News');
        $author = $this->author('Jane');

        $this->dispatch('backend/mageos_blog/post/index');

        $body = str_replace('\/', '/', (string) $this->getResponse()->getBody());
        self::assertStringContainsString('massAddCategory/category_id/' . $category, $body);
        self::assertStringContainsString('massRemoveCategory/category_id/' . $category, $body);
        self::assertStringContainsString('massAuthor/author_id/' . $author, $body);
    }

    public function test_a_category_is_added_to_the_selected_posts_only(): void
    {
        [$old, $new] = [$this->category('Old'), $this->category('New')];
        [$first, $second, $other] = [$this->post('a', [$old]), $this->post('b', [$new]), $this->post('c', [$old])];

        $this->submit('massAddCategory', ['category_id' => $new, 'selected' => [$first, $second]]);

        self::assertEqualsCanonicalizing([$old, $new], $this->repository()->getById($first)->getCategoryIds());
        self::assertSame([$new], $this->repository()->getById($second)->getCategoryIds());
        self::assertSame([$old], $this->repository()->getById($other)->getCategoryIds());
        $this->assertSessionMessages(self::equalTo(['1 post(s) changed.']));
    }

    public function test_a_category_is_removed_and_the_others_stay(): void
    {
        [$old, $new] = [$this->category('Old'), $this->category('New')];
        [$first, $second] = [$this->post('a', [$old, $new]), $this->post('b', [$new])];

        $this->submit('massRemoveCategory', ['category_id' => $old, 'selected' => [$first, $second]]);

        self::assertSame([$new], $this->repository()->getById($first)->getCategoryIds());
        self::assertSame([$new], $this->repository()->getById($second)->getCategoryIds());
        $this->assertSessionMessages(self::equalTo(['1 post(s) changed.']));
    }

    public function test_the_author_is_changed_and_the_links_stay(): void
    {
        $author = $this->author('Jane');
        $category = $this->category('News');
        $post = $this->post('a', [$category]);

        $this->submit('massAuthor', ['author_id' => $author, 'selected' => [$post]]);

        $post = $this->repository()->getById($post);
        self::assertSame($author, $post->getAuthorId());
        self::assertSame([$category], $post->getCategoryIds());
        self::assertSame([1], $post->getStoreIds());
    }

    public function test_an_unknown_author_changes_nothing(): void
    {
        $post = $this->post('a', []);

        $this->submit('massAuthor', ['author_id' => 999999, 'selected' => [$post]]);

        self::assertNull($this->repository()->getById($post)->getAuthorId());
        $this->assertSessionMessages(self::logicalNot(self::isEmpty()), 'error');
    }

    /**
     * @param array<string, mixed> $params
     */
    private function submit(string $action, array $params): void
    {
        $request = $this->getRequest();
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->setMethod(HttpRequest::METHOD_POST);
        $request->setParams($params + ['namespace' => 'mageos_blog_post_listing']);
        $request->setPostValue(['form_key' => $this->_objectManager->get(FormKey::class)->getFormKey()]);
        $this->dispatch('backend/mageos_blog/post/' . $action);
    }

    private function category(string $title): int
    {
        $category = $this->_objectManager->get(CategoryInterfaceFactory::class)->create();
        $category->setTitle($title)->setUrlKey(strtolower($title))->setIsActive(true);

        return (int) $this->_objectManager->get(CategoryRepositoryInterface::class)->save($category)->getCategoryId();
    }

    private function author(string $name): int
    {
        $author = $this->_objectManager->get(AuthorInterfaceFactory::class)->create();
        $author->setName($name)->setSlug(strtolower($name))->setIsActive(true);

        return (int) $this->_objectManager->get(AuthorRepositoryInterface::class)->save($author)->getAuthorId();
    }

    /**
     * @param int[] $categoryIds
     */
    private function post(string $title, array $categoryIds): int
    {
        $post = $this->_objectManager->get(PostInterfaceFactory::class)->create()
            ->setTitle($title)
            ->setUrlKey($title)
            ->setStoreIds([1])
            ->setCategoryIds($categoryIds);

        return (int) $this->repository()->save($post)->getPostId();
    }

    private function repository(): PostRepositoryInterface
    {
        return $this->_objectManager->get(PostRepositoryInterface::class);
    }
}
