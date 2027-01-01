<?php

declare(strict_types=1);

namespace MageOS\Blog\ViewModel\Sidebar;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use MageOS\Blog\Model\Url\Permalink;

class SearchBox implements ArgumentInterface
{
    public function __construct(
        private readonly RequestInterface $request,
        private readonly UrlInterface $urlBuilder,
        private readonly Permalink $permalink
    ) {
    }

    public function getActionUrl(): string
    {
        return $this->urlBuilder->getUrl('', ['_direct' => $this->permalink->getSearchPath()]);
    }

    /**
     * The current search, so the visitor can change it.
     */
    public function getQuery(): string
    {
        $query = $this->request->getParam('q', '');

        return \is_string($query) ? trim($query) : '';
    }
}
