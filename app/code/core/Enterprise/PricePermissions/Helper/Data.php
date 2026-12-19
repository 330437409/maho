<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_PricePermissions
 */

declare(strict_types=1);

/**
 * Price Permissions Data Helper
 */
class Enterprise_PricePermissions_Helper_Data extends Mage_Core_Helper_Abstract
{
    public const string EDIT_PRODUCT_PRICE_ACL_PATH = 'catalog/products/read_product_price/edit_product_price';
    public const string READ_PRODUCT_PRICE_ACL_PATH = 'catalog/products/read_product_price';
    public const string EDIT_PRODUCT_STATUS_ACL_PATH = 'catalog/products/edit_product_status';
    public const string DEFAULT_PRODUCT_PRICE_CONFIG_PATH = 'default/catalog/price/default_product_price';

    public function getCanAdminReadProductPrice(): bool
    {
        return (bool) Mage::getSingleton('admin/session')->isAllowed(self::READ_PRODUCT_PRICE_ACL_PATH);
    }

    public function getCanAdminEditProductPrice(): bool
    {
        return (bool) Mage::getSingleton('admin/session')->isAllowed(self::EDIT_PRODUCT_PRICE_ACL_PATH);
    }

    public function getCanAdminEditProductStatus(): bool
    {
        return (bool) Mage::getSingleton('admin/session')->isAllowed(self::EDIT_PRODUCT_STATUS_ACL_PATH);
    }

    public function getDefaultProductPriceString(): string
    {
        return (string) Mage::getConfig()->getNode(self::DEFAULT_PRODUCT_PRICE_CONFIG_PATH);
    }
}
