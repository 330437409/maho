<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Search source model
 */
class Enterprise_GiftRegistry_Model_Source_Search
{
    /**
     * Quick search form types
     */
    public const string SEARCH_ALL_FORM = 'all';
    public const string SEARCH_NAME_FORM = 'name';
    public const string SEARCH_EMAIL_FORM = 'email';
    public const string SEARCH_ID_FORM = 'id';

    /**
     * Return search form types as option array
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
     * Return array of search form types
     *
     * @return array<string, string>
     */
    public function getTypes(): array
    {
        return [
            self::SEARCH_ALL_FORM => Mage::helper('enterprise_giftregistry')->__('All Forms'),
            self::SEARCH_NAME_FORM => Mage::helper('enterprise_giftregistry')->__('Recipient Name Search'),
            self::SEARCH_EMAIL_FORM => Mage::helper('enterprise_giftregistry')->__('Recipient Email Search'),
            self::SEARCH_ID_FORM => Mage::helper('enterprise_giftregistry')->__('Gift Registry ID Search'),
        ];
    }
}
