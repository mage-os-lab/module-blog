<?php

declare(strict_types=1);

namespace MageOS\Blog\Plugin\Magento\Theme\Block\Html;

use Magento\Theme\Block\Html\Topmenu as TopmenuBlock;
use MageOS\Blog\Model\Menu\BlogMenu;

/**
 * Adds the blog to the main menu of Luma and the themes based on it.
 */
class Topmenu
{
    public function __construct(private readonly BlogMenu $blogMenu)
    {
    }

    /**
     * @return null
     */
    public function beforeGetHtml(TopmenuBlock $subject)
    {
        $this->blogMenu->addTo($subject->getMenu());

        return null;
    }

    /**
     * @param string[] $result
     * @return string[]
     */
    public function afterGetIdentities(TopmenuBlock $subject, array $result): array
    {
        return array_values(array_unique([...$result, ...$this->blogMenu->getIdentities()]));
    }
}
