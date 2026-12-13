<?php

declare(strict_types=1);

namespace MageOS\Blog\Api\Management;

use Magento\Framework\Api\SearchCriteriaInterface;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Api\Data\PostSearchResultsInterface;

interface PostManagementInterface
{
    /**
     * @param \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
     * @return \MageOS\Blog\Api\Data\PostSearchResultsInterface
     */
    public function getList(SearchCriteriaInterface $searchCriteria): PostSearchResultsInterface;

    /**
     * @param int $id
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function getById(int $id): PostInterface;

    /**
     * @param \MageOS\Blog\Api\Data\PostInterface $post
     * @throws \Magento\Framework\Exception\LocalizedException
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function create(PostInterface $post): PostInterface;

    /**
     * @param int $id
     * @param \MageOS\Blog\Api\Data\PostInterface $post
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @throws \Magento\Framework\Exception\LocalizedException
     * @return \MageOS\Blog\Api\Data\PostInterface
     */
    public function update(int $id, PostInterface $post): PostInterface;

    /**
     * @param int $id
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @return bool
     */
    public function deleteById(int $id): bool;
}
