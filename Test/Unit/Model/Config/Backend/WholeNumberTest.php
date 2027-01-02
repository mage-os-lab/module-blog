<?php

declare(strict_types=1);

namespace MageOS\Blog\Test\Unit\Model\Config\Backend;

use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\Context;
use Magento\Framework\Registry;
use MageOS\Blog\Model\Config\Backend\WholeNumber;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class WholeNumberTest extends TestCase
{
    #[Test]
    #[TestWith(['12', '12'])]
    #[TestWith([' 7 ', '7'])]
    #[TestWith(['', ''])]
    public function a_whole_number_or_nothing_is_saved(string $value, string $expected): void
    {
        $model = $this->model($value, 'validate-digits validate-greater-than-zero');
        $model->beforeSave();

        self::assertSame($expected, $model->getValue());
    }

    #[Test]
    #[TestWith(['abc'])]
    #[TestWith(['-5'])]
    #[TestWith(['1.5'])]
    public function anything_else_is_refused(string $value): void
    {
        $this->expectExceptionObject(new LocalizedException(__('"%1" must be a whole number.', 'Limit')));

        $this->model($value, 'validate-digits')->beforeSave();
    }

    #[Test]
    public function zero_is_refused_only_when_the_form_refuses_it(): void
    {
        $model = $this->model('0', 'validate-digits');
        $model->beforeSave();
        self::assertSame('0', $model->getValue());

        $this->expectExceptionObject(new LocalizedException(__('"%1" must be greater than zero.', 'Limit')));
        $this->model('0', 'validate-digits validate-greater-than-zero')->beforeSave();
    }

    private function model(string $value, string $validate): WholeNumber
    {
        $context = $this->createMock(Context::class);
        $context->method('getEventDispatcher')->willReturn($this->createMock(ManagerInterface::class));

        return new WholeNumber(
            $context,
            $this->createMock(Registry::class),
            $this->createMock(ScopeConfigInterface::class),
            $this->createMock(TypeListInterface::class),
            null,
            null,
            ['value' => $value, 'field_config' => ['label' => 'Limit', 'validate' => $validate]]
        );
    }
}
