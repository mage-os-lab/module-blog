<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Management;

use Magento\Framework\Api\SearchCriteriaInterface;
use MageOS\Blog\Api\AuthorRepositoryInterface;
use MageOS\Blog\Api\Data\AuthorInterface;
use MageOS\Blog\Api\Data\AuthorSearchResultsInterface;
use MageOS\Blog\Api\Management\AuthorManagementInterface;
use MageOS\Blog\Model\AuthorFactory;

class AuthorManagement implements AuthorManagementInterface
{
    private const WRITABLE_FIELDS = [
        AuthorInterface::SLUG,
        AuthorInterface::NAME,
        AuthorInterface::BIO,
        AuthorInterface::AVATAR,
        AuthorInterface::EMAIL,
        AuthorInterface::TWITTER,
        AuthorInterface::LINKEDIN,
        AuthorInterface::WEBSITE,
        AuthorInterface::IS_ACTIVE,
    ];

    public function __construct(
        private readonly AuthorRepositoryInterface $repository,
        private readonly AuthorFactory $factory,
        private readonly EntityWriter $writer,
    ) {
    }

    public function getList(SearchCriteriaInterface $searchCriteria): AuthorSearchResultsInterface
    {
        return $this->repository->getList($searchCriteria);
    }

    public function getById(int $id): AuthorInterface
    {
        return $this->repository->getById($id);
    }

    public function create(AuthorInterface $author): AuthorInterface
    {
        return $this->save($this->factory->create(), $author);
    }

    public function update(int $id, AuthorInterface $author): AuthorInterface
    {
        return $this->save($this->getById($id), $author);
    }

    public function deleteById(int $id): bool
    {
        return $this->repository->deleteById($id);
    }

    private function save(AuthorInterface $target, AuthorInterface $input): AuthorInterface
    {
        $this->writer->apply($target, $input, self::WRITABLE_FIELDS);

        return $this->writer->save(fn () => $this->repository->save($target));
    }
}
