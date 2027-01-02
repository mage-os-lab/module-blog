<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Block\Sidebar;

use Magento\Framework\DataObject;
use Magento\Framework\View\Element\Template\Context;
use Magento\Framework\View\LayoutInterface;
use MageOS\Blog\Block\Sidebar\Container;
use MageOS\Blog\Model\Config;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ContainerTest extends TestCase
{
    #[Test]
    public function widgets_follow_the_settings_and_empty_ones_are_left_out(): void
    {
        $html = ['search' => '<form/>', 'tag_cloud' => " \n", 'archive' => '<ul/>', 'recent_posts' => '<ol/>'];
        $order = ['search' => 30, 'tag_cloud' => 20, 'archive' => 10, 'recent_posts' => 20];

        self::assertSame(['<ul/>', '<ol/>', '<form/>'], $this->container($html, $order)->getWidgetsHtml());
    }

    #[Test]
    public function the_block_of_another_module_brings_its_own_position(): void
    {
        $html = ['search' => '<form/>', 'banner' => '<img/>'];

        self::assertSame(
            ['<img/>', '<form/>'],
            $this->container($html, ['search' => 10], ['banner' => '5'])->getWidgetsHtml()
        );
    }

    /**
     * @param array<string, string> $html
     * @param array<string, int> $order
     * @param array<string, string> $own
     */
    private function container(array $html, array $order, array $own = []): Container
    {
        $config = $this->createStub(Config::class);
        $config->method('getSidebarWidgetSortOrder')->willReturnCallback(
            static fn (string $widget): int => $order[$widget] ?? 0
        );
        $layout = $this->createStub(LayoutInterface::class);
        $layout->method('getChildNames')->willReturn(array_keys($html));
        $layout->method('getElementAlias')->willReturnArgument(0);
        $layout->method('getChildName')->willReturnArgument(1);
        $layout->method('getBlock')->willReturnCallback(
            static fn (string $name): DataObject => new DataObject(
                isset($own[$name]) ? ['sort_order' => $own[$name]] : []
            )
        );
        $layout->method('renderElement')->willReturnCallback(static fn (string $name): string => $html[$name]);
        $container = new Container($this->createStub(Context::class), $config);
        $container->setNameInLayout('sidebar');
        $container->setLayout($layout);

        return $container;
    }
}
