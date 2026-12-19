<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Checkout coupon code form
 */
class Enterprise_Checkout_Block_Adminhtml_Manage_Form_Coupon extends Mage_Adminhtml_Block_Template
{
    /**
     * Return applied coupon code for current quote
     */
    public function getCouponCode(): string
    {
        return (string) $this->escapeHtml($this->_getQuote()->getCouponCode());
    }

    /**
     * Return current quote from registry
     */
    protected function _getQuote(): Mage_Sales_Model_Quote
    {
        $quote = Mage::registry('checkout_current_quote');
        if (!$quote instanceof Mage_Sales_Model_Quote) {
            Mage::throwException(Mage::helper('enterprise_checkout')->__('Unable to load quote.'));
        }
        return $quote;
    }

    /**
     * Button html
     */
    public function getApplyButtonHtml(): string
    {
        $button = $this->getLayout()->createBlock('adminhtml/widget_button');
        if (!$button instanceof Mage_Core_Block_Abstract) {
            return '';
        }
        return $button->setData([
            'id' => 'apply_coupon',
            'label' => Mage::helper('enterprise_checkout')->__('Apply'),
            'onclick' => "checkoutObj.applyCoupon(document.getElementById('coupon_code').value)",
        ])->toHtml();
    }

    /**
     * Apply admin ACL
     */
    #[\Override]
    protected function _toHtml(): string
    {
        if (!Mage::getSingleton('admin/session')->isAllowed('sales/enterprise_checkout/update')) {
            return '';
        }
        return parent::_toHtml();
    }
}
