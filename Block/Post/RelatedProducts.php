<?php

declare(strict_types=1);

namespace MageOS\Blog\Block\Post;

use Magento\Catalog\Block\Product\AbstractProduct;
use Magento\Catalog\Block\Product\Context;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\DataObject\IdentityInterface;
use MageOS\Blog\ViewModel\Post\Detail;

/**
 * Products the merchant linked to the post.
 */
class RelatedProducts extends AbstractProduct implements IdentityInterface
{
    /**
     * @var Product[]|null
     */
    private ?array $products = null;

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        Context $context,
        private readonly CollectionFactory $collectionFactory,
        private readonly Visibility $visibility,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * @return Product[]
     */
    public function getProducts(): array
    {
        return $this->products ??= $this->loadProducts();
    }

    /**
     * @return string[]
     */
    public function getIdentities(): array
    {
        $identities = [];
        foreach ($this->getProducts() as $product) {
            foreach ($product->getIdentities() as $identity) {
                $identities[] = (string) $identity;
            }
        }

        return array_values(array_unique($identities));
    }

    /**
     * @return Product[]
     */
    private function loadProducts(): array
    {
        $viewModel = $this->getData('view_model');
        $post = $viewModel instanceof Detail ? $viewModel->getPost() : null;
        $ids = $post === null ? [] : array_map('intval', $post->getRelatedProductIds());
        if ($ids === []) {
            return [];
        }

        $collection = $this->collectionFactory->create();
        $collection->setVisibility($this->visibility->getVisibleInCatalogIds());
        $collection = $this->_addProductAttributesAndPrices($collection)
            ->addStoreFilter()
            ->addIdFilter($ids);

        $products = [];
        foreach ($ids as $id) {
            $product = $collection->getItemById($id);
            if ($product instanceof Product) {
                $products[] = $product;
            }
        }

        return $products;
    }
}
