<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift wrapping adminhtml block for view order items
 */
class Enterprise_GiftWrapping_Block_Adminhtml_Sales_Order_View_Items extends Mage_Adminhtml_Block_Sales_Items_Abstract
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
}
