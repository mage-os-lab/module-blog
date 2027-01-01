<?php

declare(strict_types=1);

namespace MageOS\Blog\Block\Sidebar;

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\View\Element\Template;

/**
 * One sidebar widget. Its view model knows what it lists, so it names the cache tags as well.
 */
class Widget extends Template implements IdentityInterface
{
    /**
     * @return string[]
     */
    public function getIdentities(): array
    {
        $viewModel = $this->getData('view_model');

        return $viewModel instanceof IdentityInterface ? $viewModel->getIdentities() : [];
    }
}
