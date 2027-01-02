<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Config\Backend;

use Magento\Config\Model\Config\SourceFactory;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;

/**
 * Accepts only the options of the field's source model, also from bin/magento config:set.
 */
class KnownOptions extends Value
{
    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        ScopeConfigInterface $config,
        TypeListInterface $cacheTypeList,
        private readonly SourceFactory $sourceFactory,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $config, $cacheTypeList, $resource, $resourceCollection, $data);
    }

    /**
     * @throws LocalizedException
     * @return $this
     */
    public function beforeSave()
    {
        $config = (array) $this->getData('field_config');
        $value = $this->getValue();
        if (!\is_array($value)) {
            // Only a multi-select has a list: the value of a select can contain a comma itself.
            $value = ($config['type'] ?? '') === 'multiselect' ? explode(',', (string) $value) : [(string) $value];
        }

        $options = $this->options((string) ($config['source_model'] ?? ''));
        $unknown = array_diff(array_map('trim', $value), $options, ['']);
        if ($unknown !== []) {
            throw new LocalizedException(__(
                'Unknown value "%1". Use: %2',
                implode(', ', $unknown),
                implode(' ', $options)
            ));
        }

        return parent::beforeSave();
    }

    /**
     * @return string[]
     */
    private function options(string $sourceModel): array
    {
        $source = $this->sourceFactory->create($sourceModel);

        return $source instanceof OptionSourceInterface ? array_column($source->toOptionArray(), 'value') : [];
    }
}
