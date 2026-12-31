<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Controller\Adminhtml;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Data\Form\FormKey;
use Magento\TestFramework\TestCase\AbstractBackendController;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\PostRepositoryInterface;

/**
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
class SaveTranslationsTest extends AbstractBackendController
{
    /** @var string */
    protected $resource = 'MageOS_Blog::post';

    /** @var string */
    protected $uri = 'backend/mageos_blog/post/new';

    public function test_the_form_opens_with_the_picker(): void
    {
        $this->dispatch('backend/mageos_blog/post/new');

        self::assertSame(200, $this->getResponse()->getHttpResponseCode());
        self::assertStringContainsString('"translation_ids"', (string) $this->getResponse()->getBody());
    }

    public function test_the_form_links_and_unlinks_translations(): void
    {
        $repository = $this->_objectManager->get(PostRepositoryInterface::class);
        [$first, $second] = [$this->post('hello'), $this->post('ciao')];

        $this->submit($first, [(string) $second]);
        self::assertSame([$first], $repository->getById($second)->getTranslationIds());

        $this->submit($first, null);
        self::assertSame([], $repository->getById($second)->getTranslationIds());
    }

    /**
     * @param string[]|null $translationIds
     */
    private function submit(int $postId, ?array $translationIds): void
    {
        $this->resetRequest();
        $request = $this->getRequest();
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->setMethod(HttpRequest::METHOD_POST);
        $request->setPostValue([
            'post_id' => $postId,
            'title' => 'Hello',
            'url_key' => 'hello',
            'form_key' => $this->_objectManager->get(FormKey::class)->getFormKey(),
        ] + ($translationIds === null ? [] : ['translation_ids' => $translationIds]));
        $this->dispatch('backend/mageos_blog/post/save');
    }

    private function post(string $urlKey): int
    {
        $post = $this->_objectManager->create(PostInterfaceFactory::class)->create()
            ->setTitle($urlKey)
            ->setUrlKey($urlKey)
            ->setStoreIds([0]);

        return (int) $this->_objectManager->get(PostRepositoryInterface::class)->save($post)->getPostId();
    }
}
