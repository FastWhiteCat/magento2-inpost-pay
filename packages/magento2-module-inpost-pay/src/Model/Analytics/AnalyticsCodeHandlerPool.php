<?php

declare(strict_types=1);

namespace InPost\InPostPay\Model\Analytics;

use InPost\InPostPay\Api\Analytics\AnalyticsCodeHandlerInterface;

class AnalyticsCodeHandlerPool
{
    /**
     * @var AnalyticsCodeHandlerInterface[]
     */
    private array $handlers = [];

    /**
     * @param AnalyticsCodeHandlerInterface[] $handlers
     */
    public function __construct(array $handlers = [])
    {
        foreach ($handlers as $handler) {
            if ($handler instanceof AnalyticsCodeHandlerInterface) {
                $this->handlers[$handler->getCode()] = $handler;
            }
        }
    }

    /**
     * @return AnalyticsCodeHandlerInterface[]
     */
    public function getHandlers(): array
    {
        return $this->handlers;
    }

    /**
     * @param string $code
     * @return AnalyticsCodeHandlerInterface|null
     */
    public function getHandler(string $code): ?AnalyticsCodeHandlerInterface
    {
        return $this->handlers[$code] ?? null;
    }

    /**
     * @return string[]
     */
    public function getCodes(): array
    {
        return array_keys($this->handlers);
    }
}
