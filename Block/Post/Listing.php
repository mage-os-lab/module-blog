<?php

declare(strict_types=1);

namespace MageOS\Blog\Block\Post;

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\View\Element\Template;
use Magento\Theme\Block\Html\Title;
use MageOS\Blog\Block\BlogCacheIdentities;
use MageOS\Blog\ViewModel\Post\Listing as PostListing;

class Listing extends Template implements IdentityInterface
{
    use BlogCacheIdentities;

    /**
     * The heading is the title of the blog, not the meta title the page head carries.
     */
    protected function _prepareLayout()
    {
        $viewModel = $this->getData('view_model');
        $heading = $this->getLayout()->getBlock('page.main.title');
        if ($viewModel instanceof PostListing && $heading instanceof Title) {
            $heading->setPageTitle($viewModel->getTitle());
        }

        return parent::_prepareLayout();
    }

    /**
     * @return string[]
     */
    public function getIdentities(): array
    {
        $viewModel = $this->getData('view_model');

        return $viewModel instanceof PostListing
            ? $this->postListIdentities($viewModel->getItems())
            : [];
    }
}
