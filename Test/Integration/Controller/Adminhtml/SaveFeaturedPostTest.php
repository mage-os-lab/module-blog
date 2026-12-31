<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Controller\Adminhtml;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Data\Form\FormKey;
use Magento\TestFramework\TestCase\AbstractBackendController;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\PostRepositoryInterface;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
class SaveFeaturedPostTest extends AbstractBackendController
{
    /** @var string */
    protected $resource = 'MageOS_Blog::post';

    /** @var string */
    protected $uri = 'backend/mageos_blog/post/new';

    public function test_the_form_opens_with_the_switch(): void
    {
        $this->dispatch('backend/mageos_blog/post/new');

        self::assertSame(200, $this->getResponse()->getHttpResponseCode());
        self::assertStringContainsString('"is_featured"', (string) $this->getResponse()->getBody());
    }

    #[DataProvider('submittedValues')]
    public function test_the_form_switches_featured_on_and_off(bool $before, ?string $submitted, bool $after): void
    {
        $repository = $this->_objectManager->get(PostRepositoryInterface::class);
        $post = $this->_objectManager->get(PostInterfaceFactory::class)->create();
        $post->setTitle('Post')->setUrlKey('post')->setIsFeatured($before)->setStoreIds([0]);
        $postId = (int) $repository->save($post)->getPostId();

        $request = $this->getRequest();
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->setMethod(HttpRequest::METHOD_POST);
        $request->setPostValue(array_filter([
            'post_id' => $postId,
            'title' => 'Post',
            'url_key' => 'post',
            'is_featured' => $submitted,
            'form_key' => $this->_objectManager->get(FormKey::class)->getFormKey(),
        ], static fn (mixed $value): bool => $value !== null));
        $this->dispatch('backend/mageos_blog/post/save');

        self::assertSame($after, $repository->getById($postId)->getIsFeatured());
    }

    /**
     * @return array<string, array{bool, ?string, bool}>
     */
    public static function submittedValues(): array
    {
        return [
            'switched on' => [false, '1', true],
            'switched off' => [true, '0', false],
            'not sent' => [true, null, true],
        ];
    }
}
