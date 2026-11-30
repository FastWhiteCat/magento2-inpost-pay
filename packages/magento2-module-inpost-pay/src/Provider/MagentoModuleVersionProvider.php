<?php

declare(strict_types=1);

namespace InPost\InPostPay\Provider;

use Composer\InstalledVersions;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Component\ComponentRegistrarInterface;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\Filesystem\Directory\ReadFactory;
use Magento\Framework\Serialize\Serializer\Json as JsonSerializer;

class MagentoModuleVersionProvider
{
    public const DEFAULT_VERSION = '0.0.0';
    private const PACKAGE_NAME = 'inpost/magento2-module-inpost-pay';
    private const MODULE_NAME = 'InPost_InPostPay';

    protected ?string $version = null;

    public function __construct(
        private readonly ComponentRegistrarInterface $componentRegistrar,
        private readonly ReadFactory $readFactory,
        private readonly JsonSerializer $jsonSerializer
    ) {
    }

    /**
     * @return string
     */
    public function getVersion(): string
    {
        if ($this->version === null) {
            $this->version = $this->getComposerInstalledVersion()
                ?? $this->getModuleComposerJsonVersion()
                ?? self::DEFAULT_VERSION;
        }

        return $this->version;
    }

    public function isVersionKnown(): bool
    {
        return $this->getVersion() !== self::DEFAULT_VERSION;
    }

    private function getComposerInstalledVersion(): ?string
    {
        try {
            if (!class_exists(InstalledVersions::class) || !InstalledVersions::isInstalled(self::PACKAGE_NAME)) {
                return null;
            }

            // Null for a package that is only replaced or provided by another one.
            $version = InstalledVersions::getPrettyVersion(self::PACKAGE_NAME);
        } catch (\OutOfBoundsException) {
            return null;
        }

        return $this->normalize($version);
    }

    private function getModuleComposerJsonVersion(): ?string
    {
        try {
            $modulePath = (string)$this->componentRegistrar->getPath(ComponentRegistrar::MODULE, self::MODULE_NAME);
            if ($modulePath === '') {
                return null;
            }

            // @phpstan-ignore-next-line
            $directoryRead = $this->readFactory->create($modulePath);
            if (!$directoryRead->isFile('composer.json')) {
                return null;
            }

            $composerData = $this->jsonSerializer->unserialize($directoryRead->readFile('composer.json'));
        } catch (FileSystemException | ValidatorException | \InvalidArgumentException) {
            return null;
        }

        return is_array($composerData) ? $this->normalize($composerData['version'] ?? null) : null;
    }

    private function normalize(mixed $version): ?string
    {
        if (!is_string($version) || trim($version) === '') {
            return null;
        }

        return ltrim(trim($version), 'vV');
    }
}
