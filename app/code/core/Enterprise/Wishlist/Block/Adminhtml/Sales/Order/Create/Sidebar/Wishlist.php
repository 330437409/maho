<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Adminhtml order creation wishlist sidebar block
 */
class Enterprise_Wishlist_Block_Adminhtml_Sales_Order_Create_Sidebar_Wishlist extends Mage_Adminhtml_Block_Sales_Order_Create_Sidebar_Wishlist
{
    /**
     * Retrieve item collection
     */
    #[\Override]
    public function getItemCollection(): \Maho\Data\Collection|false
    {
        $collection = $this->getData('item_collection');
        if ($collection === null) {
            $storeIds = $this->getCreateOrderModel()->getSession()->getStore()->getWebsite()->getStoreIds();
            /** @var Mage_Wishlist_Model_Resource_Item_Collection $itemCollection */
            $itemCollection = Mage::getModel('enterprise_wishlist/item')->getCollection()
                ->addCustomerIdFilter((int) $this->getCustomerId())
                ->addStoreFilter($storeIds)
                ->setVisibilityFilter();
            $collection = $itemCollection->load();
            $this->setData('item_collection', $collection);
        }
        return $collection instanceof \Maho\Data\Collection ? $collection : false;
    }

    /**
     * Retrieve list of customer wishlists with items
     *
     * @return array<int, string>
     */
    public function getWishlists(): array
    {
        $wishlists = [];
        $collection = $this->getItemCollection();
        if ($collection) {
            /** @var Mage_Wishlist_Model_Item $item */
            foreach ($collection as $item) {
                $wishlistId = $item->getWishlistId();
                if ($wishlistId === null) {
                    continue;
                }
                $wishlists[$wishlistId] = (string) $item->getWishlistName();
            }
        }
        ksort($wishlists);
        return $wishlists;
    }
}
