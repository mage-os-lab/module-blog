<?php

declare(strict_types=1);

namespace MageOS\Blog\Api\Data;

use Magento\Framework\Api\SearchResultsInterface;

interface PostSearchResultsInterface extends SearchResultsInterface
{
    /**
     * @return \MageOS\Blog\Api\Data\PostInterface[]
     */
    public function getItems(): array;

    /**
     * @param \MageOS\Blog\Api\Data\PostInterface[] $items
     * @return \MageOS\Blog\Api\Data\PostSearchResultsInterface
     */
    public function setItems(array $items): self;
}
