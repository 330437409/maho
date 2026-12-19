<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift wrapping total block for admin checkout
 */
class Enterprise_GiftWrapping_Block_Adminhtml_Order_Create_Totals extends Mage_Adminhtml_Block_Sales_Order_Create_Totals_Default
{
    /**
     * Return information for showing
     *
     * @return array<string, float>
     */
    public function getValues(): array
    {
        $values = [];
        $total = $this->getData('total');
        $helper = Mage::helper('enterprise_giftwrapping');
        if (!$total instanceof Maho\DataObject || !$helper instanceof Enterprise_GiftWrapping_Helper_Data) {
            return $values;
        }
        $totals = $helper->getTotals($total);
        foreach ($totals as $totalData) {
            $values[$totalData['label']] = $totalData['value'];
        }
        return $values;
    }
}
