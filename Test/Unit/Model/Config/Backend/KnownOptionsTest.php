<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Model\Config\Backend;

use Magento\Config\Model\Config\SourceFactory;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\Context;
use Magento\Framework\Registry;
use MageOS\Blog\Model\Config\Backend\KnownOptions;
use MageOS\Blog\Model\Config\Source\OgType;
use MageOS\Blog\Model\Config\Source\Robots;
use MageOS\Blog\Model\Config\Source\SocialNetwork;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class KnownOptionsTest extends TestCase
{
    /**
     * @param string|string[] $value
     */
    #[Test]
    #[DataProvider('knownValues')]
    public function an_option_is_saved(OptionSourceInterface $source, string $type, string|array $value): void
    {
        $model = $this->model($source, $type, $value);
        $model->beforeSave();

        self::assertSame($value, $model->getValue());
    }

    /**
     * @return array<string, array{OptionSourceInterface, string, string|string[]}>
     */
    public static function knownValues(): array
    {
        return [
            'select' => [new OgType(), 'select', 'article'],
            'a comma in the value' => [new Robots(), 'select', 'NOINDEX,FOLLOW'],
            'list from the form' => [new SocialNetwork(), 'multiselect', ['facebook', 'x']],
            'list from the command line' => [new SocialNetwork(), 'multiselect', 'facebook, x'],
            'nothing selected' => [new SocialNetwork(), 'multiselect', ''],
        ];
    }

    /**
     * @param string|string[] $value
     */
    #[Test]
    #[DataProvider('unknownValues')]
    public function anything_else_is_refused(
        OptionSourceInterface $source,
        string $type,
        string|array $value,
        string $unknown
    ): void {
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Unknown value "' . $unknown . '"');

        $this->model($source, $type, $value)->beforeSave();
    }

    /**
     * @return array<string, array{OptionSourceInterface, string, string|string[], string}>
     */
    public static function unknownValues(): array
    {
        return [
            'select' => [new OgType(), 'select', 'blog post', 'blog post'],
            'two values in a select' => [new OgType(), 'select', 'article,website', 'article,website'],
            'half a value' => [new Robots(), 'select', 'NOINDEX', 'NOINDEX'],
            'one of a list' => [new SocialNetwork(), 'multiselect', 'facebook,myspace', 'myspace'],
            'one of the form' => [new SocialNetwork(), 'multiselect', ['x', 'myspace'], 'myspace'],
        ];
    }

    /**
     * @param string|string[] $value
     */
    private function model(OptionSourceInterface $source, string $type, string|array $value): KnownOptions
    {
        $context = $this->createMock(Context::class);
        $context->method('getEventDispatcher')->willReturn($this->createMock(ManagerInterface::class));
        $sourceFactory = $this->createMock(SourceFactory::class);
        $sourceFactory->method('create')->with($source::class)->willReturn($source);

        return new KnownOptions(
            $context,
            $this->createMock(Registry::class),
            $this->createMock(ScopeConfigInterface::class),
            $this->createMock(TypeListInterface::class),
            $sourceFactory,
            null,
            null,
            ['value' => $value, 'field_config' => ['type' => $type, 'source_model' => $source::class]]
        );
    }
}
