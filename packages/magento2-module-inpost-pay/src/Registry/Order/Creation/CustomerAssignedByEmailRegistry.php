<?php

declare(strict_types=1);

namespace InPost\InPostPay\Registry\Order\Creation;

class CustomerAssignedByEmailRegistry
{
    /**
     * @var array<string, bool>
     */
    private array $basketIds = [];

    public function register(string $basketId): void
    {
        $this->basketIds[$basketId] = true;
    }

    public function isRegistered(string $basketId): bool
    {
        return isset($this->basketIds[$basketId]);
    }

    public function unregister(string $basketId): void
    {
        unset($this->basketIds[$basketId]);
    }
}
