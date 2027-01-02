<?php

declare(strict_types=1);

namespace MageOS\Blog\Block\Adminhtml\Post\Edit;

use Magento\Backend\Block\Widget\Context;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;
use Magento\Ui\Component\Control\Container;
use MageOS\Blog\Api\Data\PostInterface;
use MageOS\Blog\Model\Post\PreviewStores;

/**
 * Opens the last saved version of the post on the storefront, published or not.
 *
 * With several store views to choose from, the arrow next to the button lists them.
 */
class PreviewButton implements ButtonProviderInterface
{
    public function __construct(
        private readonly Context $context,
        private readonly Registry $registry,
        private readonly PreviewStores $previewStores
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function getButtonData(): array
    {
        $post = $this->registry->registry('mageos_blog_post');
        if (!$post instanceof PostInterface) {
            return [];
        }

        $options = [];
        foreach ($this->previewStores->forPost($post) as $storeId => $store) {
            $options[] = [
                'label' => (string) $store->getName(),
                'data_attribute' => $this->openPreview((int) $post->getPostId(), $storeId),
            ];
        }
        if ($options === []) {
            return [];
        }

        $button = [
            'label' => (string) __('Preview'),
            'title' => (string) __('Open the last saved version in a new tab'),
            'class' => 'preview',
            'data_attribute' => $options[0]['data_attribute'],
            'sort_order' => 30,
        ];
        if (\count($options) > 1) {
            $button['class_name'] = Container::SPLIT_BUTTON;
            $button['options'] = $options;
            $button['dropdown_button_aria_label'] = (string) __('Choose the store view to preview');
        }

        return $button;
    }

    /**
     * @return array<string, mixed>
     */
    private function openPreview(int $postId, int $storeId): array
    {
        $url = $this->context->getUrlBuilder()->getUrl(
            '*/*/preview',
            ['post_id' => $postId, 'store_id' => $storeId]
        );

        return ['mage-init' => ['MageOS_Blog/js/post/open-preview' => ['url' => $url]]];
    }
}
