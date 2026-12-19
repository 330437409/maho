<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Wishlist management block
 */
class Enterprise_Wishlist_Block_Customer_Wishlist_Management extends Mage_Core_Block_Template
{
    /**
     * Id of current customer
     */
    protected ?int $_customerId = null;

    /**
     * Currently selected wishlist
     */
    protected ?Mage_Wishlist_Model_Wishlist $_current = null;

    /**
     * Render block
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

    /**
     * Retrieve customer Id
     */
    protected function _getCustomerId(): ?int
    {
        if ($this->_customerId === null) {
            $customerId = Mage::getSingleton('customer/session')->getCustomerId();
            $this->_customerId = $customerId === null ? null : (int) $customerId;
        }
        return $this->_customerId;
    }

    /**
     * Retrieve wishlist collection
     */
    public function getWishlists(): Mage_Wishlist_Model_Resource_Wishlist_Collection
    {
        /** @var Enterprise_Wishlist_Helper_Data $helper */
        $helper = Mage::helper('enterprise_wishlist');
        return $helper->getCustomerWishlists($this->_getCustomerId());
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
     * Retrieve currently selected wishlist
     */
    public function getCurrentWishlist(): ?Mage_Wishlist_Model_Wishlist
    {
        if (!$this->_current) {
            $wishlistId = $this->getRequest()?->getParam('wishlist_id');
            if ($wishlistId) {
                $current = $this->getWishlists()->getItemById((int) $wishlistId);
                $this->_current = $current instanceof Mage_Wishlist_Model_Wishlist ? $current : null;
            } else {
                $this->_current = $this->getDefaultWishlist();
            }
        }
        return $this->_current;
    }

    /**
     * Build string that displays the number of items in wishlist
     */
    public function getItemCount(Mage_Wishlist_Model_Wishlist $wishlist): string
    {
        /** @var Enterprise_Wishlist_Helper_Data $helper */
        $helper = Mage::helper('enterprise_wishlist');
        $count = $helper->getWishlistItemCount($wishlist);
        if ($count == 1) {
            return $helper->__('1 item');
        }
        return $helper->__('%d items', $count);
    }

    /**
     * Build wishlist management page url
     */
    public function getWishlistManagementUrl(Mage_Wishlist_Model_Wishlist $wishlist): string
    {
        return $this->getUrl('wishlist/*/*', ['wishlist_id' => $wishlist->getId()]);
    }

    /**
     * Retrieve Wishlist creation url
     */
    public function getCreateUrl(): string
    {
        return $this->getUrl('wishlist/index/createwishlist');
    }

    /**
     * Build wishlist edit url
     */
    public function getEditUrl(int|string|null $wishlistId): string
    {
        return $this->getUrl('wishlist/index/editwishlist', ['wishlist_id' => $wishlistId]);
    }

    /**
     * Build wishlist items copy url
     */
    public function getCopySelectedUrl(): string
    {
        return $this->getUrl('wishlist/index/copyitems', ['wishlist_id' => '%wishlist_id%']);
    }

    /**
     * Build wishlist items move url
     */
    public function getMoveSelectedUrl(): string
    {
        return $this->getUrl('wishlist/index/moveitems', ['wishlist_id' => '%wishlist_id%']);
    }

    /**
     * Get wishlist item copy url
     */
    public function getCopyItemUrl(): string
    {
        return $this->getUrl('wishlist/index/copyitem');
    }

    /**
     * Get wishlist item move url
     */
    public function getMoveItemUrl(): string
    {
        return $this->getUrl('wishlist/index/moveitem');
    }

    /**
     * Check whether user multiple wishlist limit reached
     */
    public function canCreateWishlists(Mage_Wishlist_Model_Resource_Wishlist_Collection $wishlists): bool
    {
        /** @var Enterprise_Wishlist_Helper_Data $helper */
        $helper = Mage::helper('enterprise_wishlist');
        return !$helper->isWishlistLimitReached($wishlists);
    }
}
