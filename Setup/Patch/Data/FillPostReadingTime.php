<?php

declare(strict_types=1);

namespace MageOS\Blog\Setup\Patch\Data;

use Magento\Framework\DB\Sql\Expression;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use MageOS\Blog\Model\Post\ReadingTime;

/**
 * Posts saved before reading time was calculated have none stored.
 */
class FillPostReadingTime implements DataPatchInterface
{
    private const BATCH = 200;

    public function __construct(
        private readonly ModuleDataSetupInterface $setup,
        private readonly ReadingTime $readingTime
    ) {
    }

    public function apply(): self
    {
        $connection = $this->setup->getConnection();
        $table = $this->setup->getTable('mageos_blog_post');
        $lastId = 0;

        do {
            $rows = $connection->fetchPairs(
                $connection->select()
                    ->from($table, ['post_id', 'content'])
                    ->where('post_id > ?', $lastId)
                    ->where('reading_time IS NULL OR reading_time = 0')
                    ->order('post_id ASC')
                    ->limit(self::BATCH)
            );
            foreach ($rows as $postId => $content) {
                $lastId = (int) $postId;
                $connection->update(
                    $table,
                    [
                        'reading_time' => $this->readingTime->minutes((string) $content),
                        // The post was not edited, so its modification date must not move.
                        'update_time' => new Expression('update_time'),
                    ],
                    ['post_id = ?' => $lastId]
                );
            }
        } while ($rows !== []);

        return $this;
    }

    /**
     * @return string[]
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * @return string[]
     */
    public function getAliases(): array
    {
        return [];
    }
}
