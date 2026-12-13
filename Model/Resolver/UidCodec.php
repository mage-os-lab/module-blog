<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Resolver;

use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\Uid;
use MageOS\Blog\Model\Url\UrlRewriteBuilder;

/**
 * Blog IDs are scoped to a type because primary keys overlap across tables.
 */
class UidCodec
{
    public const POST = 'blogpost';
    public const CATEGORY = 'blogcategory';
    public const TAG = 'blogtag';
    public const AUTHOR = 'blogauthor';

    public const REWRITE_TYPES = [
        UrlRewriteBuilder::ENTITY_TYPE_POST => self::POST,
        UrlRewriteBuilder::ENTITY_TYPE_CATEGORY => self::CATEGORY,
        UrlRewriteBuilder::ENTITY_TYPE_TAG => self::TAG,
        UrlRewriteBuilder::ENTITY_TYPE_AUTHOR => self::AUTHOR,
    ];

    // All four blog primary keys are INT UNSIGNED.
    private const MAX_ID = 4294967295;

    public function __construct(private readonly Uid $uid)
    {
    }

    public function encode(string $type, int $id): string
    {
        return $this->uid->encode($type . '/' . $id);
    }

    /**
     * A malformed ID behaves like a missing entity on read paths.
     */
    public function decode(string $type, string $value): ?int
    {
        // The longest value is base64("blogcategory/4294967295").
        if ($value === '' || \strlen($value) > 32 || !$this->uid->isValidBase64($value)) {
            return null;
        }

        $decoded = (string) $this->uid->decode($value);
        $prefix = $type . '/';
        if (!str_starts_with($decoded, $prefix)) {
            return null;
        }

        $key = substr($decoded, \strlen($prefix));
        if (preg_match('/\A[1-9][0-9]{0,9}\z/', $key) !== 1 || (int) $key > self::MAX_ID) {
            return null;
        }

        return (int) $key;
    }

    public function requireId(string $type, string $value): int
    {
        return $this->decode($type, $value)
            ?? throw new GraphQlInputException(__('Invalid ID for the requested blog entity type.'));
    }
}
