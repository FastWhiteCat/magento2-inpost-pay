<?php

declare(strict_types=1);

namespace InPost\InPostPay\Enum;

/**
 * @phpcs:disable Generic.WhiteSpace.ScopeIndent.Incorrect
 * @phpcs:disable Generic.WhiteSpace.ScopeIndent.IncorrectExact
 */
enum UnpaidCancelSyncStatus: int
{
    case NOT_APPLICABLE = 0;
    case SYNCED = 1;
    case PENDING = 2;
}
