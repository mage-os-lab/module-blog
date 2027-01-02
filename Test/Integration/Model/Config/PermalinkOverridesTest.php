<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Model\Config;

use Magento\Config\Model\ResourceModel\Config as ConfigResource;
use Magento\TestFramework\Helper\Bootstrap;
use MageOS\Blog\Model\Config\PermalinkOverrides;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @magentoDbIsolation enabled
 */
final class PermalinkOverridesTest extends TestCase
{
    #[DataProvider('fields')]
    public function test_every_permalink_setting_of_a_store_view_is_noticed(string $field): void
    {
        $path = 'mageos_blog/permalink/' . $field;
        Bootstrap::getObjectManager()->get(ConfigResource::class)->saveConfig($path, 'own', 'stores', 1);

        $overrides = Bootstrap::getObjectManager()->create(PermalinkOverrides::class);

        self::assertTrue($overrides->isSet($path, 'stores', 1));
        self::assertFalse($overrides->isSet($path, 'websites', 1));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function fields(): array
    {
        $fields = ['route', 'search', 'archive', 'category', 'tag', 'author'];

        return array_combine($fields, array_map(static fn (string $field): array => [$field], $fields));
    }
}
