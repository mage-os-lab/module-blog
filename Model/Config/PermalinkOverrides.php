<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Config;

use Magento\Framework\App\ResourceConnection;
use MageOS\Blog\Model\Config;

/**
 * Which website and store view scopes set a permalink segment themselves instead of inheriting it.
 *
 * The scope config only gives the resolved value, which cannot tell an override that happens to
 * equal the parent value from an inherited one.
 */
class PermalinkOverrides
{
    private const PATHS = [
        Config::XML_PATH_PERMALINK_CATEGORY,
        Config::XML_PATH_PERMALINK_TAG,
        Config::XML_PATH_PERMALINK_AUTHOR,
    ];

    /**
     * @var array<string, true>|null "scope|scope_id|path" of every stored permalink value
     */
    private ?array $stored = null;

    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * @param string $scope "default", "websites" or "stores"
     */
    public function isSet(string $path, string $scope, int $scopeId): bool
    {
        if ($this->stored === null) {
            $this->stored = [];
            $connection = $this->resource->getConnection();
            $select = $connection->select()
                ->from($this->resource->getTableName('core_config_data'), ['scope', 'scope_id', 'path'])
                ->where('path IN (?)', self::PATHS);
            foreach ($connection->fetchAll($select) as $row) {
                $this->stored[$row['scope'] . '|' . (int) $row['scope_id'] . '|' . $row['path']] = true;
            }
        }

        return isset($this->stored[$scope . '|' . $scopeId . '|' . $path]);
    }
}
