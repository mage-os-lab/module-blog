<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Controller\Adminhtml;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\Filesystem;
use Magento\Framework\Message\MessageInterface;
use Magento\TestFramework\TestCase\AbstractBackendController;
use MageOS\Blog\Ui\DataProvider\Author\Form\DataProvider as AuthorForm;
use MageOS\Blog\Ui\DataProvider\Category\Form\DataProvider as CategoryForm;
use MageOS\Blog\Ui\DataProvider\Post\Form\DataProvider as PostForm;
use MageOS\Blog\Ui\DataProvider\Tag\Form\DataProvider as TagForm;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * A URL key that is in use refuses the save; the form must come back with everything that was typed.
 *
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
class RefusedSaveTest extends AbstractBackendController
{
    private const IMAGE = '/r/e/refused-save.png';
    private const IMAGE_FOLDERS = ['post' => 'mageos_blog', 'author' => 'mageos_blog/author'];

    protected function tearDown(): void
    {
        $media = $this->_objectManager->get(Filesystem::class)->getDirectoryWrite(DirectoryList::MEDIA);
        foreach (self::IMAGE_FOLDERS as $folder) {
            $media->delete($folder . self::IMAGE);
            $media->delete($folder . '/tmp' . self::IMAGE);
        }
        parent::tearDown();
    }

    /**
     * @param class-string $form
     * @param array<string, mixed> $typed
     */
    #[DataProvider('entities')]
    public function test_a_new_entry_keeps_the_input(string $entity, string $form, string $urlKey, array $typed): void
    {
        $this->createEntry($entity, $urlKey, $typed);

        $this->save($entity, $typed + [$urlKey => 'taken', "{$entity}_id" => '']);

        $this->assertRefused();
        $this->assertRedirect(self::stringContains("$entity/edit/{$entity}_id/0"));
        $data = $this->formData($form, $entity, 0)[0] ?? [];
        self::assertEquals($typed + [$urlKey => 'taken', "{$entity}_id" => ''], $data);
        self::assertSame([], $this->formData($form, $entity, 0), 'The input is given back once.');
    }

    /**
     * @param class-string $form
     * @param array<string, mixed> $typed
     */
    #[DataProvider('entities')]
    public function test_an_existing_entry_keeps_the_input(
        string $entity,
        string $form,
        string $urlKey,
        array $typed
    ): void {
        $this->createEntry($entity, $urlKey, $typed);
        $nameField = $entity === 'author' ? 'name' : 'title';
        $id = $this->createEntry($entity, $urlKey, [$nameField => 'Saved'] + $typed, 'free');
        unset($typed['store_ids'], $typed['category_ids'], $typed['tag_ids']);

        $this->save($entity, $typed + [$urlKey => 'taken', "{$entity}_id" => (string) $id]);

        $this->assertRefused();
        $data = $this->formData($form, $entity, $id)[$id] ?? [];
        self::assertSame($typed[$nameField], $data[$nameField]);
        self::assertSame('taken', $data[$urlKey]);
        self::assertEmpty($data['store_ids'] ?? [], 'An emptied list is missing from the request.');
        self::assertSame('Saved', $this->formData($form, $entity, $id)[$id][$nameField], 'Opened again.');
    }

    public function test_the_input_is_not_shown_in_another_entry(): void
    {
        $typed = ['title' => 'Typed'];
        $id = $this->createEntry('tag', 'url_key', $typed);

        $this->save('tag', $typed + ['url_key' => 'taken', 'tag_id' => '']);

        $this->assertRefused();
        self::assertSame((string) $id, (string) $this->formData(TagForm::class, 'tag', $id)[$id]['tag_id']);
        self::assertSame([], $this->formData(TagForm::class, 'tag', 0));
    }

    /**
     * @param class-string $form
     */
    #[DataProvider('images')]
    public function test_an_uploaded_image_comes_back_as_a_stored_one(
        string $entity,
        string $form,
        string $nameField,
        string $urlKey,
        string $imageField
    ): void {
        $this->createEntry($entity, $urlKey, [$nameField => 'First']);
        $this->_objectManager->get(Filesystem::class)->getDirectoryWrite(DirectoryList::MEDIA)
            ->writeFile(self::IMAGE_FOLDERS[$entity] . '/tmp' . self::IMAGE, 'image');
        $upload = [['name' => self::IMAGE, 'tmp_name' => '/tmp/upload', 'url' => 'tmp']];

        $this->save($entity, [$nameField => 'Typed', $urlKey => 'taken', $imageField => $upload]);

        $this->assertRefused();
        $data = $this->formData($form, $entity, 0)[0];
        self::assertSame(self::IMAGE, $data[$imageField][0]['name']);
        self::assertStringContainsString(self::IMAGE, $data[$imageField][0]['url']);
        self::assertStringNotContainsString('/tmp/', $data[$imageField][0]['url'], 'The preview shows the moved file.');
        self::assertArrayNotHasKey('tmp_name', $data[$imageField][0], 'The next save must not move it again.');
    }

    /**
     * @return array<string, array{string, class-string, string, array<string, mixed>}>
     */
    public static function entities(): array
    {
        return [
            'post' => ['post', PostForm::class, 'url_key', [
                'title' => 'Typed',
                'content' => '<p>A long text</p>',
                'status' => '0',
                'publish_date' => '2027-02-03 10:15:00',
                'store_ids' => ['1'],
                'featured_image' => null,
                'og_image' => null,
            ]],
            'category' => ['category', CategoryForm::class, 'url_key', [
                'title' => 'Typed',
                'description' => 'A long text',
                'position' => '7',
                'store_ids' => ['1'],
            ]],
            'tag' => ['tag', TagForm::class, 'url_key', [
                'title' => 'Typed',
                'description' => 'A long text',
                'store_ids' => ['1'],
            ]],
            'author' => ['author', AuthorForm::class, 'slug', [
                'name' => 'Typed',
                'bio' => 'A long text',
                'avatar' => null,
            ]],
        ];
    }

    /**
     * @return array<string, array{string, class-string, string, string, string}>
     */
    public static function images(): array
    {
        return [
            'featured image' => ['post', PostForm::class, 'title', 'url_key', 'featured_image'],
            'share image' => ['post', PostForm::class, 'title', 'url_key', 'og_image'],
            'avatar' => ['author', AuthorForm::class, 'name', 'slug', 'avatar'],
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function createEntry(string $entity, string $urlKey, array $data, string $key = 'taken'): int
    {
        $this->save($entity, [$urlKey => $key] + $data, '/back/1');
        $this->assertSessionMessages(self::isEmpty(), MessageInterface::TYPE_ERROR);
        $location = (string) $this->getResponse()->getHeader('Location')->getFieldValue();
        self::assertSame(1, preg_match("#/{$entity}_id/(\d+)#", $location, $match));

        return (int) $match[1];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function save(string $entity, array $data, string $suffix = ''): void
    {
        $this->resetRequest();
        $this->_objectManager->removeSharedInstance(ResponseInterface::class);
        $this->_response = null;
        $request = $this->getRequest();
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->setMethod(HttpRequest::METHOD_POST);
        $request->setPostValue(
            $data + ['form_key' => $this->_objectManager->get(FormKey::class)->getFormKey()]
        );
        $this->dispatch("backend/mageos_blog/$entity/save$suffix");
    }

    private function assertRefused(): void
    {
        $this->assertSessionMessages(
            self::callback(static fn (array $messages): bool => str_contains(implode($messages), 'already in use')),
            MessageInterface::TYPE_ERROR
        );
    }

    /**
     * @param class-string $form
     *
     * @return array<int, array<string, mixed>>
     */
    private function formData(string $form, string $entity, int $id): array
    {
        $request = $this->getRequest();
        $request->setParam("{$entity}_id", $id);

        return $this->_objectManager->create($form, [
            'name' => 'form_data_source',
            'primaryFieldName' => "{$entity}_id",
            'requestFieldName' => "{$entity}_id",
        ])->getData();
    }
}
