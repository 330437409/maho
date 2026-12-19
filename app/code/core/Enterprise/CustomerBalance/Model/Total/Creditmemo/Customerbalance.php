<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Customer balance creditmemo total
 */
class Enterprise_CustomerBalance_Model_Total_Creditmemo_Customerbalance extends Mage_Sales_Model_Order_Creditmemo_Total_Abstract
{
    #[\Override]
    public function collect(Mage_Sales_Model_Order_Creditmemo $creditmemo): static
    {
        $creditmemo->setBsCustomerBalTotalRefunded(0);
        $creditmemo->setCustomerBalTotalRefunded(0);

        $creditmemo->setBaseCustomerBalanceReturnMax(0);
        $creditmemo->setCustomerBalanceReturnMax(0);

        if (!Mage::helper('enterprise_customerbalance')->isEnabled()) {
            return $this;
        }

        $order = $creditmemo->getOrder();
        $orderBalance = (float) $order->getBaseCustomerBalanceAmount();
        if ($orderBalance && (float) $order->getBaseCustomerBalanceInvoiced() != 0) {
            $balanceLeft = (float) $order->getBaseCustomerBalanceInvoiced()
                - (float) $order->getBaseCustomerBalanceRefunded();

            if ($balanceLeft >= (float) $creditmemo->getBaseGrandTotal()) {
                $baseUsed = (float) $creditmemo->getBaseGrandTotal();
                $used = (float) $creditmemo->getGrandTotal();

                $creditmemo->setBaseGrandTotal(0);
                $creditmemo->setGrandTotal(0);

                $creditmemo->setAllowZeroGrandTotal(true);
            } else {
                $baseUsed = (float) $order->getBaseCustomerBalanceInvoiced()
                    - (float) $order->getBaseCustomerBalanceRefunded();
                $used = (float) $order->getCustomerBalanceInvoiced()
                    - (float) $order->getCustomerBalanceRefunded();

                $creditmemo->setBaseGrandTotal((float) $creditmemo->getBaseGrandTotal() - $baseUsed);
                $creditmemo->setGrandTotal((float) $creditmemo->getGrandTotal() - $used);
            }

            $creditmemo->setBaseCustomerBalanceAmount($baseUsed);
            $creditmemo->setCustomerBalanceAmount($used);
        }

        $creditmemo->setBaseCustomerBalanceReturnMax(
            (float) $creditmemo->getBaseCustomerBalanceReturnMax() + (float) $creditmemo->getBaseGrandTotal(),
        );
        $creditmemo->setBaseCustomerBalanceReturnMax(
            (float) $creditmemo->getBaseCustomerBalanceReturnMax() + (float) $creditmemo->getBaseCustomerBalanceAmount(),
        );
        $creditmemo->setCustomerBalanceReturnMax(
            (float) $creditmemo->getCustomerBalanceReturnMax() + (float) $creditmemo->getCustomerBalanceAmount(),
        );

        return $this;
    }
}
