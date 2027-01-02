<?php

declare(strict_types=1);

namespace MageOS\Blog\Controller\Adminhtml\Post;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use MageOS\Blog\Ui\Component\Form\RelatedProducts\Options;

/**
 * Search behind the post form's Related Products picker.
 */
class SearchProducts extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'MageOS_Blog::post';

    private const MAX_PAGE_SIZE = 100;

    public function __construct(
        Context $context,
        private readonly Options $options
    ) {
        parent::__construct($context);
    }

    public function execute(): ResultInterface
    {
        $searchKey = $this->getRequest()->getParam('searchKey', '');
        $page = max(1, (int) $this->getRequest()->getParam('page', 1));
        $limit = min(self::MAX_PAGE_SIZE, max(1, (int) $this->getRequest()->getParam('limit', 30)));

        /** @var Json $result */
        $result = $this->resultFactory->create(ResultFactory::TYPE_JSON);

        return $result->setData(
            $this->options->search(\is_string($searchKey) ? trim($searchKey) : '', $page, $limit)
        );
    }
}
