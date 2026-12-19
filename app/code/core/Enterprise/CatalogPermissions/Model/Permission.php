<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogPermissions
 */

declare(strict_types=1);

/**
 * Permission model
 *
 * @method Enterprise_CatalogPermissions_Model_Resource_Permission getResource()
 */
class Enterprise_CatalogPermissions_Model_Permission extends Mage_Core_Model_Abstract
{
    public const int PERMISSION_ALLOW = -1;
    public const int PERMISSION_DENY = -2;
    public const int PERMISSION_PARENT = 0;

    /**
     * Initialize model
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_catalogpermissions/permission');
    }
}
