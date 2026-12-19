<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Wishlist search model
 */
class Enterprise_Wishlist_Model_Search
{
    /**
     * Retrieve wishlist search results by search strategy
     */
    public function getResults(Enterprise_Wishlist_Model_Search_Strategy_Interface $strategy): Mage_Wishlist_Model_Resource_Wishlist_Collection
    {
        /** @var Mage_Wishlist_Model_Resource_Wishlist_Collection $collection */
        $collection = Mage::getModel('wishlist/wishlist')->getCollection();
        $collection->addFieldToFilter('visibility', ['eq' => 1]);
        $strategy->filterCollection($collection);
        return $collection;
    }
}
