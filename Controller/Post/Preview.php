<?php

declare(strict_types=1);

namespace MageOS\Blog\Controller\Post;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Forward;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Registry;
use Magento\Framework\View\Result\Page;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Api\PostRepositoryInterface;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\Post\PreviewLink;
use MageOS\Blog\Model\Seo\PageHead;
use MageOS\Blog\Model\StoreVisibility;

/**
 * The post page for a link made by PreviewLink. Unlike View it ignores the post's status.
 *
 * blog_post_preview.xml keeps the page out of the full page cache.
 */
class Preview implements HttpGetActionInterface
{
    public function __construct(
        private readonly ResultFactory $resultFactory,
        private readonly RequestInterface $request,
        private readonly Config $config,
        private readonly PostRepositoryInterface $repository,
        private readonly Registry $registry,
        private readonly StoreManagerInterface $storeManager,
        private readonly StoreVisibility $storeVisibility,
        private readonly PreviewLink $previewLink,
        private readonly PageHead $pageHead
    ) {
    }

    public function execute(): ResultInterface
    {
        $postId = (int) $this->request->getParam('id');
        $token = $this->request->getParam('token');
        $storeId = (int) $this->storeManager->getStore()->getId();

        if (!$this->config->isEnabled()
            || !\is_string($token)
            || !$this->previewLink->isValid($postId, $storeId, (int) $this->request->getParam('expires'), $token)
        ) {
            return $this->notFound();
        }

        try {
            $post = $this->repository->getById($postId);
        } catch (NoSuchEntityException) {
            return $this->notFound();
        }

        if (!$this->storeVisibility->isVisible($post->getStoreIds(), $storeId)) {
            return $this->notFound();
        }

        $this->registry->register(View::REGISTRY_KEY, $post);

        /** @var Page $page */
        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $this->pageHead->setTitle($page->getConfig(), $post->getMetaTitle(), (string) $post->getTitle());
        $page->getConfig()->setRobots('NOINDEX,NOFOLLOW');
        $page->setHeader('X-Robots-Tag', 'noindex, nofollow', true);

        return $page;
    }

    private function notFound(): Forward
    {
        /** @var Forward $forward */
        $forward = $this->resultFactory->create(ResultFactory::TYPE_FORWARD);
        return $forward->forward('noroute');
    }
}
