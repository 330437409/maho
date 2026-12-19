<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Customer balance invoice total
 */
class Enterprise_CustomerBalance_Model_Total_Invoice_Customerbalance extends Mage_Sales_Model_Order_Invoice_Total_Abstract
{
    #[\Override]
    public function collect(Mage_Sales_Model_Order_Invoice $invoice): static
    {
        if (!Mage::helper('enterprise_customerbalance')->isEnabled()) {
            return $this;
        }
        $order = $invoice->getOrder();
        $orderBalance = (float) $order->getBaseCustomerBalanceAmount();
        if ($orderBalance && (float) $order->getBaseCustomerBalanceInvoiced() != $orderBalance) {
            $balanceLeft = $orderBalance - (float) $order->getBaseCustomerBalanceInvoiced();
            if ($balanceLeft >= (float) $invoice->getBaseGrandTotal()) {
                $baseUsed = (float) $invoice->getBaseGrandTotal();
                $used = (float) $invoice->getGrandTotal();

                $invoice->setBaseGrandTotal(0);
                $invoice->setGrandTotal(0);
            } else {
                $baseUsed = $orderBalance - (float) $order->getBaseCustomerBalanceInvoiced();
                $used = (float) $order->getCustomerBalanceAmount() - (float) $order->getCustomerBalanceInvoiced();

                $invoice->setBaseGrandTotal((float) $invoice->getBaseGrandTotal() - $baseUsed);
                $invoice->setGrandTotal((float) $invoice->getGrandTotal() - $used);
            }

            $invoice->setBaseCustomerBalanceAmount($baseUsed);
            $invoice->setCustomerBalanceAmount($used);
        }
        return $this;
    }
}
