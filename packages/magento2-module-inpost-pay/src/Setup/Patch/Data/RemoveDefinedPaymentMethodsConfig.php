<?php

declare(strict_types=1);

namespace InPost\InPostPay\Setup\Patch\Data;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

class RemoveDefinedPaymentMethodsConfig implements DataPatchInterface
{
    /**
     * @param ModuleDataSetupInterface $moduleDataSetup
     */
    public function __construct(
        private readonly ModuleDataSetupInterface $moduleDataSetup
    ) {
    }

    /**
     * {@inheritdoc}
     */
    public function apply(): self
    {
        $connection = $this->moduleDataSetup->getConnection();
        $connection->startSetup();

        $connection->delete(
            $this->moduleDataSetup->getTable('core_config_data'),
            [
                'path IN (?)' => [
                    'payment/inpost_pay/use_defined_payment_methods',
                    'payment/inpost_pay/accepted_payment_types',
                ],
            ]
        );

        $connection->endSetup();

        return $this;
    }

    /**
     * {@inheritdoc}
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * @inheritdoc
     */
    public function getAliases(): array
    {
        return [];
    }
}
