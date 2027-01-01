<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Model;

use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use MageOS\Blog\Model\Config;
use MageOS\Blog\Model\EnabledStores;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class EnabledStoresTest extends TestCase
{
    /**
     * @param int[] $enabledIds
     */
    #[Test]
    #[TestWith([[1, 2], true])]
    #[TestWith([[1], true])]
    #[TestWith([[2], true], 'not on the default store view')]
    #[TestWith([[], false])]
    public function one_enabled_store_view_is_enough(array $enabledIds, bool $expected): void
    {
        $config = $this->createStub(Config::class);
        $config->method('isEnabled')->willReturnCallback(
            static fn (?int $storeId): bool => \in_array($storeId, $enabledIds, true)
        );
        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStores')->willReturn([$this->store('1'), $this->store('2')]);

        self::assertSame($expected, (new EnabledStores($config, $storeManager))->hasAny());
    }

    private function store(string $id): StoreInterface
    {
        $store = $this->createStub(StoreInterface::class);
        $store->method('getId')->willReturn($id);

        return $store;
    }
}
