<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogPermissions
 */

declare(strict_types=1);

/**
 * Permission resource model
 */
class Enterprise_CatalogPermissions_Model_Resource_Permission extends Mage_Core_Model_Resource_Db_Abstract
{
    /**
     * Initialize resource
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_catalogpermissions/permission', 'permission_id');
    }

    /**
     * Initialize unique scope for permission
     */
    #[\Override]
    protected function _initUniqueFields(): static
    {
        parent::_initUniqueFields();
        $this->_uniqueFields[] = [
            'field' => ['category_id', 'website_id', 'customer_group_id'],
            'title' => Mage::helper('enterprise_catalogpermissions')->__('Permission with the same scope'),
        ];
        return $this;
    }
}
