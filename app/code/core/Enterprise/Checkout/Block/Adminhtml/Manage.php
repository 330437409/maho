<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Admin Checkout main form container
 */
class Enterprise_Checkout_Block_Adminhtml_Manage extends Mage_Adminhtml_Block_Widget_Form_Container
{
    public function __construct()
    {
        parent::__construct();
        $this->setId('checkout_manage_container');

        if (Mage::getSingleton('admin/session')->isAllowed('sales/order/actions/create')) {
            $this->_updateButton('save', 'label', Mage::helper('sales')->__('Create Order'));
            $this->_updateButton('save', 'onclick', "setLocation('" . $this->getCreateOrderUrl() . "');");
        } else {
            $this->_removeButton('save');
        }
        $this->_removeButton('reset');
        $this->_updateButton('back', 'onclick', "setLocation('" . $this->getBackUrl() . "');");
    }

    /**
     * Prepare layout, create buttons
     */
    #[\Override]
    protected function _prepareLayout(): static
    {
        if (!Mage::getSingleton('admin/session')->isAllowed('sales/enterprise_checkout/update')) {
            return $this;
        }
        $layout = $this->getLayout();
        if (!$layout) {
            return $this;
        }

        $addProductsButton = $layout->createBlock('adminhtml/widget_button');
        if ($addProductsButton instanceof Mage_Core_Block_Abstract) {
            $this->setChild('add_products_button', $addProductsButton->setData([
                'label' => Mage::helper('enterprise_checkout')->__('Add Products'),
                'onclick' => 'checkoutObj.searchProducts()',
                'class' => 'add',
                'id' => 'add_products_btn',
            ]));
        }

        $updateButton = $layout->createBlock('adminhtml/widget_button');
        if ($updateButton instanceof Mage_Core_Block_Abstract) {
            $this->setChild('update_button', $updateButton->setData([
                'label' => Mage::helper('enterprise_checkout')->__('Update Items and Qty\'s'),
                'onclick' => 'checkoutObj.updateItems()',
                'style' => 'float:right; margin-left: 5px;',
            ]));
        }
        $deleteAllConfirmString = Mage::helper('core')->jsQuoteEscape(
            Mage::helper('enterprise_checkout')->__('Are you sure you want to delete all items from shopping cart?'),
        );
        $emptyCartButton = $layout->createBlock('adminhtml/widget_button');
        if ($emptyCartButton instanceof Mage_Core_Block_Abstract) {
            $this->setChild('empty_customer_cart_button', $emptyCartButton->setData([
                'label' => Mage::helper('enterprise_checkout')->__('Clear Shopping Cart'),
                'onclick' => "confirm('" . $deleteAllConfirmString . "') "
                    . " && checkoutObj.updateItems({'empty_customer_cart': 1})",
                'style' => 'float:right;',
            ]));
        }

        $addToCartButton = $layout->createBlock('adminhtml/widget_button');
        if ($addToCartButton instanceof Mage_Core_Block_Abstract) {
            $this->setChild('addto_cart_button', $addToCartButton->setData([
                'label' => Mage::helper('enterprise_checkout')->__('Add Selected Product(s) to Shopping Cart'),
                'onclick' => 'checkoutObj.addToCart()',
                'class' => 'add button-to-cart',
            ]));
        }

        $cancelButton = $layout->createBlock('adminhtml/widget_button');
        if ($cancelButton instanceof Mage_Core_Block_Abstract) {
            $this->setChild('cancel_add_products_button', $cancelButton->setData([
                'label' => Mage::helper('enterprise_checkout')->__('Cancel'),
                'onclick' => 'checkoutObj.cancelSearch()',
                'class' => 'cancel',
            ]));
        }

        return $this;
    }

    /**
     * Rewrite for getFormHtml()
     */
    #[\Override]
    public function getFormHtml(): string
    {
        return '';
    }

    /**
     * Return header title
     */
    #[\Override]
    public function getHeaderText(): string
    {
        $customer = $this->escapeHtml($this->_getCustomer()->getName());
        $store = $this->escapeHtml($this->_getStore()->getName());
        return Mage::helper('enterprise_checkout')->__('Shopping Cart for %s in %s', $customer, $store);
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

    /**
     * Return URL to customer edit page
     */
    #[\Override]
    public function getBackUrl(): string
    {
        if ($this->_getCustomer()->getId()) {
            return $this->getUrl('*/customer/edit', ['id' => $this->_getCustomer()->getId()]);
        }
        return $this->getUrl('*/customer');
    }

    /**
     * Return URL to controller action
     */
    public function getActionUrl(string $action): string
    {
        return $this->getUrl('*/*/' . $action, ['_current' => true]);
    }

    /**
     * Return URL to admin order creation
     */
    public function getCreateOrderUrl(): string
    {
        return $this->getUrl('*/*/createOrder', ['_current' => true]);
    }

    /**
     * Retrieve url for loading blocks
     */
    public function getLoadBlockUrl(): string
    {
        return $this->getUrl('*/*/loadBlock');
    }

    public function getOrderDataJson(): string
    {
        $actionUrls = [
            'cart' => $this->getActionUrl('cart'),
            'applyCoupon' => $this->getActionUrl('applyCoupon'),
            'coupon' => $this->getActionUrl('coupon'),
        ];

        $messages = [
            'chooseProducts' => $this->__('Choose some products to add to shopping cart.'),
        ];

        $data = [
            'action_urls' => $actionUrls,
            'messages' => $messages,
            'customer_id' => $this->_getCustomer()->getId(),
            'store_id' => $this->_getStore()->getId(),
        ];

        return Mage::helper('core')->jsonEncode($data);
    }

    /**
     * Retrieve currency symbol by code
     */
    public function getCurrencySymbol(string $code): string
    {
        return Mage::app()->getLocale()->getCurrencySymbol($code);
    }

    /**
     * Retrieve current order currency code
     */
    public function getCurrentCurrencyCode(): string
    {
        return $this->_getStore()->getCurrentCurrencyCode();
    }
}
