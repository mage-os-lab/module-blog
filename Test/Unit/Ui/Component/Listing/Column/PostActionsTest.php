<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Ui\Component\Listing\Column;

use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponent\Processor;
use Magento\Framework\View\Element\UiComponentFactory;
use MageOS\Blog\Ui\Component\Listing\Column\PostActions;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PostActionsTest extends TestCase
{
    #[Test]
    public function duplicate_asks_first_or_the_grid_would_open_it_with_get(): void
    {
        $context = $this->createMock(ContextInterface::class);
        $context->method('getProcessor')->willReturn($this->createMock(Processor::class));
        $url = $this->createMock(UrlInterface::class);
        $url->method('getUrl')->willReturnCallback(
            static fn (string $path, array $params): string => $path . '/' . $params['post_id']
        );
        $column = new PostActions(
            $context,
            $this->createMock(UiComponentFactory::class),
            $url,
            [],
            ['name' => 'actions']
        );

        $source = $column->prepareDataSource(['data' => ['items' => [['post_id' => '7', 'title' => 'News']]]]);

        $duplicate = $source['data']['items'][0]['actions']['duplicate'];
        self::assertSame('mageos_blog/post/duplicate/7', $duplicate['href']);
        self::assertTrue($duplicate['post']);
        self::assertArrayHasKey('confirm', $duplicate);
    }
}
