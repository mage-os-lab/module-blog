<?php

declare(strict_types=1);

namespace MageOS\Blog\Block\Sidebar;

use Magento\Framework\DataObject;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use MageOS\Blog\Model\Config;

/**
 * The sidebar of the blog pages: its children in the order of the settings.
 *
 * The alias of a child is the name of its settings. Another module can add a block with a
 * `sort_order` argument instead.
 */
class Container extends Template
{
    /**
     * @param array<string, mixed> $data
     */
    public function __construct(Context $context, private readonly Config $config, array $data = [])
    {
        parent::__construct($context, $data);
    }

    /**
     * @return string[] HTML of every widget that has something to show
     */
    public function getWidgetsHtml(): array
    {
        $order = [];
        foreach ($this->getChildNames() as $name) {
            $alias = (string) $this->getLayout()->getElementAlias($name);
            $child = $this->getLayout()->getBlock($name);
            $own = $child instanceof DataObject ? $child->getData('sort_order') : null;
            $order[$alias] = $own === null ? $this->config->getSidebarWidgetSortOrder($alias) : (int) $own;
        }
        asort($order);

        $html = array_map(fn (string $alias): string => trim($this->getChildHtml($alias)), array_keys($order));

        return array_values(array_filter($html, static fn (string $widget): bool => $widget !== ''));
    }
}
