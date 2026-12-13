<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Resolver;

use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Use the same store codes as StoreConfig.store_code and the Store request header.
 */
class StoreCodes
{
    public function __construct(private readonly StoreManagerInterface $storeManager)
    {
    }

    public function id(string $code): ?int
    {
        $stores = $this->storeManager->getStores(false, true);

        return isset($stores[$code]) ? (int) $stores[$code]->getId() : null;
    }

    /**
     * @param string[] $codes
     * @return int[]
     */
    public function forWrite(array $codes): array
    {
        $ids = [];
        foreach (array_unique($codes) as $code) {
            $ids[] = $this->id($code) ?? throw new GraphQlInputException(__('Unknown store view code.'));
        }

        return $ids;
    }
}
