<?php

declare(strict_types=1);

namespace MageOS\Blog\Api\Data;

use Magento\Framework\Api\SearchResultsInterface;

interface AuthorSearchResultsInterface extends SearchResultsInterface
{
    /**
     * @return \MageOS\Blog\Api\Data\AuthorInterface[]
     */
    public function getItems(): array;

    /**
     * @param \MageOS\Blog\Api\Data\AuthorInterface[] $items
     * @return \MageOS\Blog\Api\Data\AuthorSearchResultsInterface
     */
    public function setItems(array $items): self;
}
