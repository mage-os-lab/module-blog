<?php

declare(strict_types=1);

namespace MageOS\Blog\Api\Data;

use Magento\Framework\Api\SearchResultsInterface;

interface TagSearchResultsInterface extends SearchResultsInterface
{
    /**
     * @return \MageOS\Blog\Api\Data\TagInterface[]
     */
    public function getItems(): array;

    /**
     * @param \MageOS\Blog\Api\Data\TagInterface[] $items
     * @return \MageOS\Blog\Api\Data\TagSearchResultsInterface
     */
    public function setItems(array $items): self;
}
