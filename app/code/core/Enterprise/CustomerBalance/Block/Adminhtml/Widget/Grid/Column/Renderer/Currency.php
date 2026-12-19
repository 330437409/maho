<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Currency cell renderer for customer balance grids
 */
class Enterprise_CustomerBalance_Block_Adminhtml_Widget_Grid_Column_Renderer_Currency extends Mage_Adminhtml_Block_Widget_Grid_Column_Renderer_Currency
{
    /**
     * @var array<int, string|false>
     */
    protected static array $_websiteBaseCurrencyCodes = [];

    /**
     * Get currency code by row data.
     */
    #[\Override]
    protected function _getCurrencyCode(Maho\DataObject $row): string|false
    {
        $orphanCurrency = $row->getData('base_currency_code');
        if ($orphanCurrency !== null) {
            return (string) $orphanCurrency;
        }

        $websiteId = $row->getData('website_id');
        if ($websiteId === null || $websiteId === '') {
            return false;
        }
        $websiteId = (int) $websiteId;

        if (!isset(self::$_websiteBaseCurrencyCodes[$websiteId])) {
            $website = Mage::app()->getWebsite($websiteId);
            self::$_websiteBaseCurrencyCodes[$websiteId] = $website instanceof Mage_Core_Model_Website
                ? $website->getBaseCurrencyCode()
                : false;
        }
        return self::$_websiteBaseCurrencyCodes[$websiteId];
    }

    /**
     * Stub getter for exchange rate.
     */
    #[\Override]
    protected function _getRate(Maho\DataObject $row): float|int
    {
        return 1;
    }
}
