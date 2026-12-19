<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Customer balance as an additional payment option during checkout
 */
class Enterprise_CustomerBalance_Block_Checkout_Onepage_Payment_Additional extends Mage_Core_Block_Template
{
    /**
     * Customer balance instance.
     */
    protected ?Enterprise_CustomerBalance_Model_Balance $_balanceModel = null;

    /**
     * Get quote instance.
     */
    protected function _getQuote(): ?Mage_Sales_Model_Quote
    {
        return Mage::getSingleton('checkout/session')->getQuote();
    }

    /**
     * Public quote getter.
     */
    public function getQuote(): ?Mage_Sales_Model_Quote
    {
        return $this->_getQuote();
    }

    /**
     * Get balance instance.
     */
    protected function _getBalanceModel(): Enterprise_CustomerBalance_Model_Balance
    {
        if ($this->_balanceModel === null) {
            $balance = Mage::getModel('enterprise_customerbalance/balance');
            if (!$balance instanceof Enterprise_CustomerBalance_Model_Balance) {
                throw new Mage_Core_Exception('Customer balance model is unavailable.');
            }
            $this->_balanceModel = $balance
                ->setCustomer($this->_getCustomer())
                ->setWebsiteId((int) Mage::app()->getStore()->getWebsiteId());

            if ($this->_getCustomer()->getId()) {
                $this->_balanceModel->loadByCustomer();
            }
        }
        return $this->_balanceModel;
    }

    /**
     * Get customer instance.
     */
    protected function _getCustomer(): Mage_Customer_Model_Customer
    {
        $customer = Mage::getSingleton('customer/session')->getCustomer();
        if (!$customer instanceof Mage_Customer_Model_Customer) {
            throw new Mage_Core_Exception('Customer is unavailable.');
        }
        return $customer;
    }

    /**
     * Can display customer balance container.
     */
    public function isDisplayContainer(): bool
    {
        if (!$this->_getCustomer()->getId()) {
            return false;
        }
        return (bool) $this->getBalance();
    }

    /**
     * Check whether customer balance is allowed as an additional payment option.
     */
    public function isAllowed(): bool
    {
        if (!$this->isDisplayContainer()) {
            return false;
        }
        return (bool) $this->getAmountToCharge();
    }

    /**
     * Get balance amount.
     */
    public function getBalance(): float
    {
        if (!$this->_getCustomer()->getId()) {
            return 0.0;
        }
        return $this->_getBalanceModel()->getAmount();
    }

    /**
     * Get balance amount to be charged.
     */
    public function getAmountToCharge(): float
    {
        $quote = $this->_getQuote();
        if (!$quote instanceof Mage_Sales_Model_Quote) {
            return 0.0;
        }
        if ($this->isCustomerBalanceUsed()) {
            return (float) $quote->getCustomerBalanceAmountUsed();
        }
        return min($this->getBalance(), (float) $quote->getBaseGrandTotal());
    }

    /**
     * Check whether customer balance is used in current quote.
     */
    public function isCustomerBalanceUsed(): bool
    {
        $quote = $this->_getQuote();
        return $quote instanceof Mage_Sales_Model_Quote && (bool) $quote->getUseCustomerBalance();
    }

    /**
     * Check whether customer balance fully covers quote.
     */
    public function isFullyPaidAfterApplication(): bool
    {
        $quote = $this->_getQuote();
        if (!$quote instanceof Mage_Sales_Model_Quote) {
            return false;
        }
        return $this->_getBalanceModel()->isFullAmountCovered($quote, true);
    }
}
