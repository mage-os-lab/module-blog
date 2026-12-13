<?php

declare(strict_types=1);

namespace MageOS\Blog\Api\Management;

use Magento\Framework\Api\SearchCriteriaInterface;
use MageOS\Blog\Api\Data\TagInterface;
use MageOS\Blog\Api\Data\TagSearchResultsInterface;

interface TagManagementInterface
{
    /**
     * @param \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
     * @return \MageOS\Blog\Api\Data\TagSearchResultsInterface
     */
    public function getList(SearchCriteriaInterface $searchCriteria): TagSearchResultsInterface;

    /**
     * @param int $id
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @return \MageOS\Blog\Api\Data\TagInterface
     */
    public function getById(int $id): TagInterface;

    /**
     * @param \MageOS\Blog\Api\Data\TagInterface $tag
     * @throws \Magento\Framework\Exception\LocalizedException
     * @return \MageOS\Blog\Api\Data\TagInterface
     */
    public function create(TagInterface $tag): TagInterface;

    /**
     * @param int $id
     * @param \MageOS\Blog\Api\Data\TagInterface $tag
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @throws \Magento\Framework\Exception\LocalizedException
     * @return \MageOS\Blog\Api\Data\TagInterface
     */
    public function update(int $id, TagInterface $tag): TagInterface;

    /**
     * @param int $id
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @return bool
     */
    public function deleteById(int $id): bool;
}
