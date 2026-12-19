<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Wishlist search config model
 */
class Enterprise_Wishlist_Model_Config_Source_Search
{
    /**
     * Quick search form types
     */
    public const string WISHLIST_SEARCH_DISPLAY_ALL_FORMS = 'all';
    public const string WISHLIST_SEARCH_DISPLAY_NAME_FORM = 'name';
    public const string WISHLIST_SEARCH_DISPLAY_EMAIL_FORM = 'email';

    /**
     * Retrieve search form types as option array
     *
     * @return list<array{value: string, label: string}>
     */
    public function toOptionArray(): array
    {
        $result = [];
        foreach ($this->getTypes() as $key => $label) {
            $result[] = ['value' => $key, 'label' => $label];
        }
        return $result;
    }

    /**
     * Retrieve array of search form types
     *
     * @return array<string, string>
     */
    public function getTypes(): array
    {
        return [
            self::WISHLIST_SEARCH_DISPLAY_ALL_FORMS => Mage::helper('enterprise_wishlist')->__('All Forms'),
            self::WISHLIST_SEARCH_DISPLAY_NAME_FORM => Mage::helper('enterprise_wishlist')->__('Wishlist Owner Name Search'),
            self::WISHLIST_SEARCH_DISPLAY_EMAIL_FORM => Mage::helper('enterprise_wishlist')->__('Wishlist Owner Email Search'),
        ];
    }
}
