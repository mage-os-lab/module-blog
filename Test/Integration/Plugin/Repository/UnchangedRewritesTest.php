<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Plugin\Repository;

use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Helper\Bootstrap;
use MageOS\Blog\Api\AuthorRepositoryInterface;
use MageOS\Blog\Api\CategoryRepositoryInterface;
use MageOS\Blog\Api\Data\AuthorInterfaceFactory;
use MageOS\Blog\Api\Data\CategoryInterfaceFactory;
use MageOS\Blog\Api\Data\PostInterfaceFactory;
use MageOS\Blog\Api\Data\TagInterfaceFactory;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Api\TagRepositoryInterface;
use PHPUnit\Framework\TestCase;

/**
 * Writing the same rewrites again makes two saves at the same moment block each other.
 *
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
final class UnchangedRewritesTest extends TestCase
{
    public function test_saving_without_a_new_url_leaves_the_rewrites_alone(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $entities = [
            'blog_post' => [PostRepositoryInterface::class, PostInterfaceFactory::class, 'setTitle', 'setUrlKey'],
            'blog_category' => [CategoryRepositoryInterface::class, CategoryInterfaceFactory::class, 'setTitle', 'setUrlKey'],
            'blog_tag' => [TagRepositoryInterface::class, TagInterfaceFactory::class, 'setTitle', 'setUrlKey'],
            'blog_author' => [AuthorRepositoryInterface::class, AuthorInterfaceFactory::class, 'setName', 'setSlug'],
        ];
        foreach ($entities as $type => [$repository, $factory, $setName, $setKey]) {
            $repository = $objectManager->get($repository);
            $entity = $repository->save($objectManager->get($factory)->create()->$setName('First')->$setKey('first'));
            $entity = $repository->save($entity->$setKey('second'));
            $rows = $this->rows($type, (int) $entity->getId());
            self::assertCount(2, array_unique(array_column($rows, 'request_path')), $type);

            $repository->save($entity->$setName('Another name'));

            self::assertSame($rows, $this->rows($type, (int) $entity->getId()), $type);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function rows(string $type, int $id): array
    {
        $resource = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        $connection = $resource->getConnection();

        return $connection->fetchAll(
            $connection->select()
                ->from($resource->getTableName('url_rewrite'))
                ->where('entity_type = ?', $type)
                ->where('entity_id = ?', $id)
                ->order('url_rewrite_id')
        );
    }
}
