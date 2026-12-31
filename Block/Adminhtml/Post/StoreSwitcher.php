<?php

declare(strict_types=1);

namespace MageOS\Blog\Block\Adminhtml\Post;

use Magento\Backend\Block\Store\Switcher;
use MageOS\Blog\ViewModel\Adminhtml\PostVersions;

/**
 * Magento's store view switcher with the version of the post that each store view uses.
 */
class StoreSwitcher extends Switcher
{
    /**
     * @var string
     */
    protected $_template = 'MageOS_Blog::post/store-switcher.phtml';

    /**
     * Hidden for new posts and when there is only one store view.
     */
    public function isShow(): bool
    {
        return !$this->_storeManager->hasSingleStore() && $this->getViewModel()->getPost() !== null;
    }

    public function getViewModel(): PostVersions
    {
        $viewModel = $this->getData('view_model');
        if (!$viewModel instanceof PostVersions) {
            throw new \LogicException('The store view switcher needs its view model.');
        }

        return $viewModel;
    }

    /**
     * The script of the switcher adds the chosen store view.
     */
    public function getSwitchUrl(): string
    {
        return $this->getUrl(
            'mageos_blog/post_version/show',
            ['post_id' => (int) $this->getViewModel()->getPost()?->getPostId()]
        );
    }
}
