<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Controller\Adminhtml;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Data\Form\FormKey;
use Magento\TestFramework\TestCase\AbstractBackendController;
use MageOS\Blog\Api\AuthorRepositoryInterface;
use MageOS\Blog\Api\Data\AuthorInterfaceFactory;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\PostRepositoryInterface;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
class PostAuthorTest extends AbstractBackendController
{
    /** @var string */
    protected $resource = 'MageOS_Blog::post';

    /** @var string */
    protected $uri = 'backend/mageos_blog/post/new';

    public function test_a_new_post_starts_without_an_author(): void
    {
        $this->saveAuthor('Ann', true);
        $this->saveAuthor('Bob', false);

        $this->dispatch('backend/mageos_blog/post/new');

        $body = (string) $this->getResponse()->getBody();
        self::assertStringContainsString('-- No Author --', $body);
        self::assertStringContainsString('"label":"Ann"', $body);
        self::assertStringNotContainsString('Bob', $body);
    }

    public function test_the_form_keeps_offering_the_inactive_author_of_the_post(): void
    {
        $postId = $this->savePost($this->saveAuthor('Bob', false));

        $this->getRequest()->setParam('post_id', $postId);
        $this->dispatch('backend/mageos_blog/post/edit');

        self::assertStringContainsString('"label":"Bob (inactive)"', (string) $this->getResponse()->getBody());
    }

    /**
     * @param array<string, string> $submitted
     */
    #[DataProvider('submittedValues')]
    public function test_the_form_removes_the_author_only_when_asked(array $submitted, bool $kept): void
    {
        $authorId = $this->saveAuthor('Ann', true);
        $postId = $this->savePost($authorId);

        $request = $this->getRequest();
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->setMethod(HttpRequest::METHOD_POST);
        $request->setPostValue($submitted + [
            'post_id' => $postId,
            'title' => 'Post',
            'url_key' => 'post',
            'form_key' => $this->_objectManager->get(FormKey::class)->getFormKey(),
        ]);
        $this->dispatch('backend/mageos_blog/post/save');

        $post = $this->_objectManager->get(PostRepositoryInterface::class)->getById($postId);
        self::assertSame($kept ? $authorId : null, $post->getAuthorId());
    }

    /**
     * @return array<string, array{array<string, string>, bool}>
     */
    public static function submittedValues(): array
    {
        return [
            'no author' => [['author_id' => ''], false],
            'not sent' => [[], true],
        ];
    }

    private function saveAuthor(string $name, bool $active): int
    {
        $author = $this->_objectManager->get(AuthorInterfaceFactory::class)->create();
        $author->setName($name)->setSlug(strtolower($name))->setIsActive($active);

        return (int) $this->_objectManager->get(AuthorRepositoryInterface::class)->save($author)->getAuthorId();
    }

    private function savePost(int $authorId): int
    {
        $post = $this->_objectManager->get(PostInterfaceFactory::class)->create();
        $post->setTitle('Post')->setUrlKey('post')->setAuthorId($authorId)->setStoreIds([0]);

        return (int) $this->_objectManager->get(PostRepositoryInterface::class)->save($post)->getPostId();
    }
}
