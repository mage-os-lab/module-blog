<?php

declare(strict_types=1);

namespace MageOS\Blog\Model\Config\Backend;

use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\LocalizedException;

/**
 * Checks a number on save as well: the rules of the form do not apply to bin/magento config:set.
 *
 * An empty value is fine, the default is used then.
 */
class WholeNumber extends Value
{
    /**
     * @throws LocalizedException
     * @return $this
     */
    public function beforeSave()
    {
        $value = trim((string) $this->getValue());
        $config = (array) $this->getData('field_config');
        $label = __((string) ($config['label'] ?? $this->getPath()));

        if ($value !== '' && !ctype_digit($value)) {
            throw new LocalizedException(__('"%1" must be a whole number.', $label));
        }
        if ($value !== '' && (int) $value === 0
            && str_contains((string) ($config['validate'] ?? ''), 'validate-greater-than-zero')
        ) {
            throw new LocalizedException(__('"%1" must be greater than zero.', $label));
        }
        $this->setValue($value);

        return parent::beforeSave();
    }
}
