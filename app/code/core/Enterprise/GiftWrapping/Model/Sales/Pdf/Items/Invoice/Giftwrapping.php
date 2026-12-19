<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift wrapping invoice PDF item renderer
 */
class Enterprise_GiftWrapping_Model_Sales_Pdf_Items_Invoice_Giftwrapping extends Enterprise_GiftWrapping_Model_Sales_Pdf_Items_Abstract
{
    /**
     * Prepare item lines
     *
     * @return array<int, mixed>
     */
    #[\Override]
    protected function _prepareLines(): array
    {
        $lines = [];
        $order = $this->getOrder();
        $item = $this->getItem();
        if (!$order || !$item) {
            return $lines;
        }
        $helper = Mage::helper('enterprise_giftwrapping');
        if (!$helper instanceof Enterprise_GiftWrapping_Helper_Data) {
            return $lines;
        }
        $store = $order->getStore();
        $gwPrice = (float) $item->getGwPrice();
        $gwTaxAmount = (float) $item->getGwTaxAmount();

        if ($helper->displaySalesWrappingBothPrices($store)) {
            $lines[] = [
                [
                    'text' => $helper->__('Gift Wrapping'),
                    'feed' => 35,
                ],
                [
                    'text' => $helper->__('Excl. Tax') . ':',
                    'feed' => 395,
                    'align' => 'right',
                ],
                [
                    'text' => $order->formatPriceTxt($gwTaxAmount),
                    'feed' => 495,
                    'font' => 'bold',
                    'align' => 'right',
                ],
            ];
            $lines[] = [
                [
                    'text' => $order->formatPriceTxt($gwPrice),
                    'feed' => 395,
                    'font' => 'bold',
                    'align' => 'right',
                ],
            ];
            $lines[] = [
                [
                    'text' => $helper->__('Incl. Tax') . ':',
                    'feed' => 395,
                    'align' => 'right',
                ],
            ];
            $lines[] = [
                [
                    'text' => $order->formatPriceTxt($gwPrice + $gwTaxAmount),
                    'feed' => 395,
                    'font' => 'bold',
                    'align' => 'right',
                ],
            ];
        } elseif ($helper->displaySalesWrappingIncludeTaxPrice($store)) {
            $lines[] = [
                [
                    'text' => $helper->__('Gift Wrapping'),
                    'feed' => 35,
                ],
                [
                    'text' => $order->formatPriceTxt($gwPrice + $gwTaxAmount),
                    'feed' => 395,
                    'font' => 'bold',
                    'align' => 'right',
                ],
                [
                    'text' => $order->formatPriceTxt($gwTaxAmount),
                    'feed' => 495,
                    'font' => 'bold',
                    'align' => 'right',
                ],
            ];
        } else {
            $lines[] = [
                [
                    'text' => $helper->__('Gift Wrapping'),
                    'feed' => 35,
                ],
                [
                    'text' => $order->formatPriceTxt($gwPrice),
                    'feed' => 395,
                    'font' => 'bold',
                    'align' => 'right',
                ],
                [
                    'text' => $order->formatPriceTxt($gwTaxAmount),
                    'feed' => 495,
                    'font' => 'bold',
                    'align' => 'right',
                ],
            ];
        }

        return $lines;
    }
}
