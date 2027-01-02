<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Post;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\InputException;
use MageOS\Blog\Api\Data\CategoryInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\Data\TagInterface;

/**
 * Refuses links to things that do not exist before a post, category or tag is saved.
 *
 * The database refuses them too, but with a raw SQL error, and some only when the entity itself is already stored.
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
        $authorIds = array_filter([$post->getAuthorId()], static fn (?int $id): bool => $id !== null);
        $this->check([
            [PostInterface::AUTHOR_ID, $authorIds, 'mageos_blog_author', 'author_id'],
            [PostInterface::STORE_IDS, $post->getStoreIds(), 'store', 'store_id'],
            [PostInterface::CATEGORY_IDS, $post->getCategoryIds(), 'mageos_blog_category', 'category_id'],
            [PostInterface::TAG_IDS, $post->getTagIds(), 'mageos_blog_tag', 'tag_id'],
            [PostInterface::RELATED_POST_IDS, $post->getRelatedPostIds(), 'mageos_blog_post', 'post_id'],
            [PostInterface::RELATED_PRODUCT_IDS, $post->getRelatedProductIds(), 'catalog_product_entity', 'entity_id'],
            [PostInterface::TRANSLATION_IDS, $post->getTranslationIds(), 'mageos_blog_post', 'post_id'],
        ]);
    }

    /**
     * @throws InputException
     */
    public function validateCategory(CategoryInterface $category): void
    {
        $parentIds = array_filter([$category->getParentId()], static fn (?int $id): bool => $id !== null);
        $this->check([
            [CategoryInterface::PARENT_ID, $parentIds, 'mageos_blog_category', 'category_id'],
            [CategoryInterface::STORE_IDS, $category->getStoreIds(), 'store', 'store_id'],
        ]);
    }

    /**
     * @throws InputException
     */
    public function validateTag(TagInterface $tag): void
    {
        $this->check([[TagInterface::STORE_IDS, $tag->getStoreIds(), 'store', 'store_id']]);
    }

    /**
     * @param list<array{string, int[], string, string}> $links
     *
     * @throws InputException
     */
    private function check(array $links): void
    {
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
