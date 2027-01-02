<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Controller\Adminhtml;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Data\Form\FormKey;
use Magento\TestFramework\TestCase\AbstractBackendController;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
class SaveAndContinueTest extends AbstractBackendController
{
    /**
     * Magento's form sends "back/edit" in the URL, not a number.
     */
    #[DataProvider('entities')]
    public function test_save_and_continue_stays_on_the_form_of_the_new_entry(string $entity): void
    {
        $this->save($entity, '/back/edit');

        $this->assertRedirect(self::stringContains("$entity/edit/{$entity}_id/" . $this->lastId($entity)));
    }

    #[DataProvider('entities')]
    public function test_save_leads_back_to_the_list(string $entity): void
    {
        $this->save($entity, '');

        $this->assertRedirect(self::logicalAnd(
            self::stringContains("mageos_blog/$entity/"),
            self::logicalNot(self::stringContains('/edit'))
        ));
    }

    #[DataProvider('entities')]
    public function test_the_form_has_both_buttons(string $entity): void
    {
        $this->dispatch("backend/mageos_blog/$entity/new");

        $body = (string) $this->getResponse()->getBody();
        self::assertStringContainsString('id="save"', $body);
        self::assertStringContainsString('id="save_and_continue"', $body);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function entities(): array
    {
        return [
            'post' => ['post'],
            'category' => ['category'],
            'tag' => ['tag'],
            'author' => ['author'],
        ];
    }

    private function save(string $entity, string $suffix): void
    {
        $request = $this->getRequest();
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->setMethod(HttpRequest::METHOD_POST);
        $request->setPostValue([
            $entity === 'author' ? 'name' : 'title' => 'Save and continue',
            'form_key' => $this->_objectManager->get(FormKey::class)->getFormKey(),
        ]);

        $this->dispatch("backend/mageos_blog/$entity/save$suffix");
    }

    private function lastId(string $entity): int
    {
        $resource = $this->_objectManager->get(ResourceConnection::class);
        $connection = $resource->getConnection();

        return (int) $connection->fetchOne(
            $connection->select()->from($resource->getTableName("mageos_blog_$entity"), ["MAX({$entity}_id)"])
        );
    }
}
