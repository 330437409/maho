<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Wishlist rss feed block
 */
class Enterprise_Wishlist_Block_Rss extends Mage_Rss_Block_Wishlist
{
    /**
     * Retrieve Wishlist model
     */
    #[\Override]
    protected function _getWishlist(): Mage_Wishlist_Model_Wishlist
    {
        if ($this->_wishlist === null) {
            /** @var Mage_Wishlist_Model_Wishlist $wishlist */
            $wishlist = Mage::getModel('wishlist/wishlist');
            $wishlistId = $this->getRequest()?->getParam('wishlist_id');
            if ($wishlistId) {
                $wishlist->load((int) $wishlistId);
            } elseif ($this->_getCustomer()->getId()) {
                $wishlist->loadByCustomer($this->_getCustomer());
            }
            $this->_wishlist = $wishlist;
        }
        return $this->_wishlist;
    }

    /**
     * Build feed title
     */
    #[\Override]
    protected function _getTitle(): string
    {
        /** @var Enterprise_Wishlist_Helper_Data $helper */
        $helper = Mage::helper('enterprise_wishlist');
        $customer = $this->_getCustomer();
        $wishlist = $this->_getWishlist();
        if ((int) $wishlist->getCustomerId() !== (int) $customer->getId()) {
            /** @var Mage_Customer_Model_Customer $customer */
            $customer = Mage::getModel('customer/customer')->load((int) $wishlist->getCustomerId());
        }
        if ($helper->isWishlistDefault($wishlist)
            && $wishlist->getName() === $helper->getDefaultWishlistName()
        ) {
            return $helper->__('%s\'s Wishlist', $customer->getName());
        }
        return $helper->__('%s\'s Wishlist (%s)', $customer->getName(), $wishlist->getName());
    }
}
