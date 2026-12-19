<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_PromotionPermissions
 */

declare(strict_types=1);

/**
 * Promotion Permissions Data Helper
 */
class Enterprise_PromotionPermissions_Helper_Data extends Mage_Core_Helper_Abstract
{
    /**
     * Path to node in ACL that specifies edit permissions for catalog rules
     */
    public const string EDIT_PROMO_CATALOGRULE_ACL_PATH = 'promo/catalog/edit';

    /**
     * Path to node in ACL that specifies edit permissions for sales rules
     */
    public const string EDIT_PROMO_SALESRULE_ACL_PATH = 'promo/quote/edit';

    /**
     * Check if admin has permissions to edit catalog rules
     */
    public function getCanAdminEditCatalogRules(): bool
    {
        return (bool) Mage::getSingleton('admin/session')->isAllowed(self::EDIT_PROMO_CATALOGRULE_ACL_PATH);
    }

    /**
     * Check if admin has permissions to edit sales rules
     */
    public function getCanAdminEditSalesRules(): bool
    {
        return (bool) Mage::getSingleton('admin/session')->isAllowed(self::EDIT_PROMO_SALESRULE_ACL_PATH);
    }
}
