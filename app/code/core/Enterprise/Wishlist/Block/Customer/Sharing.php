<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Wishlist sharing block
 */
class Enterprise_Wishlist_Block_Customer_Sharing extends Mage_Wishlist_Block_Customer_Sharing
{
    /**
     * Retrieve send form action URL
     */
    #[\Override]
    public function getSendUrl(): string
    {
        return $this->getUrl(
            '*/*/send',
            ['wishlist_id' => Mage::helper('wishlist')->getWishlist()?->getId()],
        );
    }

    /**
     * Retrieve back button url
     */
    #[\Override]
    public function getBackUrl(): string
    {
        return $this->getUrl(
            '*/*/index',
            ['wishlist_id' => Mage::helper('wishlist')->getWishlist()?->getId()],
        );
    }

    /**
     * Prepare layout
     */
    #[\Override]
    protected function _prepareLayout(): static
    {
        $this->setChild('wishlist.sharing.form.additional.info', 'wishlist.sharing.form.additional.info');
        return parent::_prepareLayout();
    }
}
