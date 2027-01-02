<?php

declare(strict_types=1);

namespace MageOS\Blog\Ui\Component\MassAction;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\UrlInterface;

/**
 * Turns an option list into the submenu of a mass action: one entry with its own URL per option.
 */
class Options implements \JsonSerializable
{
    public function __construct(
        private readonly OptionSourceInterface $source,
        private readonly UrlInterface $urlBuilder,
        private readonly string $urlPath,
        private readonly string $paramName
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function jsonSerialize(): array
    {
        return $this->actions($this->source->toOptionArray());
    }

    /**
     * @param array<int, array<string, mixed>> $options
     * @return array<int, array<string, mixed>>
     */
    private function actions(array $options, string $parents = ''): array
    {
        $actions = [];
        foreach ($options as $option) {
            $label = $parents . $option['label'];
            $actions[] = [
                'type' => $this->paramName . '_' . $option['value'],
                'label' => $label,
                'url' => $this->urlBuilder->getUrl($this->urlPath, [$this->paramName => $option['value']]),
                '__disableTmpl' => true,
            ];
            // A parent is a category itself, so its children follow it in the same list.
            array_push($actions, ...$this->actions($option['optgroup'] ?? [], $label . ' / '));
        }

        return $actions;
    }
}
