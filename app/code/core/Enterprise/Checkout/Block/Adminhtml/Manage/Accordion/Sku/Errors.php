<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Add by SKU errors accordion
 */
class Enterprise_Checkout_Block_Adminhtml_Manage_Accordion_Sku_Errors extends Enterprise_Checkout_Block_Adminhtml_Sku_Errors_Abstract
{
    /**
     * Returns url to configure item
     */
    #[\Override]
    public function getConfigureUrl(): string
    {
        $customer = Mage::registry('checkout_current_customer');
        $store = Mage::registry('checkout_current_store');
        $params = [
            'customer' => $customer instanceof Mage_Customer_Model_Customer ? $customer->getId() : null,
            'store' => $store instanceof Mage_Core_Model_Store ? $store->getId() : null,
        ];
        return $this->getUrl('*/checkout/configureProductToAdd', $params);
    }

    /**
     * Retrieve additional JavaScript for error grid
     */
    #[\Override]
    public function getAdditionalJavascript(): string
    {
        return "addBySku.addErrorSourceGrid({htmlId: '{$this->getId()}', listType: '{$this->getListType()}'})";
    }

    /**
     * Returns current store model
     */
    #[\Override]
    public function getStore(): Mage_Core_Model_Store
    {
        $store = Mage::registry('checkout_current_store');
        if (!$store instanceof Mage_Core_Model_Store) {
            Mage::throwException(Mage::helper('enterprise_checkout')->__('Store not found.'));
        }
        return $store;
    }

    /**
     * Get title of button that adds products to shopping cart
     */
    #[\Override]
    public function getAddButtonTitle(): string
    {
        return $this->__('Add to Shopping Cart');
    }
}
