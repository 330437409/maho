<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift wrapping order PDF total
 */
class Enterprise_GiftWrapping_Model_Sales_Pdf_Order extends Mage_Sales_Model_Order_Pdf_Total_Default
{
    /**
     * Get tax amount for gift wrapping for order
     */
    protected function _getTaxAmount(): float
    {
        $source = $this->getSource();
        return $source ? (float) $source->getGwTaxAmount() : 0.0;
    }

    /**
     * Get array of arrays with totals information for display in PDF
     *
     * @return list<array{amount: string, label: string, font_size: int}>
     */
    #[\Override]
    public function getTotalsForDisplay(): array
    {
        $order = $this->getOrder();
        if (!$order) {
            return [];
        }
        $helper = Mage::helper('enterprise_giftwrapping');
        if (!$helper instanceof Enterprise_GiftWrapping_Helper_Data) {
            return [];
        }
        $amountValue = (float) $this->getAmount();
        $amount = $order->formatPriceTxt($amountValue);
        $amountInclTax = $order->formatPriceTxt($amountValue + $this->_getTaxAmount());

        $store = $order->getStore();
        $fontSize = $this->getFontSize() ?: 7;
        $title = (string) $this->getTitle();
        $amountPrefix = (string) $this->getAmountPrefix();

        if ($helper->displaySalesWrappingBothPrices($store)) {
            $totals = [
                [
                    'amount' => $amountPrefix . $amount,
                    'label' => $helper->__($title . ' (Excl. Tax)') . ':',
                    'font_size' => $fontSize,
                ],
                [
                    'amount' => $amountPrefix . $amountInclTax,
                    'label' => $helper->__($title . ' (Incl. Tax)') . ':',
                    'font_size' => $fontSize,
                ],
            ];
        } elseif ($helper->displaySalesWrappingIncludeTaxPrice($store)) {
            $totals = [[
                'amount' => $amountPrefix . $amountInclTax,
                'label' => $helper->__($title . ' (Incl. Tax)') . ':',
                'font_size' => $fontSize,
            ]];
        } else {
            $totals = [[
                'amount' => $amountPrefix . $amount,
                'label' => $helper->__($title) . ':',
                'font_size' => $fontSize,
            ]];
        }

        return $totals;
    }
}
