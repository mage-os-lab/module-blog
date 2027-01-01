<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Url;

use Magento\Framework\App\ResourceConnection;

/**
 * Which store views already use the request paths a permalink change would move blog pages to.
 *
 * Blog redirects never count: they give way to the page that takes their request path, see
 * RedirectBuilder::releasePathsHeldByRedirects().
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
     *               <route>/$segment/, the route being that store view's own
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

    /**
     * Store views where another rewrite already holds $route, the path the blog home page would move to.
     *
     * @param int[] $storeIds
     * @return int[]
     */
    public function storesHoldingRoute(string $route, array $storeIds): array
    {
        $paths = [];
        foreach ($storeIds as $storeId) {
            $paths[$storeId] = $route;
        }

        return $this->storesHolding($paths, UrlRewriteBuilder::ENTITY_TYPE_INDEX);
    }

    /**
     * Store views where another rewrite already holds <route>/$segment, the path the blog search
     * page would move to. It sits on the same level as the post URL keys.
     *
     * @param int[] $storeIds
     * @return int[]
     */
    public function storesHoldingSearchPath(string $segment, array $storeIds): array
    {
        return $this->storesHoldingPage($segment, $storeIds, UrlRewriteBuilder::ENTITY_TYPE_SEARCH);
    }

    /**
     * The same for the blog archive page.
     *
     * @param int[] $storeIds
     * @return int[]
     */
    public function storesHoldingArchivePath(string $segment, array $storeIds): array
    {
        return $this->storesHoldingPage($segment, $storeIds, UrlRewriteBuilder::ENTITY_TYPE_ARCHIVE);
    }

    /**
     * @param int[] $storeIds
     * @return int[]
     */
    private function storesHoldingPage(string $segment, array $storeIds, string $ownType): array
    {
        $paths = [];
        foreach ($storeIds as $storeId) {
            $paths[$storeId] = $this->permalink->getIndexPath($storeId) . '/' . $segment;
        }

        return $this->storesHolding($paths, $ownType);
    }

    /**
     * @param array<int, string> $pathByStore store id => request path the page would move to
     * @param string $ownType entity type of the page moving: its own rows are replaced, so they never block
     * @return int[] store ids among the keys of $pathByStore where a row of another module, or a
     *               served row of another blog page, has that request path
     */
    private function storesHolding(array $pathByStore, string $ownType): array
    {
        if ($pathByStore === []) {
            return [];
        }

        $connection = $this->resource->getConnection();
        $byStore = [];
        foreach ($pathByStore as $storeId => $path) {
            $byStore[] = $connection->quoteInto('store_id = ?', $storeId)
                . ' AND ' . $connection->quoteInto('request_path = ?', $path);
        }

        $blogRedirect = $connection->quoteInto('entity_type IN (?)', UrlRewriteBuilder::ENTITY_TYPES)
            . ' AND redirect_type > 0';
        $select = $connection->select()
            ->distinct()
            ->from($this->resource->getTableName('url_rewrite'), ['store_id'])
            ->where('entity_type <> ?', $ownType)
            ->where('NOT (' . $blogRedirect . ')')
            ->where('(' . implode(') OR (', $byStore) . ')');

        return array_map('intval', $connection->fetchCol($select));
    }
}
