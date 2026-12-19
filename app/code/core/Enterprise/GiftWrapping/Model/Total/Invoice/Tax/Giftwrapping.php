<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * GiftWrapping total tax calculator for invoice
 */
class Enterprise_GiftWrapping_Model_Total_Invoice_Tax_Giftwrapping extends Mage_Sales_Model_Order_Invoice_Total_Abstract
{
    /**
     * Collect gift wrapping tax totals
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
                && $orderItem->getGwBaseTaxAmount()
                && (float) $orderItem->getGwBaseTaxAmount() != (float) $orderItem->getGwBaseTaxAmountInvoiced()
            ) {
                $orderItem->setGwBaseTaxAmountInvoiced($orderItem->getGwBaseTaxAmount());
                $orderItem->setGwTaxAmountInvoiced($orderItem->getGwTaxAmount());
                $baseInvoiced += (float) $orderItem->getGwBaseTaxAmount() * $qty;
                $invoiced += (float) $orderItem->getGwTaxAmount() * $qty;
            }
        }
        if ($invoiced > 0 || $baseInvoiced > 0) {
            $order->setGwItemsBaseTaxInvoiced((float) $order->getGwItemsBaseTaxInvoiced() + $baseInvoiced);
            $order->setGwItemsTaxInvoiced((float) $order->getGwItemsTaxInvoiced() + $invoiced);
            $invoice->setGwItemsBaseTaxAmount($baseInvoiced);
            $invoice->setGwItemsTaxAmount($invoiced);
        }

        /**
         * Wrapping for order
         */
        if ($order->getGwId()
            && $order->getGwBaseTaxAmount()
            && (float) $order->getGwBaseTaxAmount() != (float) $order->getGwBaseTaxAmountInvoiced()
        ) {
            $order->setGwBaseTaxAmountInvoiced($order->getGwBaseTaxAmount());
            $order->setGwTaxAmountInvoiced($order->getGwTaxAmount());
            $invoice->setGwBaseTaxAmount($order->getGwBaseTaxAmount());
            $invoice->setGwTaxAmount($order->getGwTaxAmount());
        }

        /**
         * Printed card
         */
        if ($order->getGwAddCard()
            && $order->getGwCardBaseTaxAmount()
            && (float) $order->getGwCardBaseTaxAmount() != (float) $order->getGwCardBaseTaxInvoiced()
        ) {
            $order->setGwCardBaseTaxInvoiced($order->getGwCardBaseTaxAmount());
            $order->setGwCardTaxInvoiced($order->getGwCardTaxAmount());
            $invoice->setGwCardBaseTaxAmount($order->getGwCardBaseTaxAmount());
            $invoice->setGwCardTaxAmount($order->getGwCardTaxAmount());
        }

        if (!$invoice->isLast()) {
            $baseTaxAmount = (float) $invoice->getGwItemsBaseTaxAmount()
                + (float) $invoice->getGwBaseTaxAmount()
                + (float) $invoice->getGwCardBaseTaxAmount();
            $taxAmount = (float) $invoice->getGwItemsTaxAmount()
                + (float) $invoice->getGwTaxAmount()
                + (float) $invoice->getGwCardTaxAmount();
            $invoice->setBaseTaxAmount((float) $invoice->getBaseTaxAmount() + $baseTaxAmount);
            $invoice->setTaxAmount((float) $invoice->getTaxAmount() + $taxAmount);
            $invoice->setBaseGrandTotal((float) $invoice->getBaseGrandTotal() + $baseTaxAmount);
            $invoice->setGrandTotal((float) $invoice->getGrandTotal() + $taxAmount);
        }

        return $this;
    }
}
