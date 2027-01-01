<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Integration\Model\Config;

use Magento\Config\Model\Config\Structure;
use Magento\Config\Model\Config\Structure\Element\Field;
use Magento\Config\Model\PreparedValueFactory;
use Magento\Framework\App\Config\Value;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The values come in the way bin/magento config:set creates them, without the form.
 *
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
final class SettingsAreCheckedTest extends TestCase
{
    #[DataProvider('settings')]
    public function test_a_wrong_value_is_refused(string $path, string $wrong, string $right): void
    {
        $value = $this->value($path, $right);
        $value->beforeSave();
        self::assertSame($right, $value->getValue());

        $this->expectException(\Exception::class);
        $this->value($path, $wrong)->beforeSave();
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function settings(): array
    {
        $settings = [
            ['post/posts_per_page', '0', '10'],
            ['post/default_robots', 'NOINDEX', 'NOINDEX,FOLLOW'],
            ['sidebar/search_sort_order', 'abc', '0'],
            ['sidebar/recent_posts_sort_order', 'abc', '0'],
            ['sidebar/recent_posts_count', '0', '5'],
            ['sidebar/category_list_sort_order', 'abc', '0'],
            ['sidebar/tag_cloud_sort_order', 'abc', '0'],
            ['sidebar/archive_sort_order', 'abc', '0'],
            ['seo/og_default_type', 'blog post', 'website'],
            ['sitemap/post/priority', '7', '0.5'],
            ['sitemap/post/frequency', 'sometimes', 'daily'],
            ['sitemap/category/frequency', 'sometimes', 'daily'],
            ['sitemap/tag/frequency', 'sometimes', 'daily'],
            ['sitemap/author/frequency', 'sometimes', 'daily'],
            ['sitemap/index/frequency', 'sometimes', 'daily'],
            ['sitemap/category/priority', '7', '0.5'],
            ['sitemap/tag/priority', '7', '0.5'],
            ['sitemap/author/priority', '7', '0.5'],
            ['sitemap/index/priority', '7', '0.5'],
            ['social/networks', 'facebook,myspace', 'facebook,x'],
            ['related_posts/limit', '0', '3'],
            ['rss/limit', '0', '20'],
        ];

        return array_combine(array_column($settings, 0), $settings);
    }

    public function test_every_share_network_can_be_deselected(): void
    {
        $field = Bootstrap::getObjectManager()->get(Structure::class)->getElement('mageos_blog/social/networks');

        self::assertInstanceOf(Field::class, $field);
        self::assertTrue($field->canBeEmpty());
    }

    private function value(string $path, string $value): Value
    {
        $model = Bootstrap::getObjectManager()->get(PreparedValueFactory::class)
            ->create('mageos_blog/' . $path, $value, 'default');
        self::assertInstanceOf(Value::class, $model);

        return $model;
    }
}
