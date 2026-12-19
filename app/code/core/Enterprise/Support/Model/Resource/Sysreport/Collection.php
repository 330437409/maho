<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support sysreport collection
 */
class Enterprise_Support_Model_Resource_Sysreport_Collection extends Mage_Core_Model_Resource_Db_Collection_Abstract
{
    /**
     * Set model
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_support/sysreport');
    }
}
