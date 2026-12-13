<?php

declare(strict_types=1);

namespace MageOS\Blog\Api\Data;

use Magento\Framework\Api\SearchResultsInterface;

interface CategorySearchResultsInterface extends SearchResultsInterface
{
    /**
     * @return \MageOS\Blog\Api\Data\CategoryInterface[]
     */
    public function getItems(): array;

    /**
     * @param \MageOS\Blog\Api\Data\CategoryInterface[] $items
     * @return \MageOS\Blog\Api\Data\CategorySearchResultsInterface
     */
    public function setItems(array $items): self;
}
