<?php

declare(strict_types=1);

namespace MageOS\Blog\Controller\Archive;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Forward;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\View\Result\Page;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\Post\ArchiveMonths;
use MageOS\Blog\Model\Seo\PageHead;
use MageOS\Blog\Model\Url\Permalink;

/**
 * The posts of one month, or all months when none is given.
 */
class Index implements HttpGetActionInterface
{
    public function __construct(
        private readonly ResultFactory $resultFactory,
        private readonly RequestInterface $request,
        private readonly Config $config,
        private readonly StoreManagerInterface $storeManager,
        private readonly ArchiveMonths $archiveMonths,
        private readonly PageHead $pageHead,
        private readonly Permalink $permalink
    ) {
    }

    public function execute(): ResultInterface
    {
        $requested = $this->request->getParam('month');
        $month = $this->archiveMonths->parse($requested);
        if (!$this->config->isEnabled() || ($requested !== null && $month === null)) {
            /** @var Forward $forward */
            $forward = $this->resultFactory->create(ResultFactory::TYPE_FORWARD);

            return $forward->forward('noroute');
        }

        /** @var Page $page */
        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        if ($month === null) {
            $page->getConfig()->getTitle()->set((string) __('Blog archive'));
            $this->pageHead->setCanonical($page->getConfig(), $this->permalink->getArchivePath());

            return $page;
        }

        $storeId = (int) $this->storeManager->getStore()->getId();
        $page->getConfig()->getTitle()->set(
            (string) __('Blog archive — %1', $this->archiveMonths->getLabel($month, $storeId))
        );
        // Every post is on the blog home and its category page already.
        $this->pageHead->setRobots($page->getConfig(), 'NOINDEX,FOLLOW');

        return $page;
    }
}
