<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Resolver\Category;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use MageOS\Blog\Api\CategoryRepositoryInterface;
use MageOS\Blog\Api\Data\CategoryInterface;
use MageOS\Blog\Model\Resolver\Mapper\CategoryMapper;
use MageOS\Blog\Model\Resolver\ReadPolicy;
use MageOS\Blog\Model\Resolver\RelationFilterGuard;
use MageOS\Blog\Model\Resolver\SearchCriteria\FilterBuilder;
use MageOS\Blog\Model\Resolver\SearchCriteria\PageArguments;
use MageOS\Blog\Model\Resolver\UidCodec;

class ListResolver implements ResolverInterface
{
    private const FILTER_FIELD_MAP = [
        'id' => 'category_id',
        'title' => 'title',
        'url_key' => 'url_key',
        'parent' => 'parent_id',
        'is_active' => 'is_active',
        'include_in_menu' => 'include_in_menu',
        'store' => CategoryInterface::STORE_IDS,
    ];

    private const SORT_FIELD_MAP = [
        'title' => 'title',
        'position' => 'position',
        'id' => 'category_id',
    ];

    public function __construct(
        private readonly CategoryRepositoryInterface $categoryRepository,
        private readonly FilterBuilder $filterBuilder,
        private readonly CategoryMapper $categoryMapper,
        private readonly ReadPolicy $readPolicy,
        private readonly PageArguments $pageArguments,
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
        $args ??= [];
        $required = $this->readPolicy->categoryListFilters($context);
        $filter = isset($args['filter']) && \is_array($args['filter'])
            ? $this->relationFilterGuard->restrict(
                $context,
                $args['filter'],
                UidCodec::CATEGORY,
                $required[CategoryInterface::STORE_IDS] ?? null,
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
            $required,
        );

        $results = $this->categoryRepository->getList($searchCriteria);
        $total = $results->getTotalCount();

        $items = array_map(
            fn ($entity) => $this->categoryMapper->toArray($entity),
            $results->getItems(),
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
