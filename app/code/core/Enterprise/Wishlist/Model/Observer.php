<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Multiple wishlist observer
 */
class Enterprise_Wishlist_Model_Observer
{
    /**
     * Set collection of all items from all wishlists to wishlist helper
     * So all the information about number of items in wishlists will take all wishlist into account
     */
    #[Maho\Config\Observer('controller_action_layout_load_before', area: 'frontend', type: 'singleton', id: 'enterprise_wishlist_init_helper_item_collection')]
    public function initHelperItemCollection(Maho\Event\Observer $observer): void
    {
        $helper = Mage::helper('enterprise_wishlist');
        if (!$helper instanceof Enterprise_Wishlist_Helper_Data || !$helper->isMultipleEnabled()) {
            return;
        }
        $customer = $helper->getCustomer();
        if (!$customer || !$customer->getId()) {
            return;
        }

        /** @var Mage_Wishlist_Model_Resource_Item_Collection $collection */
        $collection = Mage::getModel('wishlist/item')->getCollection()
            ->addCustomerIdFilter((int) $customer->getId())
            ->setVisibilityFilter()
            ->addStoreFilter(Mage::app()->getStore()->getWebsite()->getStoreIds())
            ->setVisibilityFilter();
        $helper->setWishlistItemCollection($collection);
    }
}
