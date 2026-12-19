<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * GiftWrapping total calculator for creditmemo
 */
class Enterprise_GiftWrapping_Model_Total_Creditmemo_Giftwrapping extends Mage_Sales_Model_Order_Creditmemo_Total_Abstract
{
    /**
     * Collect gift wrapping totals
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
                && $orderItem->getGwBasePriceInvoiced()
                && (float) $orderItem->getGwBasePriceInvoiced() != (float) $orderItem->getGwBasePriceRefunded()
            ) {
                $orderItem->setGwBasePriceRefunded($orderItem->getGwBasePriceInvoiced());
                $orderItem->setGwPriceRefunded($orderItem->getGwPriceInvoiced());
                $baseRefunded += (float) $orderItem->getGwBasePriceInvoiced() * $qty;
                $refunded += (float) $orderItem->getGwPriceInvoiced() * $qty;
            }
        }
        if ($refunded > 0 || $baseRefunded > 0) {
            $order->setGwItemsBasePriceRefunded((float) $order->getGwItemsBasePriceRefunded() + $baseRefunded);
            $order->setGwItemsPriceRefunded((float) $order->getGwItemsPriceRefunded() + $refunded);
            $creditmemo->setGwItemsBasePrice($baseRefunded);
            $creditmemo->setGwItemsPrice($refunded);
        }

        /**
         * Wrapping for order
         */
        if ($order->getGwId()
            && $order->getGwBasePriceInvoiced()
            && (float) $order->getGwBasePriceInvoiced() != (float) $order->getGwBasePriceRefunded()
        ) {
            $order->setGwBasePriceRefunded($order->getGwBasePriceInvoiced());
            $order->setGwPriceRefunded($order->getGwPriceInvoiced());
            $creditmemo->setGwBasePrice($order->getGwBasePriceInvoiced());
            $creditmemo->setGwPrice($order->getGwPriceInvoiced());
        }

        /**
         * Printed card
         */
        if ($order->getGwAddCard()
            && $order->getGwCardBasePriceInvoiced()
            && (float) $order->getGwCardBasePriceInvoiced() != (float) $order->getGwCardBasePriceRefunded()
        ) {
            $order->setGwCardBasePriceRefunded($order->getGwCardBasePriceInvoiced());
            $order->setGwCardPriceRefunded($order->getGwCardPriceInvoiced());
            $creditmemo->setGwCardBasePrice($order->getGwCardBasePriceInvoiced());
            $creditmemo->setGwCardPrice($order->getGwCardPriceInvoiced());
        }

        $creditmemo->setBaseGrandTotal(
            (float) $creditmemo->getBaseGrandTotal()
            + (float) $creditmemo->getGwItemsBasePrice()
            + (float) $creditmemo->getGwBasePrice()
            + (float) $creditmemo->getGwCardBasePrice(),
        );
        $creditmemo->setGrandTotal(
            (float) $creditmemo->getGrandTotal()
            + (float) $creditmemo->getGwItemsPrice()
            + (float) $creditmemo->getGwPrice()
            + (float) $creditmemo->getGwCardPrice(),
        );

        $creditmemo->setBaseCustomerBalanceReturnMax(
            (float) $creditmemo->getBaseCustomerBalanceReturnMax()
            + (float) $creditmemo->getGwCardBasePrice()
            + (float) $creditmemo->getGwBasePrice()
            + (float) $creditmemo->getGwItemsBasePrice(),
        );
        $creditmemo->setCustomerBalanceReturnMax(
            (float) $creditmemo->getCustomerBalanceReturnMax()
            + (float) $creditmemo->getGwCardPrice()
            + (float) $creditmemo->getGwPrice()
            + (float) $creditmemo->getGwItemsPrice(),
        );

        return $this;
    }
}
