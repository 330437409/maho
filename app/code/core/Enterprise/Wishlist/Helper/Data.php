<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Multiple wishlist helper
 */
class Enterprise_Wishlist_Helper_Data extends Mage_Wishlist_Helper_Data
{
    #[\Override]
    protected ?string $_moduleName = 'Enterprise_Wishlist';

    /**
     * The list of default wishlists grouped by customer id
     *
     * @var array<int, Mage_Wishlist_Model_Wishlist>
     */
    protected array $_defaultWishlistsByCustomer = [];

    #[\Override]
    protected function _createWishlistItemCollection(): Mage_Wishlist_Model_Resource_Item_Collection
    {
        $customer = $this->getCustomer();
        if ($this->isMultipleEnabled() && $customer) {
            /** @var Mage_Wishlist_Model_Resource_Item_Collection $collection */
            $collection = Mage::getModel('wishlist/item')->getCollection()
                ->addCustomerIdFilter((int) $customer->getId())
                ->addStoreFilter(Mage::app()->getStore()->getWebsite()->getStoreIds())
                ->setVisibilityFilter();
            return $collection;
        }
        return parent::_createWishlistItemCollection();
    }

    public function setWishlistItemCollection(Mage_Wishlist_Model_Resource_Item_Collection $collection): static
    {
        $this->_wishlistItemCollection = $collection;
        return $this;
    }

    #[\Override]
    public function getCustomer(): ?Mage_Customer_Model_Customer
    {
        return parent::getCustomer();
    }

    /**
     * Check whether multiple wishlist is enabled
     */
    public function isMultipleEnabled(): bool
    {
        return $this->isModuleOutputEnabled()
            && Mage::getStoreConfigFlag('wishlist/general/active')
            && Mage::getStoreConfigFlag('wishlist/general/multiple_enabled');
    }

    /**
     * Check whether given wishlist is default for its customer
     */
    public function isWishlistDefault(Mage_Wishlist_Model_Wishlist $wishlist): bool
    {
        return (int) $this->getDefaultWishlist($wishlist->getCustomerId())->getId() === (int) $wishlist->getId();
    }

    /**
     * Retrieve customer's default wishlist
     */
    public function getDefaultWishlist(?int $customerId = null): Mage_Wishlist_Model_Wishlist
    {
        if (!$customerId && ($customer = $this->getCustomer())) {
            $customerId = (int) $customer->getId();
        }
        $customerId ??= 0;
        if (!isset($this->_defaultWishlistsByCustomer[$customerId])) {
            /** @var Mage_Wishlist_Model_Wishlist $wishlist */
            $wishlist = Mage::getModel('wishlist/wishlist');
            $wishlist->loadByCustomer($customerId, false);
            $this->_defaultWishlistsByCustomer[$customerId] = $wishlist;
        }
        return $this->_defaultWishlistsByCustomer[$customerId];
    }

    /**
     * Get max allowed number of wishlists per customer
     */
    public function getWishlistLimit(): int
    {
        return (int) Mage::getStoreConfig('wishlist/general/multiple_wishlist_number');
    }

    /**
     * Check whether given wishlist collection size exceeds wishlist limit
     */
    public function isWishlistLimitReached(Mage_Wishlist_Model_Resource_Wishlist_Collection $wishlistList): bool
    {
        return count($wishlistList) >= $this->getWishlistLimit();
    }

    /**
     * Retrieve Wishlist collection by customer id
     */
    public function getCustomerWishlists(?int $customerId = null): Mage_Wishlist_Model_Resource_Wishlist_Collection
    {
        if (!$customerId && ($customer = $this->getCustomer())) {
            $customerId = (int) $customer->getId();
        }
        $customerId ??= 0;

        $wishlistsByCustomer = Mage::registry('wishlists_by_customer');
        if (!is_array($wishlistsByCustomer)) {
            $wishlistsByCustomer = [];
        }
        if (!isset($wishlistsByCustomer[$customerId])) {
            /** @var Mage_Wishlist_Model_Resource_Wishlist_Collection $collection */
            $collection = Mage::getModel('wishlist/wishlist')->getCollection();
            $collection->filterByCustomerId($customerId);
            $wishlistsByCustomer[$customerId] = $collection;
            Mage::register('wishlists_by_customer', $wishlistsByCustomer);
        }

        /** @var Mage_Wishlist_Model_Resource_Wishlist_Collection $collection */
        $collection = $wishlistsByCustomer[$customerId];
        return $collection;
    }

    /**
     * Retrieve number of wishlist items in given wishlist
     */
    public function getWishlistItemCount(Mage_Wishlist_Model_Wishlist $wishlist): int
    {
        $collection = $wishlist->getItemsCollection();
        if (Mage::getStoreConfigFlag(self::XML_PATH_WISHLIST_LINK_USE_QTY)) {
            return $collection->getItemsQty();
        }
        return $collection->getSize();
    }
}
