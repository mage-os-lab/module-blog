<?php

declare(strict_types=1);

namespace MageOS\Blog\Block\Archive;

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\View\Element\Template;
use MageOS\Blog\Block\BlogCacheIdentities;
use MageOS\Blog\ViewModel\Archive\Listing;

class Index extends Template implements IdentityInterface
{
    use BlogCacheIdentities;

    /**
     * @return string[]
     */
    public function getIdentities(): array
    {
        $viewModel = $this->getData('view_model');

        return $viewModel instanceof Listing ? $this->postListIdentities($viewModel->getPosts()) : [];
    }
}
