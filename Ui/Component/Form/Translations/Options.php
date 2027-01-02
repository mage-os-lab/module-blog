<?php

declare(strict_types=1);

namespace MageOS\Blog\Ui\Component\Form\Translations;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Model\Post\Link\StoreLinkManager;

/**
 * Options for the post form's `translation_ids` picker: every other post, whatever its status, with its
 * store views next to the title because translations often have similar titles.
 */
class Options implements OptionSourceInterface
{
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly RequestInterface $request,
        private readonly StoreLinkManager $storeLinks,
        private readonly StoreManagerInterface $storeManager,
    ) {
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function toOptionArray(): array
    {
        $connection = $this->resource->getConnection();
        $titles = $connection->fetchPairs(
            $connection->select()
                ->from($this->resource->getTableName('mageos_blog_post'), ['post_id', 'title'])
                ->where('post_id <> ?', (int) $this->request->getParam('post_id'))
                ->order('post_id DESC')
        );
        $storeIds = $this->storeLinks->getLinkedIdsForMany(array_keys($titles));

        $options = [];
        foreach ($titles as $postId => $title) {
            $options[] = [
                'value' => (string) $postId,
                'label' => \sprintf('%s (%s)', $title, $this->storeNames($storeIds[(int) $postId])),
            ];
        }

        return $options;
    }

    /**
     * @param int[] $storeIds
     */
    private function storeNames(array $storeIds): string
    {
        if ($storeIds === [] || \in_array(0, $storeIds, true)) {
            return (string) __('All Store Views');
        }

        $names = [];
        foreach ($this->storeManager->getStores() as $store) {
            if (\in_array((int) $store->getId(), $storeIds, true)) {
                $names[] = (string) $store->getName();
            }
        }

        return implode(', ', $names);
    }
}
