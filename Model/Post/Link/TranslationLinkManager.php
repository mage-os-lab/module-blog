<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Post\Link;

use MageOS\Blog\Model\Link\AbstractPivotLinkManager;

/**
 * Links posts that are the same article in different languages.
 *
 * The posts form a group: every post has a row for every other one, so a change made on one of them
 * is there on all of them, and deleting a post takes it out of the group through the foreign keys.
 */
class TranslationLinkManager extends AbstractPivotLinkManager
{
    /**
     * Make the group exactly the given post and its translations. Posts that were in a group with one
     * of them and are not listed lose the link. An empty list takes only the given post out.
     *
     * @param int[] $rightIds
     */
    public function sync(int $leftId, array $rightIds): void
    {
        $translationIds = array_values(array_diff(array_unique(array_map('intval', $rightIds)), [$leftId]));
        $members = [$leftId, ...$translationIds];

        $connection = $this->resource->getConnection();
        $table = $this->resource->getTableName($this->pivotTable());
        $connection->delete($table, [$this->leftColumn() . ' IN (?)' => $members]);
        $connection->delete($table, [$this->rightColumn() . ' IN (?)' => $members]);

        $rows = [];
        foreach ($members as $postId) {
            foreach ($members as $translationId) {
                if ($postId !== $translationId) {
                    $rows[] = [$this->leftColumn() => $postId, $this->rightColumn() => $translationId];
                }
            }
        }
        if ($rows !== []) {
            $connection->insertMultiple($table, $rows);
        }
    }

    protected function pivotTable(): string
    {
        return 'mageos_blog_post_translation';
    }

    protected function leftColumn(): string
    {
        return 'post_id';
    }

    protected function rightColumn(): string
    {
        return 'translation_post_id';
    }
}
