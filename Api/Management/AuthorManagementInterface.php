<?php

declare(strict_types=1);

namespace MageOS\Blog\Api\Management;

use Magento\Framework\Api\SearchCriteriaInterface;
use MageOS\Blog\Api\Data\AuthorInterface;
use MageOS\Blog\Api\Data\AuthorSearchResultsInterface;

interface AuthorManagementInterface
{
    /**
     * @param \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
     * @return \MageOS\Blog\Api\Data\AuthorSearchResultsInterface
     */
    public function getList(SearchCriteriaInterface $searchCriteria): AuthorSearchResultsInterface;

    /**
     * @param int $id
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @return \MageOS\Blog\Api\Data\AuthorInterface
     */
    public function getById(int $id): AuthorInterface;

    /**
     * @param \MageOS\Blog\Api\Data\AuthorInterface $author
     * @throws \Magento\Framework\Exception\LocalizedException
     * @return \MageOS\Blog\Api\Data\AuthorInterface
     */
    public function create(AuthorInterface $author): AuthorInterface;

    /**
     * @param int $id
     * @param \MageOS\Blog\Api\Data\AuthorInterface $author
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @throws \Magento\Framework\Exception\LocalizedException
     * @return \MageOS\Blog\Api\Data\AuthorInterface
     */
    public function update(int $id, AuthorInterface $author): AuthorInterface;

    /**
     * @param int $id
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @return bool
     */
    public function deleteById(int $id): bool;
}
