<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Grid of packaging shipment
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_General_Shipping_Grid extends Mage_Adminhtml_Block_Template
{
    /**
     * Constructor
     */
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
    }

    /**
     * Return collection of shipment items
     *
     * @return array<int|string, mixed>
     */
    public function getCollection(): array
    {
        $rma = Mage::registry('current_rma');
        if (!$rma instanceof Enterprise_Rma_Model_Rma) {
            return [];
        }
        $items = $rma->getShippingMethods(true);
        return is_array($items) ? $items : [];
    }

    /**
     * Can display customs value
     */
    public function displayCustomsValue(): bool
    {
        $rma = Mage::registry('current_rma');
        if (!$rma instanceof Enterprise_Rma_Model_Rma) {
            return false;
        }
        $storeId = $rma->getStoreId();
        $order = $rma->getOrder();
        $address = $order->getShippingAddress();
        if (!$address) {
            return false;
        }
        $shippingSourceCountryCode = $address->getCountryId();
        $shippingDestinationInfo = Mage::helper('enterprise_rma')->getReturnAddressModel($storeId);
        $shippingDestinationCountryCode = $shippingDestinationInfo->getCountryId();

        return $shippingSourceCountryCode != $shippingDestinationCountryCode;
    }

    /**
     * Format price
     */
    public function formatPrice(float $value): string
    {
        return sprintf('%.2F', $value);
    }
}
