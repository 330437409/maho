<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift wrapping adminhtml block for create order items
 */
class Enterprise_GiftWrapping_Block_Adminhtml_Sales_Order_Create_Items extends Mage_Adminhtml_Block_Sales_Order_Create_Abstract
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
        $item = $parent->getData('item');
        return $item instanceof Maho\DataObject ? $item : null;
    }

    /**
     * Prepare html output
     */
    #[\Override]
    protected function _toHtml(): string
    {
        $item = $this->getItem();
        if ($item && $item->getGwId()) {
            return parent::_toHtml();
        }
        return '';
    }

    /**
     * Check whether the item has a custom gift wrapping price
     */
    public function hasCustomPrice(Maho\DataObject $item): bool
    {
        $customPrice = $item->getData('gw_custom_price');
        return $customPrice !== null && $customPrice !== '' && $customPrice !== false;
    }

    /**
     * Retrieve the item's gift wrapping price
     */
    public function getCustomPrice(Maho\DataObject $item): float
    {
        $customPrice = $item->getData('gw_custom_price');
        if (is_numeric($customPrice)) {
            return (float) $customPrice;
        }
        return (float) $item->getGwPrice();
    }
}
