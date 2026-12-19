<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Store credit for quote API
 *
 * @deprecated since 26.7 Use Maho_ApiPlatform instead.
 */
class Enterprise_CustomerBalance_Model_Quote_Api extends Mage_Checkout_Model_Api_Resource
{
    /**
     * Set amount from customer store credit into shopping cart (quote).
     */
    public function setAmount(int|string $quoteId, int|string|null $store = null): float
    {
        return $this->_setUseStoreCreditForQuote($quoteId, $store);
    }

    /**
     * Remove amount from shopping cart (quote) and increase customer store credit.
     */
    public function removeAmount(int|string $quoteId, int|string|null $store = null): bool
    {
        return $this->_setUseStoreCreditForQuote($quoteId, $store, false) == 0;
    }

    /**
     * Set/unset usage of store credit for quote.
     */
    protected function _setUseStoreCreditForQuote(
        int|string $quoteId,
        int|string|null $store = null,
        bool $shouldUseCustomerBalance = true,
    ): float {
        $quote = $this->_getQuote($quoteId, $store);
        if (!$quote->getCustomerId()) {
            $this->_fault('guest_quote');
        }

        $quote->setUseCustomerBalance($shouldUseCustomerBalance);
        $payment = $quote->getPayment();
        $saveTransaction = Mage::getModel('core/resource_transaction');

        if ($shouldUseCustomerBalance) {
            $balance = Mage::getModel('enterprise_customerbalance/balance');
            if (!$balance instanceof Enterprise_CustomerBalance_Model_Balance) {
                $this->_fault('data_invalid');
            }
            $balance->setCustomerId((int) $quote->getCustomerId())
                ->setWebsiteId((int) Mage::app()->getStore($quote->getStoreId())->getWebsiteId())
                ->loadByCustomer();
            if ($balance->getId()) {
                $quote->setCustomerBalanceInstance($balance);
                if ($payment instanceof Mage_Sales_Model_Quote_Payment && !$payment->getMethod()) {
                    $payment->setMethod('free');
                    if ($saveTransaction instanceof Mage_Core_Model_Resource_Transaction) {
                        $saveTransaction->addObject($payment);
                    }
                }
            } else {
                $quote->setUseCustomerBalance(false);
            }
        }

        $quote->collectTotals();
        try {
            if ($saveTransaction instanceof Mage_Core_Model_Resource_Transaction) {
                $saveTransaction->addObject($quote)->save();
            } else {
                $quote->save();
            }
        } catch (Exception $e) {
            $this->_fault('data_invalid', $e->getMessage());
        }

        return (float) $quote->getCustomerBalanceAmountUsed();
    }
}
