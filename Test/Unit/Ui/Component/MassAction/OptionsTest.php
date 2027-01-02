<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Ui\Component\MassAction;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\UrlInterface;
use MageOS\Blog\Ui\Component\MassAction\Options;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class OptionsTest extends TestCase
{
    #[Test]
    public function every_category_is_one_entry_and_names_its_parents(): void
    {
        $source = $this->createMock(OptionSourceInterface::class);
        $source->method('toOptionArray')->willReturn([
            ['value' => 1, 'label' => 'News', 'optgroup' => [
                ['value' => 2, 'label' => 'Local', 'optgroup' => [['value' => 3, 'label' => 'Town']]],
            ]],
            ['value' => 4, 'label' => 'Tips'],
        ]);
        $url = $this->createMock(UrlInterface::class);
        $url->method('getUrl')->willReturnCallback(
            static fn (string $path, array $params): string => $path . '?' . http_build_query($params)
        );

        $entries = (new Options($source, $url, 'post/mass', 'category_id'))->jsonSerialize();

        self::assertSame(
            ['News', 'News / Local', 'News / Local / Town', 'Tips'],
            array_column($entries, 'label')
        );
        self::assertSame([
            'type' => 'category_id_2',
            'label' => 'News / Local',
            'url' => 'post/mass?category_id=2',
            '__disableTmpl' => true,
        ], $entries[1]);
    }
}
