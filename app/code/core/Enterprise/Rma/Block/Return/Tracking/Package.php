<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA package tracking popup block
 */
class Enterprise_Rma_Block_Return_Tracking_Package extends Mage_Shipping_Block_Tracking_Popup
{
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $packageInfo = Mage::registry('rma_package_shipping');
        $this->setPackageInfo($packageInfo instanceof Enterprise_Rma_Model_Shipping ? $packageInfo : null);
    }

    public function setPackageInfo(?Enterprise_Rma_Model_Shipping $packageInfo): static
    {
        return $this->setData('package_info', $packageInfo);
    }

    public function getPackageInfo(): ?Enterprise_Rma_Model_Shipping
    {
        $packageInfo = $this->getData('package_info');
        return $packageInfo instanceof Enterprise_Rma_Model_Shipping ? $packageInfo : null;
    }

    /**
     * Get packages of RMA
     *
     * @return array<int|string, mixed>
     */
    public function getPackages(): array
    {
        $packageInfo = $this->getPackageInfo();
        if (!$packageInfo) {
            return [];
        }
        $raw = $packageInfo->getData('packages');
        if (is_array($raw)) {
            return $raw;
        }
        if (!is_string($raw) || $raw === '') {
            return [];
        }
        $packages = @unserialize($raw, ['allowed_classes' => false]);
        return is_array($packages) ? $packages : [];
    }

    /**
     * Print package url for creating pdf
     */
    public function getPrintPackageUrl(): string
    {
        return $this->getUrl('*/*/packageprint', [
            'hash' => $this->getRequest()?->getParam('hash'),
        ]);
    }

    /**
     * Return name of container type by its code
     */
    public function getContainerTypeByCode(string $code): string
    {
        $packageInfo = $this->getPackageInfo();
        if (!$packageInfo) {
            return '';
        }
        $carrier = Mage::helper('enterprise_rma')->getCarrier(
            (string) $packageInfo->getCarrierCode(),
            Mage::app()->getStore()->getId(),
        );
        if ($carrier) {
            $containerTypes = $carrier->getContainerTypes();
            return (string) ($containerTypes[$code] ?? '');
        }
        return '';
    }
}
