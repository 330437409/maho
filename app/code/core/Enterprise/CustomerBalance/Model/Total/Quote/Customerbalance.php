<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Customer balance quote total
 */
class Enterprise_CustomerBalance_Model_Total_Quote_Customerbalance extends Mage_Sales_Model_Quote_Address_Total_Abstract
{
    public function __construct()
    {
        $this->setCode('customerbalance');
    }

    #[\Override]
    public function collect(Mage_Sales_Model_Quote_Address $address): static
    {
        if (!Mage::helper('enterprise_customerbalance')->isEnabled()) {
            return $this;
        }
        $quote = $address->getQuote();
        if (!$quote instanceof Mage_Sales_Model_Quote) {
            return $this;
        }
        if (!$quote->getCustomerBalanceCollected()) {
            $quote->setBaseCustomerBalAmountUsed(0);
            $quote->setCustomerBalanceAmountUsed(0);
            $quote->setCustomerBalanceCollected(true);
        }

        $baseBalance = $balance = 0.0;
        if ($quote->getCustomer()->getId() && $quote->getUseCustomerBalance()) {
            $balanceModel = Mage::helper('enterprise_customerbalance')
                ->getCustomerBalanceModelFromSalesEntity($quote);
            if ($balanceModel) {
                $baseBalance = $balanceModel->getAmount();
                $balance = (float) $quote->getStore()->convertPrice($baseBalance);
            }
        }

        $baseAmountLeft = $baseBalance - (float) $quote->getBaseCustomerBalAmountUsed();
        $amountLeft = $balance - (float) $quote->getCustomerBalanceAmountUsed();

        if ($baseAmountLeft >= (float) $address->getBaseGrandTotal()) {
            $baseUsed = (float) $address->getBaseGrandTotal();
            $used = (float) $address->getGrandTotal();

            $address->setBaseGrandTotal(0);
            $address->setGrandTotal(0);
        } else {
            $baseUsed = $baseAmountLeft;
            $used = $amountLeft;

            $address->setBaseGrandTotal((float) $address->getBaseGrandTotal() - $baseAmountLeft);
            $address->setGrandTotal((float) $address->getGrandTotal() - $amountLeft);
        }

        $baseTotalUsed = (float) $quote->getBaseCustomerBalAmountUsed() + $baseUsed;
        $totalUsed = (float) $quote->getCustomerBalanceAmountUsed() + $used;

        $quote->setBaseCustomerBalAmountUsed($baseTotalUsed);
        $quote->setCustomerBalanceAmountUsed($totalUsed);

        $address->setBaseCustomerBalanceAmount($baseUsed);
        $address->setCustomerBalanceAmount($used);

        return $this;
    }

    #[\Override]
    public function fetch(Mage_Sales_Model_Quote_Address $address): static
    {
        if (!Mage::helper('enterprise_customerbalance')->isEnabled()) {
            return $this;
        }
        if ((float) $address->getCustomerBalanceAmount()) {
            $address->addTotal([
                'code'  => $this->getCode(),
                'title' => Mage::helper('enterprise_customerbalance')->__('Store Credit'),
                'value' => -(float) $address->getCustomerBalanceAmount(),
            ]);
        }
        return $this;
    }
}
