<?php

declare(strict_types=1);

namespace MageOS\Blog\Block\Widget;

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\View\Element\Template;
use Magento\Store\Model\ScopeInterface;
use Magento\Widget\Block\BlockInterface;
use MageOS\Blog\Model\Config;

/**
 * A widget stays on its CMS page when the blog is switched off. It shows nothing then: its links would not open.
 */
abstract class AbstractWidget extends Template implements BlockInterface, IdentityInterface
{
    protected function _toHtml(): string
    {
        return $this->_scopeConfig->isSetFlag(Config::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE)
            ? (string) parent::_toHtml()
            : '';
    }
}
