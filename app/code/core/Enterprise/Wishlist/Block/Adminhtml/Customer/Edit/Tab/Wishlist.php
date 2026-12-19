<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Adminhtml customer edit tab wishlist grid
 */
class Enterprise_Wishlist_Block_Adminhtml_Customer_Edit_Tab_Wishlist extends Mage_Adminhtml_Block_Customer_Edit_Tab_Wishlist
{
    /**
     * Create customer wishlist item collection
     */
    #[\Override]
    protected function _createCollection(): Mage_Wishlist_Model_Resource_Item_Collection
    {
        /** @var Mage_Wishlist_Model_Resource_Item_Collection $collection */
        $collection = Mage::getModel('enterprise_wishlist/item')->getCollection();
        return $collection;
    }

    /**
     * Prepare customer wishlist product collection across all customer wishlists
     */
    #[\Override]
    protected function _prepareCollection(): static
    {
        $customer = Mage::registry('current_customer');
        if (!$customer instanceof Mage_Customer_Model_Customer) {
            return parent::_prepareCollection();
        }

        $collection = $this->_createCollection()
            ->addCustomerIdFilter((int) $customer->getId())
            ->resetSortOrder()
            ->setDaysInWishlist(true)
            ->addStoreData();
        $this->setCollection($collection);

        return parent::_prepareCollection();
    }

    /**
     * Prepare grid columns
     */
    #[\Override]
    protected function _prepareColumns(): static
    {
        $this->addColumn('wishlist_name', [
            'header' => Mage::helper('wishlist')->__('Wishlist'),
            'index' => 'wishlist_name',
        ]);

        return parent::_prepareColumns();
    }
}
