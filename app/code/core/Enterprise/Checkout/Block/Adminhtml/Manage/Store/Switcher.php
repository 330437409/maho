<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Store switcher for shopping cart management
 */
class Enterprise_Checkout_Block_Adminhtml_Manage_Store_Switcher extends Mage_Adminhtml_Block_Store_Switcher
{
    #[\Override]
    protected bool $_hasDefaultOption = false;

    /**
     * Add website filter
     */
    public function __construct()
    {
        parent::__construct();
        $this->setUseConfirm(false);
        if ($this->_getCustomer()->getSharingConfig()->isWebsiteScope()) {
            $this->setWebsiteIds($this->_getCustomer()->getSharedWebsiteIds());
        }
    }

    /**
     * Return current customer from registry
     */
    protected function _getCustomer(): Mage_Customer_Model_Customer
    {
        $customer = Mage::registry('checkout_current_customer');
        if (!$customer instanceof Mage_Customer_Model_Customer) {
            Mage::throwException(Mage::helper('enterprise_checkout')->__('Customer not found'));
        }
        return $customer;
    }

    /**
     * Return current store from registry
     */
    protected function _getStore(): Mage_Core_Model_Store
    {
        $store = Mage::registry('checkout_current_store');
        if (!$store instanceof Mage_Core_Model_Store) {
            Mage::throwException(Mage::helper('enterprise_checkout')->__('Store not found.'));
        }
        return $store;
    }
}
