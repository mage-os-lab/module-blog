<?php

declare(strict_types=1);

namespace MageOS\Blog\Ui\Component\Form\RelatedProducts;

use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Product\Collection;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\DB\Helper as DbHelper;
use MageOS\Blog\Model\Post\Link\RelatedProductLinkManager;

/**
 * Options for the post-edit form's `related_product_ids` picker.
 *
 * The form is loaded with only the products already linked to the post; the rest of
 * the catalog is found through search(), so its size does not matter.
 *
 * Values are strings because the form data holds strings and ui-select compares strictly.
 */
class Options implements OptionSourceInterface
{
    public function __construct(
        private readonly CollectionFactory $collectionFactory,
        private readonly RelatedProductLinkManager $productLinks,
        private readonly RequestInterface $request,
        private readonly DbHelper $dbHelper,
    ) {
    }

    /**
     * @return array<int, array{value: string, label: string, path: string}>
     */
    public function toOptionArray(): array
    {
        $postId = (int) $this->request->getParam('post_id');
        $productIds = $postId > 0 ? $this->productLinks->getLinkedIds($postId) : [];
        if ($productIds === []) {
            return [];
        }

        $collection = $this->collectionFactory->create();
        $collection->addAttributeToSelect('name')->addIdFilter($productIds);

        return $this->toOptions($collection);
    }

    /**
     * @return array{options: array<int, array{value: string, label: string, path: string}>, total: int}
     */
    public function search(string $term, int $page, int $limit): array
    {
        $collection = $this->collectionFactory->create();
        $collection->addAttributeToSelect('name')
            ->addAttributeToFilter('visibility', ['in' => [
                Visibility::VISIBILITY_IN_CATALOG,
                Visibility::VISIBILITY_IN_SEARCH,
                Visibility::VISIBILITY_BOTH,
            ]])
            ->setOrder('entity_id', Collection::SORT_ORDER_ASC)
            ->setPageSize($limit)
            ->setCurPage($page);
        if ($term !== '') {
            $like = ['like' => $this->dbHelper->escapeLikeValue($term, ['position' => 'any'])];
            $collection->addAttributeToFilter([
                ['attribute' => 'name'] + $like,
                ['attribute' => 'sku'] + $like,
            ]);
        }

        $total = $collection->getSize();

        // A collection answers a page past the end with its last page, which would repeat options.
        return [
            'options' => ($page - 1) * $limit >= $total ? [] : $this->toOptions($collection),
            'total' => $total,
        ];
    }

    /**
     * @return array<int, array{value: string, label: string, path: string}>
     */
    private function toOptions(Collection $collection): array
    {
        $options = [];
        /** @var \Magento\Catalog\Model\Product $product */
        foreach ($collection as $product) {
            $options[] = [
                'value' => (string) $product->getId(),
                'label' => $product->getSku() . ' — ' . $product->getName(),
                // ui-select splits `path` on every option it finds by search, and fails without one.
                'path' => '',
            ];
        }

        return $options;
    }
}
