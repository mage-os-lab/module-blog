<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Model\Link;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use MageOS\Blog\Model\Post\Link\TagLinkManager;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class PivotSyncTest extends TestCase
{
    /**
     * @param string[] $linked
     * @param int[] $wanted
     * @param int[] $deleted
     * @param int[] $inserted
     */
    #[Test]
    #[TestWith([[], [1, 2], [], [1, 2]], 'a new post deletes nothing')]
    #[TestWith([['1', '2'], [2, 1], [], []], 'unchanged')]
    #[TestWith([['1', '2'], [2, 3, 3], [1], [3]], 'one removed and one added')]
    #[TestWith([['1'], [], [1], []], 'all removed')]
    public function only_the_differences_are_written(array $linked, array $wanted, array $deleted, array $inserted): void
    {
        $writtenDeletes = [];
        $writtenInserts = [];
        $select = $this->createStub(Select::class);
        $select->method('from')->willReturnSelf();
        $select->method('where')->willReturnSelf();
        $connection = $this->createStub(AdapterInterface::class);
        $connection->method('select')->willReturn($select);
        $connection->method('fetchCol')->willReturn($linked);
        $connection->method('delete')->willReturnCallback(
            static function (string $table, array $where) use (&$writtenDeletes): int {
                self::assertSame(7, $where['post_id = ?']);
                $writtenDeletes = array_values($where['tag_id IN (?)']);

                return \count($writtenDeletes);
            }
        );
        $connection->method('insertMultiple')->willReturnCallback(
            static function (string $table, array $rows) use (&$writtenInserts): int {
                self::assertSame([7], array_values(array_unique(array_column($rows, 'post_id'))));
                $writtenInserts = array_column($rows, 'tag_id');

                return \count($rows);
            }
        );
        $resource = $this->createStub(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($connection);
        $resource->method('getTableName')->willReturnArgument(0);

        (new TagLinkManager($resource))->sync(7, $wanted);

        self::assertSame($deleted, $writtenDeletes);
        self::assertSame($inserted, $writtenInserts);
    }
}
