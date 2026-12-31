<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Resolver\Post;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\Resolver\ContextInterface;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\Link\LinkHydrator;
use MageOS\Blog\Model\Resolver\Mapper\PostMapper;
use MageOS\Blog\Model\Resolver\ReadPolicy;
use MageOS\Blog\Model\Resolver\RelationFilterGuard;
use MageOS\Blog\Model\Resolver\SearchCriteria\FilterBuilder;
use MageOS\Blog\Model\Resolver\SearchCriteria\PageArguments;
use MageOS\Blog\Model\Resolver\UidCodec;

class ListResolver implements ResolverInterface
{
    private const FILTER_FIELD_MAP = [
        'id' => 'post_id',
        'title' => 'title',
        'url_key' => 'url_key',
        'author' => 'author_id',
        'status' => 'status',
        'category' => PostInterface::CATEGORY_IDS,
        'tag' => PostInterface::TAG_IDS,
        'publish_date' => 'publish_date',
        'is_featured' => 'is_featured',
        'store' => PostInterface::STORE_IDS,
    ];

    private const SORT_FIELD_MAP = [
        'publish_date' => 'publish_date',
        'is_featured' => 'is_featured',
        'title' => 'title',
        'reading_time' => 'reading_time',
        'id' => 'post_id',
    ];

    public function __construct(
        private readonly PostRepositoryInterface $postRepository,
        private readonly FilterBuilder $filterBuilder,
        private readonly PostMapper $postMapper,
        private readonly ReadPolicy $readPolicy,
        private readonly PageArguments $pageArguments,
        private readonly LinkHydrator $linkHydrator,
        private readonly RelationFilterGuard $relationFilterGuard,
    ) {
    }

    /**
     * @param array<string, mixed>|null $value
     * @param array<string, mixed>|null $args
     * @return array<string, mixed>
     */
    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null,
    ): array {
        return $this->listForParent($context, $args ?? [], []);
    }

    /**
     * The post list every blog GraphQL path shares: the client's filter, sort and page, the read policy,
     * and optionally a constraint to one parent (a category, tag or author) for the nested `posts` fields.
     *
     * The parent constraint is a required filter added after the client filters, so a client filter on the
     * same key can only narrow it, never replace it.
     *
     * @param array<string, mixed> $args
     * @param array<string, int|string> $parentFilter repository field => parent id
     * @return array<string, mixed>
     */
    public function listForParent(ContextInterface $context, array $args, array $parentFilter): array
    {
        $required = $this->readPolicy->postListFilters($context);
        $filter = isset($args['filter']) && \is_array($args['filter'])
            ? $this->relationFilterGuard->restrict(
                $context,
                $args['filter'],
                UidCodec::POST,
                $required[PostInterface::STORE_IDS] ?? null,
            )
            : null;
        $sort = isset($args['sort']) && \is_array($args['sort']) ? $args['sort'] : null;
        ['pageSize' => $pageSize, 'currentPage' => $currentPage] = $this->pageArguments->normalize($args);

        $searchCriteria = $this->filterBuilder->build(
            $filter,
            $sort,
            $pageSize,
            $currentPage,
            self::FILTER_FIELD_MAP + self::SORT_FIELD_MAP,
            array_merge($required, $parentFilter),
        );

        $results = $this->postRepository->getList($searchCriteria);
        $total = $results->getTotalCount();

        // After the read policy filtered the page, so links are only loaded for what the caller may see.
        $entities = $results->getItems();
        $this->linkHydrator->hydratePostRelations($entities);

        $items = array_map(
            fn ($entity) => $this->postMapper->toArray($entity),
            $entities,
        );

        return [
            'items' => $items,
            'page_info' => [
                'page_size' => $pageSize,
                'current_page' => $currentPage,
                'total_pages' => (int) ceil($total / $pageSize),
            ],
            'total_count' => $total,
        ];
    }
}
