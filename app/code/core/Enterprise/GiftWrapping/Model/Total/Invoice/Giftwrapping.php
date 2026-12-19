<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * GiftWrapping total calculator for invoice
 */
class Enterprise_GiftWrapping_Model_Total_Invoice_Giftwrapping extends Mage_Sales_Model_Order_Invoice_Total_Abstract
{
    /**
     * Collect gift wrapping totals
     */
    #[\Override]
    public function collect(Mage_Sales_Model_Order_Invoice $invoice): static
    {
        $order = $invoice->getOrder();

        /**
         * Wrapping for items
         */
        $invoiced = 0.0;
        $baseInvoiced = 0.0;
        foreach ($invoice->getAllItems() as $invoiceItem) {
            $qty = (float) $invoiceItem->getQty();
            if (!$qty) {
                continue;
            }
            $orderItem = $invoiceItem->getOrderItem();
            if ($orderItem
                && $orderItem->getGwId()
                && $orderItem->getGwBasePrice()
                && (float) $orderItem->getGwBasePrice() != (float) $orderItem->getGwBasePriceInvoiced()
            ) {
                $orderItem->setGwBasePriceInvoiced($orderItem->getGwBasePrice());
                $orderItem->setGwPriceInvoiced($orderItem->getGwPrice());
                $baseInvoiced += (float) $orderItem->getGwBasePrice() * $qty;
                $invoiced += (float) $orderItem->getGwPrice() * $qty;
            }
        }
        if ($invoiced > 0 || $baseInvoiced > 0) {
            $order->setGwItemsBasePriceInvoiced((float) $order->getGwItemsBasePriceInvoiced() + $baseInvoiced);
            $order->setGwItemsPriceInvoiced((float) $order->getGwItemsPriceInvoiced() + $invoiced);
            $invoice->setGwItemsBasePrice($baseInvoiced);
            $invoice->setGwItemsPrice($invoiced);
        }

        /**
         * Wrapping for order
         */
        if ($order->getGwId()
            && $order->getGwBasePrice()
            && (float) $order->getGwBasePrice() != (float) $order->getGwBasePriceInvoiced()
        ) {
            $order->setGwBasePriceInvoiced($order->getGwBasePrice());
            $order->setGwPriceInvoiced($order->getGwPrice());
            $invoice->setGwBasePrice($order->getGwBasePrice());
            $invoice->setGwPrice($order->getGwPrice());
        }

        /**
         * Printed card
         */
        if ($order->getGwAddCard()
            && $order->getGwCardBasePrice()
            && (float) $order->getGwCardBasePrice() != (float) $order->getGwCardBasePriceInvoiced()
        ) {
            $order->setGwCardBasePriceInvoiced($order->getGwCardBasePrice());
            $order->setGwCardPriceInvoiced($order->getGwCardPrice());
            $invoice->setGwCardBasePrice($order->getGwCardBasePrice());
            $invoice->setGwCardPrice($order->getGwCardPrice());
        }

        $invoice->setBaseGrandTotal(
            (float) $invoice->getBaseGrandTotal()
            + (float) $invoice->getGwItemsBasePrice()
            + (float) $invoice->getGwBasePrice()
            + (float) $invoice->getGwCardBasePrice(),
        );
        $invoice->setGrandTotal(
            (float) $invoice->getGrandTotal()
            + (float) $invoice->getGwItemsPrice()
            + (float) $invoice->getGwPrice()
            + (float) $invoice->getGwCardPrice(),
        );
        return $this;
    }
}
