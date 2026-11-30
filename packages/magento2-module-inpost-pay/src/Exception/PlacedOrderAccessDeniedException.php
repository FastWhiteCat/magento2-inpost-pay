<?php

declare(strict_types=1);

namespace InPost\InPostPay\Exception;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Phrase;

/**
 * Carries one generic message for every reason (expired, not the owner, unknown key),
 * so that callers cannot tell those cases apart.
 */
class PlacedOrderAccessDeniedException extends LocalizedException
{
    public function __construct(?Phrase $phrase = null, ?\Exception $cause = null)
    {
        parent::__construct($phrase ?? __('Order data is no longer available.'), $cause);
    }
}
