<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Controller\Adminhtml;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Data\Form\FormKey;
use Magento\TestFramework\TestCase\AbstractBackendController;
use MageOS\Blog\Api\CategoryRepositoryInterface;
use MageOS\Blog\Api\Data\CategoryInterfaceFactory;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\BlogPostStatus;
use MageOS\Blog\Model\ResourceModel\Post\CollectionFactory;

/**
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
class DuplicatePostTest extends AbstractBackendController
{
    /** @var string */
    protected $resource = 'MageOS_Blog::post';

    /** @var string */
    protected $uri = 'backend/mageos_blog/post/duplicate';

    /** @var string */
    protected $httpMethod = HttpRequest::METHOD_POST;

    public function test_the_copy_is_a_draft_with_the_same_content(): void
    {
        $categoryId = (int) $this->_objectManager->get(CategoryRepositoryInterface::class)->save(
            $this->_objectManager->get(CategoryInterfaceFactory::class)->create()->setTitle('News')->setUrlKey('news')
        )->getCategoryId();
        $translation = $this->save('translation');
        $original = $this->save('original', static fn (PostInterface $post): PostInterface => $post
            ->setContent('<p>{{store url=""}}</p>')
            ->setIsFeatured(true)
            ->setCategoryIds([$categoryId])
            ->setTranslationIds([$translation]));

        $this->duplicate($original);

        $copy = $this->find('original-2');
        self::assertNotNull($copy);
        self::assertSame('original', $copy->getTitle());
        self::assertSame('<p>{{store url=""}}</p>', $copy->getData('content'), 'the directive is not rendered');
        self::assertSame(BlogPostStatus::Draft->value, $copy->getStatus());
        self::assertNull($copy->getPublishDate());
        self::assertFalse($copy->getIsFeatured());
        self::assertSame([$categoryId], $copy->getCategoryIds());
        self::assertSame([1], $copy->getStoreIds());
        self::assertSame([], $copy->getTranslationIds());
        self::assertSame([$translation], $this->repository()->getById($original)->getTranslationIds());
        $this->assertRedirect(self::stringContains('post/edit/post_id/' . $copy->getPostId()));
    }

    public function test_a_missing_post_gives_a_message(): void
    {
        $this->duplicate(999999);

        $this->assertSessionMessages(self::equalTo(['This post no longer exists.']));
    }

    private function duplicate(int $postId): void
    {
        $request = $this->getRequest();
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->setMethod(HttpRequest::METHOD_POST);
        $request->setParam('post_id', $postId);
        $request->setPostValue(['form_key' => $this->_objectManager->get(FormKey::class)->getFormKey()]);
        $this->dispatch($this->uri);
    }

    private function save(string $key, ?callable $change = null): int
    {
        $post = $this->_objectManager->get(PostInterfaceFactory::class)->create()
            ->setTitle($key)
            ->setUrlKey($key)
            ->setStatus(BlogPostStatus::Published->value)
            ->setStoreIds([1]);

        return (int) $this->repository()->save($change === null ? $post : $change($post))->getPostId();
    }

    private function find(string $urlKey): ?PostInterface
    {
        $id = (int) $this->_objectManager->get(CollectionFactory::class)->create()
            ->addFieldToFilter('url_key', $urlKey)
            ->getFirstItem()
            ->getId();

        return $id === 0 ? null : $this->repository()->getById($id);
    }

    private function repository(): PostRepositoryInterface
    {
        return $this->_objectManager->get(PostRepositoryInterface::class);
    }
}
