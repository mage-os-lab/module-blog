<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Resolver;

use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\Resolver\ContextInterface;
use MageOS\Blog\Model\Resolver\Post\NestedEntityLoader;

/**
 * Decode client IDs before building criteria. A hidden relation must behave like a missing one,
 * even when a visible post is linked to it. The list policy already protects the entity itself.
 */
class RelationFilterGuard
{
    public const MAX_IN_IDS = 50;
    private const NO_MATCH = -1;

    private const RELATIONS = [
        'category' => UidCodec::CATEGORY,
        'parent' => UidCodec::CATEGORY,
        'tag' => UidCodec::TAG,
        'author' => UidCodec::AUTHOR,
    ];

    public function __construct(
        private readonly ReadPolicy $readPolicy,
        private readonly NestedEntityLoader $loader,
        private readonly UidCodec $uidCodec,
        private readonly StoreCodes $storeCodes,
    ) {
    }

    /**
     * @param array<string, mixed> $filter
     * @return array<string, mixed>
     */
    public function restrict(ContextInterface $context, array $filter, string $type, ?int $storeId = null): array
    {
        foreach (['id' => $type] + self::RELATIONS as $key => $kind) {
            $spec = $filter[$key] ?? null;
            if (!\is_array($spec)) {
                continue;
            }

            $ids = [];
            foreach ($this->values($spec) as $value) {
                $id = $this->uidCodec->decode($kind, (string) $value);
                if ($id !== null && ($key === 'id' || $this->canRead($context, $kind, $id))) {
                    $ids[] = $id;
                }
            }
            if ($key === 'parent' && ($spec['include_root'] ?? false)) {
                // FilterBuilder translates the internal root marker to IS NULL.
                $ids[] = 0;
            }
            $filter[$key] = ['in' => $ids ?: [self::NO_MATCH]];
        }

        if (isset($filter['store'])) {
            $ids = [];
            foreach ($this->values($filter['store']) as $code) {
                $id = $this->storeCodes->id((string) $code);
                if ($id !== null && ($storeId === null || $storeId === $id)) {
                    $ids[] = $id;
                }
            }
            // Store filters always include global rows, even for an impossible store ID.
            if ($ids === []) {
                return ['id' => ['eq' => self::NO_MATCH]];
            }
            $filter['store'] = ['in' => $ids];
        }

        return $filter;
    }

    /**
     * @param array<string, mixed> $spec
     * @return string[]
     */
    private function values(array $spec): array
    {
        $values = $spec['in'] ?? [];
        if (\count($values) > self::MAX_IN_IDS) {
            throw new GraphQlInputException(__('The "in" filter accepts at most %1 values.', self::MAX_IN_IDS));
        }
        if (isset($spec['eq'])) {
            $values[] = $spec['eq'];
        }

        return array_unique($values);
    }

    private function canRead(ContextInterface $context, string $kind, int $id): bool
    {
        return match ($kind) {
            UidCodec::CATEGORY => ($category = $this->loader->category($id)) !== null
                && $this->readPolicy->canReadCategory($context, $category),
            UidCodec::TAG => ($tag = $this->loader->tag($id)) !== null
                && $this->readPolicy->canReadTag($context, $tag),
            UidCodec::AUTHOR => ($author = $this->loader->author($id)) !== null
                && $this->readPolicy->canReadAuthor($context, $author),
            default => false,
        };
    }
}
