<?php

declare(strict_types=1);

namespace MageOS\Blog\Api\Management;

use Magento\Framework\Api\SearchCriteriaInterface;
use MageOS\Blog\Api\Data\CategoryInterface;
use MageOS\Blog\Api\Data\CategorySearchResultsInterface;

interface CategoryManagementInterface
{
    /**
     * @param \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
     * @return \MageOS\Blog\Api\Data\CategorySearchResultsInterface
     */
    public function getList(SearchCriteriaInterface $searchCriteria): CategorySearchResultsInterface;

    /**
     * @param int $id
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @return \MageOS\Blog\Api\Data\CategoryInterface
     */
    public function getById(int $id): CategoryInterface;

    /**
     * @param \MageOS\Blog\Api\Data\CategoryInterface $category
     * @throws \Magento\Framework\Exception\LocalizedException
     * @return \MageOS\Blog\Api\Data\CategoryInterface
     */
    public function create(CategoryInterface $category): CategoryInterface;

    /**
     * @param int $id
     * @param \MageOS\Blog\Api\Data\CategoryInterface $category
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @throws \Magento\Framework\Exception\LocalizedException
     * @return \MageOS\Blog\Api\Data\CategoryInterface
     */
    public function update(int $id, CategoryInterface $category): CategoryInterface;

    /**
     * @param int $id
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @return bool
     */
    public function deleteById(int $id): bool;
}
