<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift Wrapping Adminhtml Block
 */
class Enterprise_GiftWrapping_Block_Adminhtml_Sales_Totals extends Mage_Core_Block_Template
{
    /**
     * Initialize gift wrapping and printed card totals for order/invoice/creditmemo
     */
    public function initTotals(): static
    {
        $parent = $this->getParentBlock();
        if (!$parent instanceof Mage_Sales_Block_Order_Totals) {
            return $this;
        }
        $source = $parent->getSource();
        $helper = Mage::helper('enterprise_giftwrapping');
        if (!$source || !$helper instanceof Enterprise_GiftWrapping_Helper_Data) {
            return $this;
        }
        foreach ($helper->getTotals($source) as $total) {
            $parent->addTotalBefore(new Maho\DataObject($total), 'tax');
        }
        return $this;
    }
}
