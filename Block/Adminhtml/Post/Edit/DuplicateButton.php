<?php

declare(strict_types=1);

namespace MageOS\Blog\Block\Adminhtml\Post\Edit;

use Magento\Backend\Block\Widget\Context;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;

class DuplicateButton implements ButtonProviderInterface
{
    public function __construct(
        private readonly Context $context,
        private readonly RequestInterface $request
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function getButtonData(): array
    {
        $postId = (int) $this->request->getParam('post_id');
        if ($postId <= 0) {
            return [];
        }

        return [
            'label' => (string) __('Duplicate'),
            'class' => 'duplicate',
            // The last argument sends it as a POST request with the form key.
            'on_click' => \sprintf(
                "deleteConfirm('%s', '%s', {data: {}})",
                $this->context->getEscaper()->escapeJs(
                    (string) __('This copies the last saved version. Changes you have not saved are lost.')
                ),
                $this->context->getUrlBuilder()->getUrl('*/*/duplicate', ['post_id' => $postId])
            ),
            'sort_order' => 25,
        ];
    }
}
