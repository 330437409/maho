<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Wishlist sidebar block
 */
class Enterprise_Wishlist_Block_Customer_Sidebar extends Mage_Wishlist_Block_Customer_Sidebar
{
    /**
     * Retrieve wishlist helper
     */
    #[\Override]
    protected function _getHelper(): Enterprise_Wishlist_Helper_Data
    {
        $helper = $this->helper('enterprise_wishlist');
        if (!$helper instanceof Enterprise_Wishlist_Helper_Data) {
            throw new Mage_Core_Exception('Enterprise wishlist helper is unavailable.');
        }
        return $helper;
    }

    /**
     * Retrieve block title
     */
    #[\Override]
    public function getTitle(): string
    {
        if ($this->_getHelper()->isMultipleEnabled()) {
            return $this->__('My Wishlists <small>(%d)</small>', $this->getItemCount() ?? 0);
        }
        return parent::getTitle();
    }

    /**
     * Create wishlist item collection
     */
    #[\Override]
    protected function _createWishlistItemCollection(): Mage_Wishlist_Model_Resource_Item_Collection
    {
        return $this->_getHelper()->getWishlistItemCollection();
    }

    /**
     * Retrieve cache tags
     *
     * @return array<int, string>
     */
    #[\Override]
    public function getCacheTags(): array
    {
        return array_merge(
            parent::getCacheTags(),
            $this->getItemsTags($this->getWishlistItems()),
        );
    }
}
