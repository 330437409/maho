<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift wrapping adminhtml sales order view items
 */
class Enterprise_GiftWrapping_Block_Adminhtml_Sales_Order_View_Link extends Mage_Adminhtml_Block_Template
{
    /**
     * Get order item from parent block
     */
    public function getItem(): ?Maho\DataObject
    {
        $parent = $this->getParentBlock();
        if (!$parent) {
            return null;
        }
        if (method_exists($parent, 'getItem')) {
            $item = $parent->getItem();
            return $item instanceof Maho\DataObject ? $item : null;
        }
        $item = $parent->getData('item');
        return $item instanceof Maho\DataObject ? $item : null;
    }

    /**
     * Get gift wrapping design
     */
    public function getDesign(): string
    {
        $item = $this->getItem();
        if ($item && $item->getGwId()) {
            $wrappingModel = Mage::getModel('enterprise_giftwrapping/wrapping');
            if ($wrappingModel instanceof Enterprise_GiftWrapping_Model_Wrapping) {
                $wrappingModel->load($item->getGwId());
                if ($wrappingModel->getId()) {
                    return (string) $this->escapeHtml((string) $wrappingModel->getDesign());
                }
            }
        }
        return '';
    }

    /**
     * Check ability to display gift wrapping for order items
     */
    public function canDisplayGiftWrappingForItem(): bool
    {
        $item = $this->getItem();
        return $item && $item->getGwId() && $this->getDesign();
    }
}
