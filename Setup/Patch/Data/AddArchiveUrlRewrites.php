<?php

declare(strict_types=1);

namespace MageOS\Blog\Setup\Patch\Data;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use MageOS\Blog\Model\Url\UrlRewriteBuilder;
use MageOS\Blog\Model\Url\UrlRewriteRegenerator;

/**
 * Gives the archive page its URL on a shop that changed its permalinks before the page existed.
 *
 * Without rewrites for the blog pages the front name serves the archive, so there is nothing to add.
 */
class AddArchiveUrlRewrites implements DataPatchInterface
{
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly UrlRewriteRegenerator $regenerator
    ) {
    }

    public function apply(): self
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->resource->getTableName('url_rewrite'), ['url_rewrite_id'])
            ->where('entity_type = ?', UrlRewriteBuilder::ENTITY_TYPE_INDEX)
            ->limit(1);
        if ($connection->fetchOne($select) !== false) {
            $this->regenerator->regenerate(UrlRewriteRegenerator::TYPE_INDEX);
        }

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
