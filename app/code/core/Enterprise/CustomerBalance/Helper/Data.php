<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Customer balance helper
 */
class Enterprise_CustomerBalance_Helper_Data extends Mage_Core_Helper_Abstract
{
    public const string XML_PATH_ENABLED     = 'customer/enterprise_customerbalance/is_enabled';
    public const string XML_PATH_AUTO_REFUND = 'customer/enterprise_customerbalance/refund_automatically';

    /**
     * Check whether customer balance functionality is enabled.
     */
    public function isEnabled(): bool
    {
        return Mage::getStoreConfigFlag(self::XML_PATH_ENABLED);
    }

    /**
     * Check whether automatic refund to store credit is enabled.
     */
    public function isAutoRefundEnabled(): bool
    {
        return Mage::getStoreConfigFlag(self::XML_PATH_AUTO_REFUND);
    }

    /**
     * Get the customer balance model for a quote or an order.
     */
    public function getCustomerBalanceModelFromSalesEntity(
        Mage_Sales_Model_Order|Mage_Sales_Model_Quote $salesEntity,
    ): Enterprise_CustomerBalance_Model_Balance|false {
        if ($salesEntity instanceof Mage_Sales_Model_Order) {
            $customerId = (int) $salesEntity->getCustomerId();
            $quote = $salesEntity->getQuote();
            if (!$quote && $salesEntity->getQuoteId()) {
                $loadedQuote = Mage::getModel('sales/quote');
                if ($loadedQuote instanceof Mage_Sales_Model_Quote) {
                    $loadedQuote->setStoreId($salesEntity->getStoreId())->load($salesEntity->getQuoteId());
                    if ($loadedQuote->getId()) {
                        $quote = $loadedQuote;
                    }
                }
            }
        } else {
            $customerId = (int) $salesEntity->getCustomer()->getId();
            $quote = $salesEntity;
        }

        if (!$customerId) {
            return false;
        }

        $customerBalanceModel = Mage::getModel('enterprise_customerbalance/balance');
        if (!$customerBalanceModel instanceof Enterprise_CustomerBalance_Model_Balance) {
            return false;
        }

        $store = Mage::app()->getStore($salesEntity->getStoreId());
        $customerBalanceModel
            ->setCustomerId($customerId)
            ->setWebsiteId((int) $store->getWebsiteId())
            ->loadByCustomer();

        if ($quote instanceof Mage_Sales_Model_Quote
            && (float) $quote->getBaseCustomerBalanceVirtualAmount() > 0
        ) {
            $customerBalanceModel->setAmount(
                $customerBalanceModel->getAmount() + (float) $quote->getBaseCustomerBalanceVirtualAmount(),
            );
        }

        return $customerBalanceModel;
    }
}
