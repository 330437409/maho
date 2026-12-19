<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Wishlist delete button
 */
class Enterprise_Wishlist_Block_Customer_Wishlist_Button_Delete extends Mage_Wishlist_Block_Abstract
{
    /**
     * Build block html
     */
    #[\Override]
    protected function _toHtml(): string
    {
        /** @var Enterprise_Wishlist_Helper_Data $helper */
        $helper = Mage::helper('enterprise_wishlist');
        if ($helper->isMultipleEnabled() && $this->isWishlistDeleteable()) {
            return parent::_toHtml();
        }
        return '';
    }

    /**
     * Check whether current wishlist can be deleted
     */
    protected function isWishlistDeleteable(): bool
    {
        /** @var Enterprise_Wishlist_Helper_Data $helper */
        $helper = Mage::helper('enterprise_wishlist');
        return !$helper->isWishlistDefault($this->getWishlistInstance());
    }

    /**
     * Build wishlist deletion url
     */
    public function getDeleteUrl(): string
    {
        return $this->getUrl('wishlist/index/deletewishlist', ['wishlist_id' => '%item%']);
    }

    /**
     * Retrieve url to redirect customer to after wishlist is deleted
     */
    public function getRedirectUrl(): string
    {
        return $this->getUrl('wishlist/index/index');
    }
}
