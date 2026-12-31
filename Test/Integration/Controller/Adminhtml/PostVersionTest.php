<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Controller\Adminhtml;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Data\Form\FormKey;
use Magento\TestFramework\TestCase\AbstractBackendController;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\BlogPostStatus;
use MageOS\Blog\Test\Integration\SecondStoreTrait;

/**
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 * @magentoDataFixture Magento/Store/_files/store.php
 */
class PostVersionTest extends AbstractBackendController
{
    use SecondStoreTrait;

    /** @var string */
    protected $resource = 'MageOS_Blog::post';

    /** @var string */
    protected $uri = 'backend/mageos_blog/post_version/show';

    public function test_the_form_has_the_switcher(): void
    {
        $this->getRequest()->setParam('post_id', $this->post('shared', [0]));
        $this->dispatch('backend/mageos_blog/post/edit');

        $body = (string) $this->getResponse()->getBody();
        self::assertStringContainsString('mageos-blog-store-switcher', $body);
        self::assertStringContainsString('Shared: shared', $body);
    }

    public function test_a_new_post_has_no_switcher(): void
    {
        $this->dispatch('backend/mageos_blog/post/new');

        self::assertStringNotContainsString('mageos-blog-store-switcher', (string) $this->getResponse()->getBody());
    }

    public function test_a_store_view_without_its_own_version_shows_the_choices(): void
    {
        $candidate = $this->post('already there', [$this->secondStoreId()]);
        $this->show($this->post('shared', [0]));

        $body = (string) $this->getResponse()->getBody();
        self::assertStringContainsString('Create version for', $body);
        self::assertStringContainsString('<option value="' . $candidate . '">already there</option>', $body);
    }

    public function test_a_store_view_with_its_own_version_opens_it(): void
    {
        $shared = $this->post('shared', [0]);
        $local = $this->post('local', [$this->secondStoreId()], [$shared]);

        $this->show($shared);

        $this->assertRedirect(self::stringContains('post_id/' . $local));
    }

    public function test_create_copies_the_post_as_a_linked_draft(): void
    {
        $shared = $this->repository()->getById($this->post('shared', [0]));
        $shared->setContent('<p>{{store url=""}}</p>')->setMetaTitle('Meta');
        $sharedId = (int) $this->repository()->save($shared)->getPostId();

        $this->submit('create', ['post_id' => $sharedId, 'store' => $this->secondStoreId()]);

        $copy = $this->repository()->getById($this->repository()->getById($sharedId)->getTranslationIds()[0]);
        self::assertSame(BlogPostStatus::Draft->value, $copy->getStatus());
        self::assertSame('shared-2', $copy->getUrlKey());
        self::assertSame('Meta', $copy->getMetaTitle());
        self::assertSame('<p>{{store url=""}}</p>', $copy->getData('content'), 'the directive is not rendered');
        self::assertSame([$this->secondStoreId()], $copy->getStoreIds());
        self::assertSame([0], $this->repository()->getById($sharedId)->getStoreIds());
        $this->assertRedirect(self::stringContains('post_id/' . $copy->getPostId()));
    }

    public function test_create_refuses_a_second_version(): void
    {
        $shared = $this->post('shared', [0]);
        $local = $this->post('local', [$this->secondStoreId()], [$shared]);

        $this->submit('create', ['post_id' => $shared, 'store' => $this->secondStoreId()]);

        self::assertSame([$local], $this->repository()->getById($shared)->getTranslationIds());
        $this->assertSessionMessages(
            self::equalTo(['This store view already has its own version of the post.'])
        );
    }

    public function test_link_brings_the_linked_posts_along(): void
    {
        $shared = $this->post('shared', [0]);
        $target = $this->post('target', [$this->secondStoreId()]);
        $other = $this->post('other', [1], [$target]);

        $this->submit('link', ['post_id' => $shared, 'store' => $this->secondStoreId(), 'target_id' => $target]);

        self::assertEqualsCanonicalizing(
            [$target, $other],
            $this->repository()->getById($shared)->getTranslationIds()
        );
    }

    public function test_link_refuses_a_post_of_another_store_view(): void
    {
        $shared = $this->post('shared', [0]);
        $other = $this->post('other', [1]);

        $this->submit('link', ['post_id' => $shared, 'store' => $this->secondStoreId(), 'target_id' => $other]);

        self::assertSame([], $this->repository()->getById($shared)->getTranslationIds());
    }

    private function show(int $postId): void
    {
        $this->getRequest()->setParams(['post_id' => $postId, 'store' => $this->secondStoreId()]);
        $this->dispatch('backend/mageos_blog/post_version/show');
    }

    /**
     * @param array<string, int> $values
     */
    private function submit(string $action, array $values): void
    {
        $request = $this->getRequest();
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->setMethod(HttpRequest::METHOD_POST);
        $request->setPostValue(
            $values + ['form_key' => $this->_objectManager->get(FormKey::class)->getFormKey()]
        );
        $this->dispatch('backend/mageos_blog/post_version/' . $action);
    }

    /**
     * @param int[] $storeIds
     * @param int[] $translationIds
     */
    private function post(string $title, array $storeIds, array $translationIds = []): int
    {
        $post = $this->_objectManager->create(PostInterfaceFactory::class)->create()
            ->setTitle($title)
            ->setUrlKey(str_replace(' ', '-', $title))
            ->setStatus(BlogPostStatus::Published->value)
            ->setStoreIds($storeIds)
            ->setTranslationIds($translationIds);

        return (int) $this->repository()->save($post)->getPostId();
    }

    private function repository(): PostRepositoryInterface
    {
        return $this->_objectManager->get(PostRepositoryInterface::class);
    }
}
