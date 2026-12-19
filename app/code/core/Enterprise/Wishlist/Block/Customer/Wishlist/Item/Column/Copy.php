<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Wishlist item copy column
 */
class Enterprise_Wishlist_Block_Customer_Wishlist_Item_Column_Copy extends Enterprise_Wishlist_Block_Customer_Wishlist_Item_Column_Management
{
    /**
     * Checks whether column should be shown in table
     */
    #[\Override]
    public function isEnabled(): bool
    {
        return true;
    }

    /**
     * Check whether multiple wishlist functionality is enabled
     */
    public function isMultipleEnabled(): bool
    {
        /** @var Enterprise_Wishlist_Helper_Data $helper */
        $helper = Mage::helper('enterprise_wishlist');
        return $helper->isMultipleEnabled();
    }

    /**
     * Retrieve column javascript code
     */
    #[\Override]
    public function getJs(): string
    {
        return parent::getJs() . '
            window.Enterprise = window.Enterprise || {};
            Enterprise.Wishlist = Enterprise.Wishlist || {};
            Enterprise.Wishlist.url = Enterprise.Wishlist.url || {};
            Enterprise.Wishlist.url.copyItem = ' . json_encode($this->getCopyItemUrl()) . ';
        ';
    }
}
