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
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * @param string[] $entityTypes url_rewrite entity types to look for
     * @param int[] $storeIds
     * @return int[] the store ids among $storeIds with a served row of one of $entityTypes under blog/$segment/
     */
    public function storesServing(string $segment, array $entityTypes, array $storeIds): array
    {
        if ($entityTypes === [] || $storeIds === []) {
            return [];
        }

        $connection = $this->resource->getConnection();
        // "_" is allowed in a segment and is a LIKE wildcard; the segment pattern excludes "%" and "\".
        $prefix = str_replace('_', '\\_', Permalink::ROUTE . '/' . $segment . '/');
        $select = $connection->select()
            ->distinct()
            ->from($this->resource->getTableName('url_rewrite'), ['store_id'])
            ->where('store_id IN (?)', $storeIds)
            ->where('entity_type IN (?)', $entityTypes)
            ->where('redirect_type = ?', 0)
            ->where('request_path LIKE ?', $prefix . '%');

        return array_map('intval', $connection->fetchCol($select));
    }
}
