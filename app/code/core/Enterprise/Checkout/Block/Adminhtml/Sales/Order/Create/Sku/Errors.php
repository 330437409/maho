<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Add by SKU error grid on order creation page
 */
class Enterprise_Checkout_Block_Adminhtml_Sales_Order_Create_Sku_Errors extends Enterprise_Checkout_Block_Adminhtml_Sku_Errors_Abstract
{
    /**
     * Returns url to configure item
     */
    #[\Override]
    public function getConfigureUrl(): string
    {
        return $this->getUrl('*/sales_order_create/configureProductToAdd');
    }

    /**
     * Returns enterprise cart model with custom session for order create page
     */
    #[\Override]
    public function getCart(): Enterprise_Checkout_Model_Cart
    {
        if ($this->_cart === null) {
            $session = Mage::getSingleton('adminhtml/session_quote');
            $cart = parent::getCart();
            if ($session instanceof Mage_Core_Model_Session_Abstract) {
                $cart->setSession($session);
            }
            $this->_cart = $cart;
        }
        return $this->_cart;
    }

    /**
     * Returns current store model
     */
    #[\Override]
    public function getStore(): Mage_Core_Model_Store
    {
        $storeId = $this->getCart()->getSession()->getStoreId();
        return Mage::app()->getStore($storeId);
    }

    /**
     * Get title of button that adds products to order
     */
    #[\Override]
    public function getAddButtonTitle(): string
    {
        return $this->__('Add Products to Order');
    }
}
