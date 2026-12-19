<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift wrapping shipment PDF item renderer
 */
class Enterprise_GiftWrapping_Model_Sales_Pdf_Items_Shipment_Giftwrapping extends Enterprise_GiftWrapping_Model_Sales_Pdf_Items_Abstract
{
    /**
     * Prepare item lines
     *
     * @return array<int, mixed>
     */
    #[\Override]
    protected function _prepareLines(): array
    {
        $helper = Mage::helper('enterprise_giftwrapping');
        if (!$helper instanceof Enterprise_GiftWrapping_Helper_Data) {
            return [];
        }
        $lines = [];
        $lines[] = [
            [
                'text' => $helper->__('Gift Wrapping'),
                'feed' => 100,
            ],
        ];

        return $lines;
    }
}
