<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Resolver\SearchCriteria;

use Magento\Framework\Api\FilterBuilder as ApiFilterBuilder;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SortOrder;
use Magento\Framework\Api\SortOrderBuilder;
use MageOS\Blog\Api\Data\CategoryInterface;

/**
 * Builds a SearchCriteria from a GraphQL filter/sort/pagination argument set.
 */
class FilterBuilder
{
    public function __construct(
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly ApiFilterBuilder $filterBuilder,
        private readonly SortOrderBuilder $sortOrderBuilder,
    ) {
    }

    /**
     * The required filters are what the result must match whatever the client asked for. Each one gets
     * its own filter group: groups are AND-ed while filters inside a group are OR-ed, so a client filter
     * can narrow a required one but never widen it.
     *
     * @param array<string, mixed>|null $filter
     * @param array<string, string>|null $sort
     * @param array<string, string> $fieldMap
     * @param array<string, int|string> $requiredFilters repository field => value
     */
    public function build(
        ?array $filter,
        ?array $sort,
        int $pageSize,
        int $currentPage,
        array $fieldMap,
        array $requiredFilters = [],
    ): SearchCriteriaInterface {
        if ($filter !== null) {
            foreach ($filter as $graphqlField => $spec) {
                if (!isset($fieldMap[$graphqlField])) {
                    // unknown field — ignore
                    continue;
                }
                if (!\is_array($spec)) {
                    continue;
                }
                $filters = $this->buildFiltersForSpec($fieldMap[$graphqlField], $spec);
                if ($filters !== []) {
                    $this->searchCriteriaBuilder->addFilters($filters);
                }
            }
        }

        foreach ($requiredFilters as $repositoryField => $value) {
            $this->searchCriteriaBuilder->addFilter($repositoryField, $value);
        }

        if ($sort !== null) {
            foreach ($sort as $graphqlField => $direction) {
                if (!isset($fieldMap[$graphqlField])) {
                    // unknown field — ignore
                    continue;
                }
                $sortOrder = $this->sortOrderBuilder
                    ->setField($fieldMap[$graphqlField])
                    ->setDirection($this->normalizeDirection((string) $direction))
                    ->create();
                $this->searchCriteriaBuilder->addSortOrder($sortOrder);
            }
        }

        $this->searchCriteriaBuilder->setPageSize($pageSize);
        $this->searchCriteriaBuilder->setCurrentPage($currentPage);

        return $this->searchCriteriaBuilder->create();
    }

    /**
     * @param array<string, mixed> $spec
     * @return list<\Magento\Framework\Api\Filter>
     */
    private function buildFiltersForSpec(string $repositoryField, array $spec): array
    {
        $filters = [];

        // Custom pivot filters apply immediately. Emit one condition so eq and in stay alternatives
        // even on those fields. Required filters still go into their own groups.
        if (isset($spec['eq'], $spec['in']) && \is_array($spec['in'])) {
            $spec['in'][] = $spec['eq'];
            unset($spec['eq']);
        }

        // The API uses 0 for the root. The self-referencing parent column stores it as NULL.
        if ($repositoryField === CategoryInterface::PARENT_ID
            && (($spec['eq'] ?? null) === 0 || \in_array(0, $spec['in'] ?? [], true))
        ) {
            $filters[] = $this->filterBuilder
                ->setField($repositoryField)
                ->setConditionType('null')
                ->setValue('1')
                ->create();
        }

        if (\array_key_exists('eq', $spec) && $spec['eq'] !== null) {
            $filters[] = $this->filterBuilder
                ->setField($repositoryField)
                ->setConditionType('eq')
                ->setValue($spec['eq'])
                ->create();
        }

        if (\array_key_exists('in', $spec) && \is_array($spec['in'])) {
            $filters[] = $this->filterBuilder
                ->setField($repositoryField)
                ->setConditionType('in')
                ->setValue($spec['in'])
                ->create();
        }

        if (\array_key_exists('match', $spec) && $spec['match'] !== null) {
            // TODO: honor match_type (FULL/PARTIAL) in v1.1 — v1 always uses partial LIKE.
            $filters[] = $this->filterBuilder
                ->setField($repositoryField)
                ->setConditionType('like')
                ->setValue('%' . $spec['match'] . '%')
                ->create();
        }

        // Magento's FilterProcessor combines from/to into one inclusive range.
        foreach (['from', 'to'] as $bound) {
            if (isset($spec[$bound])) {
                $filters[] = $this->filterBuilder
                    ->setField($repositoryField)
                    ->setConditionType($bound)
                    ->setValue($spec[$bound])
                    ->create();
            }
        }

        return $filters;
    }

    private function normalizeDirection(string $direction): string
    {
        $upper = strtoupper($direction);

        return $upper === SortOrder::SORT_DESC ? SortOrder::SORT_DESC : SortOrder::SORT_ASC;
    }
}
