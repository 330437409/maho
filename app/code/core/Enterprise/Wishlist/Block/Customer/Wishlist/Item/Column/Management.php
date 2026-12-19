<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Wishlist item management column (copy, move, etc.)
 */
class Enterprise_Wishlist_Block_Customer_Wishlist_Item_Column_Management extends Mage_Wishlist_Block_Customer_Wishlist_Item_Column
{
    /**
     * Render block
     *
     * @phpstan-return bool
     */
    // @phpstan-ignore method.childReturnType (parent column is annotated @return true, but subclasses may hide the column)
    #[\Override]
    public function isEnabled(): bool
    {
        /** @var Enterprise_Wishlist_Helper_Data $helper */
        $helper = Mage::helper('enterprise_wishlist');
        return $helper->isMultipleEnabled();
    }

    /**
     * Retrieve current customer wishlist collection
     */
    public function getWishlists(): Mage_Wishlist_Model_Resource_Wishlist_Collection
    {
        /** @var Enterprise_Wishlist_Helper_Data $helper */
        $helper = Mage::helper('enterprise_wishlist');
        return $helper->getCustomerWishlists();
    }

    /**
     * Retrieve default wishlist for current customer
     */
    public function getDefaultWishlist(): Mage_Wishlist_Model_Wishlist
    {
        /** @var Enterprise_Wishlist_Helper_Data $helper */
        $helper = Mage::helper('enterprise_wishlist');
        return $helper->getDefaultWishlist();
    }

    /**
     * Retrieve current wishlist
     */
    public function getCurrentWishlist(): Mage_Wishlist_Model_Wishlist
    {
        return Mage::helper('wishlist')->getWishlist()
            ?? Mage::helper('enterprise_wishlist')->getDefaultWishlist();
    }

    /**
     * Check whether user multiple wishlist limit reached
     */
    public function canCreateWishlists(Mage_Wishlist_Model_Resource_Wishlist_Collection $wishlists): bool
    {
        $customerId = Mage::getSingleton('customer/session')->getCustomerId();
        /** @var Enterprise_Wishlist_Helper_Data $helper */
        $helper = Mage::helper('enterprise_wishlist');
        return !$helper->isWishlistLimitReached($wishlists) && (bool) $customerId;
    }

    /**
     * Get wishlist item copy url
     */
    public function getCopyItemUrl(): string
    {
        return $this->getUrl('wishlist/index/copyitem');
    }
}
