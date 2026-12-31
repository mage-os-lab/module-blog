<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Post;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\InputException;
use MageOS\Blog\Api\Data\PostInterface;

/**
 * Refuses links to things that do not exist before the post is saved.
 *
 * The database refuses them too, but only when the post itself is already stored.
 */
class LinkValidator
{
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * @throws InputException
     */
    public function validate(PostInterface $post): void
    {
        $links = [
            [PostInterface::STORE_IDS, $post->getStoreIds(), 'store', 'store_id'],
            [PostInterface::CATEGORY_IDS, $post->getCategoryIds(), 'mageos_blog_category', 'category_id'],
            [PostInterface::TAG_IDS, $post->getTagIds(), 'mageos_blog_tag', 'tag_id'],
            [PostInterface::RELATED_POST_IDS, $post->getRelatedPostIds(), 'mageos_blog_post', 'post_id'],
            [PostInterface::RELATED_PRODUCT_IDS, $post->getRelatedProductIds(), 'catalog_product_entity', 'entity_id'],
        ];
        foreach ($links as [$field, $ids, $table, $column]) {
            $unknown = array_diff($ids, $this->existing($ids, $table, $column));
            if ($unknown !== []) {
                throw new InputException(__('Unknown ID in "%1": %2', $field, implode(', ', $unknown)));
            }
        }
    }

    /**
     * @param int[] $ids
     * @return int[]
     */
    private function existing(array $ids, string $table, string $column): array
    {
        if ($ids === []) {
            return [];
        }

        $connection = $this->resource->getConnection();

        return array_map('intval', $connection->fetchCol(
            $connection->select()
                ->from($this->resource->getTableName($table), [$column])
                ->where($column . ' IN (?)', $ids)
        ));
    }
}
