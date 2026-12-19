<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Top links block
 */
class Enterprise_Wishlist_Block_Links extends Mage_Wishlist_Block_Links
{
    /**
     * Count items in wishlist
     */
    #[\Override]
    protected function _getItemCount(): ?int
    {
        /** @var Enterprise_Wishlist_Helper_Data $helper */
        $helper = Mage::helper('enterprise_wishlist');
        return $helper->getItemCount();
    }

    /**
     * Create button label
     */
    #[\Override]
    protected function _createLabel(?int $count): string
    {
        /** @var Enterprise_Wishlist_Helper_Data $helper */
        $helper = Mage::helper('enterprise_wishlist');
        if ($helper->isMultipleEnabled()) {
            if ($count > 1) {
                return $this->__('My Wishlists (%d items)', $count);
            }
            if ($count == 1) {
                return $this->__('My Wishlists (%d item)', $count);
            }
            return $this->__('My Wishlists');
        }
        return parent::_createLabel($count);
    }
}
