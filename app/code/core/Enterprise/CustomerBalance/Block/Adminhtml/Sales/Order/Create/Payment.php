<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Customer balance block for order creation page
 */
class Enterprise_CustomerBalance_Block_Adminhtml_Sales_Order_Create_Payment extends Mage_Core_Block_Template
{
    /**
     * Customer balance instance cache.
     */
    protected ?Enterprise_CustomerBalance_Model_Balance $_balanceInstance = null;

    protected bool $_balanceInstanceLoaded = false;

    /**
     * Retrieve order create model.
     */
    protected function _getOrderCreateModel(): Mage_Adminhtml_Model_Sales_Order_Create
    {
        $model = Mage::getSingleton('adminhtml/sales_order_create');
        if (!$model instanceof Mage_Adminhtml_Model_Sales_Order_Create) {
            throw new Mage_Core_Exception('Order create model is unavailable.');
        }
        return $model;
    }

    /**
     * Format value as price.
     */
    public function formatPrice(float|int|string|null $value): string
    {
        $session = Mage::getSingleton('adminhtml/session_quote');
        $store = $session instanceof Mage_Adminhtml_Model_Session_Quote ? $session->getStore() : null;
        if (!$store instanceof Mage_Core_Model_Store) {
            $store = Mage::app()->getStore();
        }
        return $store->formatPrice($value);
    }

    /**
     * Balance getter.
     */
    public function getBalance(): float
    {
        if (!Mage::helper('enterprise_customerbalance')->isEnabled()) {
            return 0.0;
        }
        $balance = $this->_getBalanceInstance();
        return $balance ? $balance->getAmount() : 0.0;
    }

    /**
     * Check whether quote uses customer balance.
     */
    public function getUseCustomerBalance(): bool
    {
        $quote = $this->_getOrderCreateModel()->getQuote();
        return $quote instanceof Mage_Sales_Model_Quote && (bool) $quote->getUseCustomerBalance();
    }

    /**
     * Check whether customer balance fully covers quote.
     */
    public function isFullyPaid(): bool
    {
        $balance = $this->_getBalanceInstance();
        $quote = $this->_getOrderCreateModel()->getQuote();
        if (!$balance || !$quote instanceof Mage_Sales_Model_Quote) {
            return false;
        }
        return $balance->isFullAmountCovered($quote);
    }

    /**
     * Check whether quote uses customer balance.
     */
    public function isUsed(): bool
    {
        return $this->getUseCustomerBalance();
    }

    /**
     * Instantiate/load balance and return it.
     */
    protected function _getBalanceInstance(): ?Enterprise_CustomerBalance_Model_Balance
    {
        if (!$this->_balanceInstanceLoaded) {
            $this->_balanceInstanceLoaded = true;
            $quote = $this->_getOrderCreateModel()->getQuote();
            if (!$quote instanceof Mage_Sales_Model_Quote || !$quote->getCustomerId() || !$quote->getStoreId()) {
                return null;
            }

            $balance = Mage::helper('enterprise_customerbalance')
                ->getCustomerBalanceModelFromSalesEntity($quote);
            $this->_balanceInstance = $balance instanceof Enterprise_CustomerBalance_Model_Balance
                ? $balance
                : null;
        }
        return $this->_balanceInstance;
    }

    /**
     * Whether customer store credit balance could be used.
     */
    public function canUseCustomerBalance(): bool
    {
        $quote = $this->_getOrderCreateModel()->getQuote();
        if (!$quote instanceof Mage_Sales_Model_Quote) {
            return false;
        }
        return (bool) $this->getBalance()
            && ((float) $quote->getBaseGrandTotal() + (float) $quote->getBaseCustomerBalAmountUsed() > 0);
    }
}
