<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Multiple wishlist search results block
 */
class Enterprise_Wishlist_Block_Search_Results extends Mage_Core_Block_Template
{
    /**
     * Retrieve wishlist search results
     */
    public function getSearchResults(): ?Mage_Wishlist_Model_Resource_Wishlist_Collection
    {
        $results = Mage::registry('search_results');
        return $results instanceof Mage_Wishlist_Model_Resource_Wishlist_Collection ? $results : null;
    }

    /**
     * Return frontend registry link
     */
    public function getWishlistLink(Mage_Wishlist_Model_Wishlist $item): string
    {
        return $this->getUrl('*/search/view', ['wishlist_id' => $item->getId()]);
    }
}
