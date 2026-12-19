<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Behaviour block
 */
class Enterprise_Wishlist_Block_Behaviour extends Mage_Core_Block_Template
{
    /**
     * Retrieve wishlists items
     */
    public function getWishlists(): Mage_Wishlist_Model_Resource_Wishlist_Collection
    {
        /** @var Enterprise_Wishlist_Helper_Data $helper */
        $helper = Mage::helper('enterprise_wishlist');
        return $helper->getCustomerWishlists();
    }

    /**
     * Retrieve add item to wishlist url
     */
    public function getAddItemUrl(): string
    {
        return $this->getUrl('wishlist/index/add', ['wishlist_id' => '%wishlist_id%']);
    }

    /**
     * Retrieve Wishlist creation url
     */
    public function getCreateUrl(): string
    {
        return $this->getUrl('wishlist/index/createwishlist');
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
     * Check whether customer reached wishlist limit
     */
    public function canCreateWishlists(Mage_Wishlist_Model_Resource_Wishlist_Collection $wishlistList): bool
    {
        $customerId = Mage::getSingleton('customer/session')->getCustomerId();
        /** @var Enterprise_Wishlist_Helper_Data $helper */
        $helper = Mage::helper('enterprise_wishlist');
        return !$helper->isWishlistLimitReached($wishlistList) && (bool) $customerId;
    }

    /**
     * Get customer wishlist list
     *
     * @return list<array{id: int|null, name: string}>
     */
    public function getWishlistShortList(): array
    {
        $wishlistData = [];
        /** @var Mage_Wishlist_Model_Wishlist $wishlist */
        foreach ($this->getWishlists() as $wishlist) {
            $id = $wishlist->getId();
            $wishlistData[] = [
                'id' => $id === null ? null : (int) $id,
                'name' => (string) Mage::helper('core')->escapeHtml($wishlist->getName()),
            ];
        }
        return $wishlistData;
    }

    /**
     * Render block html
     */
    #[\Override]
    protected function _toHtml(): string
    {
        /** @var Enterprise_Wishlist_Helper_Data $helper */
        $helper = Mage::helper('enterprise_wishlist');
        if ($helper->isMultipleEnabled()) {
            return parent::_toHtml();
        }
        return '';
    }
}
