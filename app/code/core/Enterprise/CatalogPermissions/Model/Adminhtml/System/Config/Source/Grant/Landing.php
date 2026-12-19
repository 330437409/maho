<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogPermissions
 */

declare(strict_types=1);

/**
 * Configuration source for grant permission select
 */
class Enterprise_CatalogPermissions_Model_Adminhtml_System_Config_Source_Grant_Landing extends Maho\DataObject
{
    /**
     * Retrieve Options Array
     *
     * @return array<int, string>
     */
    public function toOptionArray(): array
    {
        return [
            Enterprise_CatalogPermissions_Helper_Data::GRANT_ALL => Mage::helper('enterprise_catalogpermissions')->__('Yes, for Everyone'),
            Enterprise_CatalogPermissions_Helper_Data::GRANT_CUSTOMER_GROUP => Mage::helper('enterprise_catalogpermissions')->__('Yes, for Specified Customer Groups'),
            Enterprise_CatalogPermissions_Helper_Data::GRANT_NONE => Mage::helper('enterprise_catalogpermissions')->__('No, Redirect to Landing Page'),
        ];
    }
}
