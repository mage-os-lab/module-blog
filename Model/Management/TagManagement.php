<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Management;

use Magento\Framework\Api\SearchCriteriaInterface;
use MageOS\Blog\Api\Data\TagInterface;
use MageOS\Blog\Api\Data\TagSearchResultsInterface;
use MageOS\Blog\Api\Management\TagManagementInterface;
use MageOS\Blog\Api\TagRepositoryInterface;
use MageOS\Blog\Model\Link\LinkHydrator;
use MageOS\Blog\Model\TagFactory;

class TagManagement implements TagManagementInterface
{
    private const WRITABLE_FIELDS = [
        TagInterface::URL_KEY,
        TagInterface::TITLE,
        TagInterface::DESCRIPTION,
        TagInterface::META_TITLE,
        TagInterface::META_DESCRIPTION,
        TagInterface::IS_ACTIVE,
        TagInterface::STORE_IDS,
    ];

    public function __construct(
        private readonly TagRepositoryInterface $repository,
        private readonly TagFactory $factory,
        private readonly EntityWriter $writer,
        private readonly LinkHydrator $links,
    ) {
    }

    public function getList(SearchCriteriaInterface $searchCriteria): TagSearchResultsInterface
    {
        $result = $this->repository->getList($searchCriteria);
        $this->links->hydrateTags($result->getItems());

        return $result;
    }

    public function getById(int $id): TagInterface
    {
        return $this->repository->getById($id);
    }

    public function create(TagInterface $tag): TagInterface
    {
        return $this->save($this->factory->create(), $tag);
    }

    public function update(int $id, TagInterface $tag): TagInterface
    {
        return $this->save($this->getById($id), $tag);
    }

    public function deleteById(int $id): bool
    {
        return $this->repository->deleteById($id);
    }

    private function save(TagInterface $target, TagInterface $input): TagInterface
    {
        $this->writer->apply($target, $input, self::WRITABLE_FIELDS);

        return $this->writer->save(fn () => $this->repository->save($target));
    }
}
