<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Post;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;
use Magento\Framework\DB\Sql\Expression;
use Magento\Framework\Exception\NoSuchEntityException;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\BlogPostStatus;

/**
 * Returns published posts assigned to a category / tag / author, scoped to
 * the current store, newest first. A category starts with its featured posts. Used by the category /
 * tag / author storefront detail ViewModels to populate their post listings, and by the archive and
 * the sidebar, so their counts match the pages they link to.
 */
class PostsByAssignmentProvider
{
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly PostRepositoryInterface $repository,
    ) {
    }

    /**
     * @return PostInterface[]
     */
    public function byCategory(int $categoryId, int $storeId, int $limit = 50, int $page = 1): array
    {
        $select = $this->pivotSelect('mageos_blog_post_category', 'category_id', $categoryId, $storeId)
            ->order('p.is_featured DESC');

        return $this->fetchPage($select, $limit, $page);
    }

    /**
     * @return PostInterface[]
     */
    public function byTag(int $tagId, int $storeId, int $limit = 50, int $page = 1): array
    {
        return $this->load(
            'mageos_blog_post_tag',
            'tag_id',
            $tagId,
            $storeId,
            $limit,
            $page,
        );
    }

    /**
     * Published posts linked to a catalog product, newest first.
     *
     * The pivot's `position` column is deliberately ignored here. It orders the
     * *products within a post*, which is an unrelated merchant intent — reusing
     * it to order posts within a product would surface that arbitrary sequence
     * on the storefront. Recency is the meaningful order for a product page.
     *
     * @return PostInterface[]
     */
    public function byProduct(int $productId, int $storeId, int $limit = 3): array
    {
        return $this->load(
            'mageos_blog_post_related_product',
            'product_id',
            $productId,
            $storeId,
            $limit,
        );
    }

    /**
     * @return PostInterface[]
     */
    public function byAuthor(int $authorId, int $storeId, int $limit = 50, int $page = 1): array
    {
        return $this->fetchPage($this->authorSelect($authorId, $storeId), $limit, $page);
    }

    /**
     * @return PostInterface[]
     */
    public function recent(int $storeId, int $limit): array
    {
        return $this->fetchPage($this->publishedSelect($storeId), $limit, 1);
    }

    /**
     * @param string $from first moment of the period, in UTC
     * @param string $until first moment after it, in UTC
     *
     * @return PostInterface[]
     */
    public function byPeriod(string $from, string $until, int $storeId, int $limit = 50, int $page = 1): array
    {
        return $this->fetchPage($this->periodSelect($from, $until, $storeId), $limit, $page);
    }

    public function countByPeriod(string $from, string $until, int $storeId): int
    {
        return $this->count($this->periodSelect($from, $until, $storeId));
    }

    /**
     * @return string[] publish dates in UTC, newest first, one per post
     */
    public function publishDates(int $storeId): array
    {
        $connection = $this->resource->getConnection();
        $posts = $this->publishedSelect($storeId)->where('p.publish_date IS NOT NULL');

        return $connection->fetchCol(
            $connection->select()->from(['posts' => $posts], ['publish_date'])->order('publish_date DESC')
        );
    }

    /**
     * @return array<int, int> category id => number of posts, without the empty ones
     */
    public function countsByCategory(int $storeId): array
    {
        return $this->countsByLink('mageos_blog_post_category', 'category_id', $storeId);
    }

    /**
     * @return array<int, int> tag id => number of posts, without the empty ones
     */
    public function countsByTag(int $storeId): array
    {
        return $this->countsByLink('mageos_blog_post_tag', 'tag_id', $storeId);
    }

    public function countByCategory(int $categoryId, int $storeId): int
    {
        return $this->count($this->pivotSelect('mageos_blog_post_category', 'category_id', $categoryId, $storeId));
    }

    public function countByTag(int $tagId, int $storeId): int
    {
        return $this->count($this->pivotSelect('mageos_blog_post_tag', 'tag_id', $tagId, $storeId));
    }

    public function countByAuthor(int $authorId, int $storeId): int
    {
        return $this->count($this->authorSelect($authorId, $storeId));
    }

    /**
     * @return PostInterface[]
     */
    private function load(
        string $pivotTable,
        string $idColumn,
        int $id,
        int $storeId,
        int $limit,
        int $page = 1,
    ): array {
        return $this->fetchPage($this->pivotSelect($pivotTable, $idColumn, $id, $storeId), $limit, $page);
    }

    private function pivotSelect(string $pivotTable, string $idColumn, int $id, int $storeId): Select
    {
        return $this->publishedSelect($storeId)
            ->joinInner(
                ['pv' => $this->resource->getTableName($pivotTable)],
                'pv.post_id = p.post_id',
                [],
            )
            ->where('pv.' . $idColumn . ' = ?', $id);
    }

    /**
     * @return array<int, int>
     */
    private function countsByLink(string $pivotTable, string $idColumn, int $storeId): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from(['posts' => $this->publishedSelect($storeId)], [])
            ->joinInner(
                ['pv' => $this->resource->getTableName($pivotTable)],
                'pv.post_id = posts.post_id',
                [$idColumn, 'posts' => new Expression('COUNT(*)')],
            )
            ->group('pv.' . $idColumn);

        return array_map('intval', $connection->fetchPairs($select));
    }

    private function periodSelect(string $from, string $until, int $storeId): Select
    {
        return $this->publishedSelect($storeId)
            ->where('p.publish_date >= ?', $from)
            ->where('p.publish_date < ?', $until);
    }

    private function authorSelect(int $authorId, int $storeId): Select
    {
        return $this->publishedSelect($storeId)->where('p.author_id = ?', $authorId);
    }

    private function publishedSelect(int $storeId): Select
    {
        return $this->resource->getConnection()->select()
            ->distinct()
            ->from(
                ['p' => $this->resource->getTableName('mageos_blog_post')],
                ['post_id', 'publish_date', 'is_featured'],
            )
            ->joinLeft(
                ['s' => $this->resource->getTableName('mageos_blog_post_store')],
                's.post_id = p.post_id',
                [],
            )
            ->where('p.status = ?', BlogPostStatus::Published->value)
            ->where('s.store_id IN (?) OR s.store_id IS NULL', [$storeId, 0]);
    }

    /**
     * @return PostInterface[]
     */
    private function fetchPage(Select $select, int $limit, int $page): array
    {
        // post_id settles equal dates, so no post repeats or goes missing between pages.
        $select->order(['p.publish_date DESC', 'p.post_id DESC'])->limitPage(max(1, $page), $limit);

        return $this->hydrate($this->resource->getConnection()->fetchCol($select));
    }

    private function count(Select $select): int
    {
        $connection = $this->resource->getConnection();

        return (int) $connection->fetchOne(
            $connection->select()->from(['posts' => $select], [new Expression('COUNT(*)')])
        );
    }

    /**
     * @param string[] $postIds
     *
     * @return PostInterface[]
     */
    private function hydrate(array $postIds): array
    {
        $posts = [];
        foreach ($postIds as $postId) {
            try {
                $posts[] = $this->repository->getById((int) $postId);
            } catch (NoSuchEntityException) { // phpcs:ignore Magento2.CodeAnalysis.EmptyBlock.DetectedCatch
                // Post was deleted between pivot-fetch and hydrate; skip.
            }
        }

        return $posts;
    }
}
