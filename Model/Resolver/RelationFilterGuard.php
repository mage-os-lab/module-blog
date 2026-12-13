<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Resolver;

use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\Resolver\ContextInterface;
use MageOS\Blog\Model\Resolver\Post\NestedEntityLoader;

/**
 * Keeps a list filter from being used to read or detect an entity the caller may not read.
 *
 * A filter on a category, tag or author id (or a parent category id) that the caller may not read
 * is rewritten to an id that matches nothing, which is exactly what an id that does not exist gives.
 * Without this a visitor could list the published posts of a hidden category or author, and tell
 * a hidden id from a missing one by the empty result.
 */
class RelationFilterGuard
{
    public const KIND_CATEGORY = 'category';
    public const KIND_TAG = 'tag';
    public const KIND_AUTHOR = 'author';

    /** Largest `in` list a caller may send; every distinct id costs a repository load. */
    public const MAX_IN_IDS = 50;

    /** Matches no row, and is never a real id. */
    private const NO_MATCH = -1;

    public function __construct(
        private readonly ReadPolicy $readPolicy,
        private readonly NestedEntityLoader $loader,
    ) {
    }

    /**
     * @param array<string, mixed> $filter filter input, keyed by legacy filter key
     * @param array<string, string> $relations filter key => KIND_*
     * @return array<string, mixed>
     */
    public function restrict(ContextInterface $context, array $filter, array $relations): array
    {
        foreach ($relations as $key => $kind) {
            if (!isset($filter[$key]) || !\is_array($filter[$key])) {
                continue;
            }
            $spec = $filter[$key];
            if (isset($spec['in']) && \is_array($spec['in'])) {
                if (\count($spec['in']) > self::MAX_IN_IDS) {
                    throw new GraphQlInputException(
                        __('The "in" filter accepts at most %1 values.', self::MAX_IN_IDS)
                    );
                }
                $ids = [];
                foreach (array_unique($spec['in']) as $id) {
                    $ids[] = $this->readableId($context, $kind, $id);
                }
                $spec['in'] = array_values(array_unique($ids));
            }
            if (isset($spec['eq'])) {
                $spec['eq'] = $this->readableId($context, $kind, $spec['eq']);
            }
            $filter[$key] = $spec;
        }

        return $this->restrictStores($filter);
    }

    /**
     * addStoreFilter always includes global assignments. An empty set of requested stores
     * must match no rows, and casting a malformed store ID to 0 would select global rows.
     *
     * @param array<string, mixed> $filter
     * @return array<string, mixed>
     */
    private function restrictStores(array $filter): array
    {
        $store = $filter['store_id'] ?? [];
        if (!isset($store['eq']) && !isset($store['in'])) {
            return $filter;
        }

        $ids = $store['in'] ?? [];
        if (isset($store['eq'])) {
            $ids[] = $store['eq'];
        }
        $ids = array_values(array_filter($ids, $this->isId(...)));
        if ($ids === []) {
            return ['id' => ['eq' => self::NO_MATCH]];
        }
        $filter['store_id'] = ['in' => $ids];

        return $filter;
    }

    private function isId(mixed $value): bool
    {
        return (\is_int($value) || \is_string($value)) && ctype_digit((string) $value);
    }

    private function readableId(ContextInterface $context, string $kind, mixed $value): int
    {
        if (!$this->isId($value)) {
            return self::NO_MATCH;
        }
        $id = (int) $value;
        if ($id === 0 && $kind === self::KIND_CATEGORY) {
            // The root: a parent filter of 0 means "top level", there is no category 0 to hide.
            return 0;
        }

        // The same filter can run once per parent in a nested list. Share entity loads with the
        // nested fields, but always check visibility for the current caller.
        $readable = match ($kind) {
            self::KIND_CATEGORY => ($category = $this->loader->category($id)) !== null
                && $this->readPolicy->canReadCategory($context, $category),
            self::KIND_TAG => ($tag = $this->loader->tag($id)) !== null
                && $this->readPolicy->canReadTag($context, $tag),
            self::KIND_AUTHOR => ($author = $this->loader->author($id)) !== null
                && $this->readPolicy->canReadAuthor($context, $author),
            default => false,
        };

        return $readable ? $id : self::NO_MATCH;
    }
}
