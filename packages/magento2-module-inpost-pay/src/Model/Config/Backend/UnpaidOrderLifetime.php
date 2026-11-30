<?php

declare(strict_types=1);

namespace InPost\InPostPay\Model\Config\Backend;

use InPost\InPostPay\Provider\Config\OrderErrorsHandling\Unpaid;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\ValidatorException;

class UnpaidOrderLifetime extends Value
{
    /**
     * @return UnpaidOrderLifetime
     * @throws ValidatorException
     */
    public function beforeSave(): UnpaidOrderLifetime
    {
        $value = $this->getValue();
        $value = is_scalar($value) ? trim((string)$value) : '';

        if (!ctype_digit($value)
            || (int)$value < Unpaid::MIN_LIFETIME_MINUTES
            || (int)$value > Unpaid::MAX_LIFETIME_MINUTES
        ) {
            throw new ValidatorException(
                __(
                    'Unpaid orders lifetime must be a whole number of minutes from %1 to %2.',
                    Unpaid::MIN_LIFETIME_MINUTES,
                    Unpaid::MAX_LIFETIME_MINUTES
                )
            );
        }

        $this->setValue((string)(int)$value);

        return parent::beforeSave();
    }
}
