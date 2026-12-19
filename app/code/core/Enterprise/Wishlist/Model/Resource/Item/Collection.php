<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Multiple wishlist item resource collection
 */
class Enterprise_Wishlist_Model_Resource_Item_Collection extends Mage_Wishlist_Model_Resource_Item_Collection
{
    /**
     * Add filtration by customer id
     */
    #[\Override]
    public function addCustomerIdFilter(int $customerId): static
    {
        parent::addCustomerIdFilter($customerId);

        $adapter = $this->getConnection();
        $select = $this->getSelect();
        if (!$adapter || !$select) {
            return $this;
        }

        $defaultWishlistName = Mage::helper('wishlist')->getDefaultWishlistName();
        $wishlistNameExpr = (string) $adapter->getIfNullSql(
            'wishlist.name',
            $adapter->quote($defaultWishlistName),
        );
        $select->columns(['wishlist_name' => $wishlistNameExpr]);
        $this->addFilterToMap('wishlist_name', $wishlistNameExpr);
        return $this;
    }
}
