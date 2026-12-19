<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift wrapping credit memo PDF item renderer
 */
class Enterprise_GiftWrapping_Model_Sales_Pdf_Items_Creditmemo_Giftwrapping extends Enterprise_GiftWrapping_Model_Sales_Pdf_Items_Abstract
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

        $lines[] = [
            [
                'text' => $helper->__('Gift Wrapping'),
                'feed' => 35,
            ],
            [
                'text' => $order->formatPriceTxt((float) $item->getGwPrice()),
                'feed' => 330,
                'font' => 'bold',
                'align' => 'right',
            ],
            [
                'text' => $order->formatPriceTxt((float) $item->getGwTaxAmount()),
                'feed' => 495,
                'font' => 'bold',
                'align' => 'right',
            ],
            [
                'text' => $order->formatPriceTxt((float) $item->getGwPrice() + (float) $item->getGwTaxAmount()),
                'feed' => 565,
                'font' => 'bold',
                'align' => 'right',
            ],
        ];

        return $lines;
    }
}
