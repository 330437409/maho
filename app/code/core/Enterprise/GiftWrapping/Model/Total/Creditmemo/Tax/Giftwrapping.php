<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * GiftWrapping total tax calculator for creditmemo
 */
class Enterprise_GiftWrapping_Model_Total_Creditmemo_Tax_Giftwrapping extends Mage_Sales_Model_Order_Creditmemo_Total_Abstract
{
    /**
     * Collect gift wrapping tax totals
     */
    #[\Override]
    public function collect(Mage_Sales_Model_Order_Creditmemo $creditmemo): static
    {
        $order = $creditmemo->getOrder();

        /**
         * Wrapping for items
         */
        $refunded = 0.0;
        $baseRefunded = 0.0;
        foreach ($creditmemo->getAllItems() as $creditmemoItem) {
            $qty = (float) $creditmemoItem->getQty();
            if (!$qty) {
                continue;
            }
            $orderItem = $creditmemoItem->getOrderItem();
            if ($orderItem
                && $orderItem->getGwId()
                && $orderItem->getGwBaseTaxAmountInvoiced()
                && (float) $orderItem->getGwBaseTaxAmountInvoiced() != (float) $orderItem->getGwBaseTaxAmountRefunded()
            ) {
                $orderItem->setGwBaseTaxAmountRefunded($orderItem->getGwBaseTaxAmountInvoiced());
                $orderItem->setGwTaxAmountRefunded($orderItem->getGwTaxAmountInvoiced());
                $baseRefunded += (float) $orderItem->getGwBaseTaxAmountInvoiced() * $qty;
                $refunded += (float) $orderItem->getGwTaxAmountInvoiced() * $qty;
            }
        }
        if ($refunded > 0 || $baseRefunded > 0) {
            $order->setGwItemsBaseTaxRefunded((float) $order->getGwItemsBaseTaxRefunded() + $baseRefunded);
            $order->setGwItemsTaxRefunded((float) $order->getGwItemsTaxRefunded() + $refunded);
            $creditmemo->setGwItemsBaseTaxAmount($baseRefunded);
            $creditmemo->setGwItemsTaxAmount($refunded);
        }

        /**
         * Wrapping for order
         */
        if ($order->getGwId()
            && $order->getGwBaseTaxAmountInvoiced()
            && (float) $order->getGwBaseTaxAmountInvoiced() != (float) $order->getGwBaseTaxAmountRefunded()
        ) {
            $order->setGwBaseTaxAmountRefunded($order->getGwBaseTaxAmountInvoiced());
            $order->setGwTaxAmountRefunded($order->getGwTaxAmountInvoiced());
            $creditmemo->setGwBaseTaxAmount($order->getGwBaseTaxAmountInvoiced());
            $creditmemo->setGwTaxAmount($order->getGwTaxAmountInvoiced());
        }

        /**
         * Printed card
         */
        if ($order->getGwAddCard()
            && $order->getGwCardBaseTaxInvoiced()
            && (float) $order->getGwCardBaseTaxInvoiced() != (float) $order->getGwCardBaseTaxRefunded()
        ) {
            $order->setGwCardBaseTaxRefunded($order->getGwCardBaseTaxInvoiced());
            $order->setGwCardTaxRefunded($order->getGwCardTaxInvoiced());
            $creditmemo->setGwCardBaseTaxAmount($order->getGwCardBaseTaxInvoiced());
            $creditmemo->setGwCardTaxAmount($order->getGwCardTaxInvoiced());
        }

        $baseTaxAmount = (float) $creditmemo->getGwItemsBaseTaxAmount()
            + (float) $creditmemo->getGwBaseTaxAmount()
            + (float) $creditmemo->getGwCardBaseTaxAmount();
        $taxAmount = (float) $creditmemo->getGwItemsTaxAmount()
            + (float) $creditmemo->getGwTaxAmount()
            + (float) $creditmemo->getGwCardTaxAmount();
        $creditmemo->setBaseTaxAmount((float) $creditmemo->getBaseTaxAmount() + $baseTaxAmount);
        $creditmemo->setTaxAmount((float) $creditmemo->getTaxAmount() + $taxAmount);
        $creditmemo->setBaseGrandTotal((float) $creditmemo->getBaseGrandTotal() + $baseTaxAmount);
        $creditmemo->setGrandTotal((float) $creditmemo->getGrandTotal() + $taxAmount);

        $creditmemo->setBaseCustomerBalanceReturnMax(
            (float) $creditmemo->getBaseCustomerBalanceReturnMax() + $baseTaxAmount,
        );
        $creditmemo->setCustomerBalanceReturnMax(
            (float) $creditmemo->getCustomerBalanceReturnMax() + $taxAmount,
        );

        return $this;
    }
}
