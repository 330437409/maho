<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Wishlist item selector column for salable items
 */
class Enterprise_Wishlist_Block_Customer_Wishlist_Item_Column_Selector_Cart extends Enterprise_Wishlist_Block_Customer_Wishlist_Item_Column_Selector
{
    /**
     * Retrieve block html
     */
    #[\Override]
    protected function _toHtml(): string
    {
        $item = $this->getItem();
        if ($item instanceof Mage_Wishlist_Model_Item && $item->getProduct()->isSaleable()) {
            return parent::_toHtml();
        }
        return '';
    }
}
