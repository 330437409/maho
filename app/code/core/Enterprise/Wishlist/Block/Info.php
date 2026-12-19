<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Wishlist info block
 */
class Enterprise_Wishlist_Block_Info extends Mage_Wishlist_Block_Abstract
{
    /**
     * Retrieve message block
     */
    #[\Override]
    public function getMessagesBlock(): false|Mage_Core_Block_Messages
    {
        $block = $this->getLayout()?->getBlock('messages');
        return $block instanceof Mage_Core_Block_Messages ? $block : false;
    }

    /**
     * Retrieve form submission url
     */
    public function getToCartUrl(): string
    {
        return $this->getUrl('wishlist/search/addtocart');
    }

    /**
     * Retrieve wishlist owner instance
     */
    public function getWishlistOwner(): Mage_Customer_Model_Customer
    {
        /** @var Mage_Customer_Model_Customer $owner */
        $owner = Mage::getModel('customer/customer');
        $customerId = $this->_getWishlist()->getCustomerId();
        if ($customerId) {
            $owner->load((int) $customerId);
        }
        return $owner;
    }

    /**
     * Retrieve back URL
     */
    public function getBackUrl(): string
    {
        $params = Mage::getSingleton('customer/session')->getData('last_wishlist_search_params');
        if (!is_array($params)) {
            $params = [];
        }
        return $this->getUrl(
            'wishlist/search/results',
            ['_query' => ['params' => $params]],
        );
    }
}
