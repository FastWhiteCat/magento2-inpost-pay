<?php

declare(strict_types=1);

namespace InPost\InPostPay\Service\Analytics;

use Exception;
use InPost\InPostPay\Model\Analytics\AnalyticsCodeHandlerPool;
use InPost\InPostPay\Model\ResourceModel\Analytics\BasketAnalytics as BasketAnalyticsResource;
use Psr\Log\LoggerInterface;

/**
 * Reads and writes analytics identifiers for a bound basket as a code => value map.
 */
class BasketAnalyticsRepository
{
    /**
     * @param BasketAnalyticsResource $basketAnalyticsResource
     * @param AnalyticsCodeHandlerPool $analyticsCodeHandlerPool
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly BasketAnalyticsResource $basketAnalyticsResource,
        private readonly AnalyticsCodeHandlerPool $analyticsCodeHandlerPool,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @param string $basketId
     * @return array code => value
     */
    public function get(string $basketId): array
    {
        if ($basketId === '') {
            return [];
        }

        try {
            return $this->basketAnalyticsResource->getByBasketId($basketId);
        } catch (Exception $e) {
            $this->logger->debug(
                sprintf('Could not read InPost Pay basket analytics [Basket ID: %s].', $basketId)
            );

            return [];
        }
    }

    /**
     * Stores validated values, skipping the write when nothing changed.
     *
     * Values already stored are never cleared by an incoming map that omits them:
     * a missing key means "nothing new", not "forget what you had".
     *
     * @param string $basketId
     * @param array $values code => value
     * @return void
     */
    public function save(string $basketId, array $values): void
    {
        if ($basketId === '' || $values === []) {
            return;
        }

        $storedValues = $this->get($basketId);
        $changedValues = [];

        foreach ($this->filterHandledValues($values) as $code => $value) {
            if (($storedValues[$code] ?? null) !== $value) {
                $changedValues[$code] = $value;
            }
        }

        if ($changedValues === []) {
            return;
        }

        try {
            $this->basketAnalyticsResource->saveByBasketId($basketId, $changedValues);
        } catch (Exception $e) {
            $this->logger->debug(
                sprintf('Could not save InPost Pay basket analytics [Basket ID: %s].', $basketId)
            );
        }
    }

    /**
     * InPost assigns its own basket ID when the basket is confirmed in the mobile app,
     * replacing the one generated locally. Analytics collected before that point are
     * stored against the local ID and have to follow, or the bound basket ends up with
     * no analytics at all.
     *
     * @param string $fromBasketId
     * @param string $toBasketId
     * @return void
     */
    public function reassign(string $fromBasketId, string $toBasketId): void
    {
        if ($fromBasketId === '' || $toBasketId === '' || $fromBasketId === $toBasketId) {
            return;
        }

        try {
            $this->basketAnalyticsResource->reassignBasketId($fromBasketId, $toBasketId);
        } catch (Exception $e) {
            $this->logger->debug(
                sprintf(
                    'Could not move InPost Pay basket analytics from [%s] to [%s].',
                    $fromBasketId,
                    $toBasketId
                )
            );
        }
    }

    /**
     * @param string $basketId
     * @return void
     */
    public function delete(string $basketId): void
    {
        if ($basketId === '') {
            return;
        }

        try {
            $this->basketAnalyticsResource->deleteByBasketId($basketId);
        } catch (Exception $e) {
            $this->logger->debug(
                sprintf('Could not delete InPost Pay basket analytics [Basket ID: %s].', $basketId)
            );
        }
    }

    /**
     * Drops values for codes no handler claims, and values a handler rejects.
     *
     * @param array $values
     * @return array
     */
    private function filterHandledValues(array $values): array
    {
        $filtered = [];

        foreach ($values as $code => $value) {
            $handler = is_string($code) ? $this->analyticsCodeHandlerPool->getHandler($code) : null;

            if ($handler === null || !is_scalar($value)) {
                continue;
            }

            $value = (string)$value;

            if ($handler->isValid($value)) {
                $filtered[$code] = $value;
            }
        }

        return $filtered;
    }
}
