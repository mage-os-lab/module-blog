<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Url;

use Magento\Framework\App\ResourceConnection;

/**
 * Which store views still serve pages of a blog entity type under a permalink segment.
 *
 * Only served rows (redirect_type 0) count. Redirects left on a segment give way to the page that
 * takes their request path, see RedirectBuilder::releasePathsHeldByRedirects().
 */
class SegmentUsage
{
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly Permalink $permalink,
    ) {
    }

    /**
     * @param string[] $entityTypes url_rewrite entity types to look for
     * @param int[] $storeIds
     * @return int[] the store ids among $storeIds with a served row of one of $entityTypes under
     *     <route>/$segment/, the route being that store view's own
     */
    public function storesServing(string $segment, array $entityTypes, array $storeIds): array
    {
        if ($entityTypes === [] || $storeIds === []) {
            return [];
        }

        $connection = $this->resource->getConnection();
        $byStore = [];
        foreach ($storeIds as $storeId) {
            // "_" is allowed in a segment and is a LIKE wildcard; the segment pattern excludes "%" and "\".
            $prefix = str_replace('_', '\\_', $this->permalink->getIndexPath($storeId) . '/' . $segment . '/');
            $byStore[] = $connection->quoteInto('store_id = ?', $storeId)
                . ' AND ' . $connection->quoteInto('request_path LIKE ?', $prefix . '%');
        }

        $select = $connection->select()
            ->distinct()
            ->from($this->resource->getTableName('url_rewrite'), ['store_id'])
            ->where('entity_type IN (?)', $entityTypes)
            ->where('redirect_type = ?', 0)
            ->where('(' . implode(') OR (', $byStore) . ')');

        return array_map('intval', $connection->fetchCol($select));
    }
}
